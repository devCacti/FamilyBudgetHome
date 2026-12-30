<?php

declare(strict_types=1);

namespace api\tests\Unit\Controllers;

use api\modules\v1\controllers\DespesaController;
use common\components\Role;
use common\models\Bolsa;
use common\models\Despesa;

final class DespesaControllerTest extends ApiControllerTestCase
{
    public function testNormalLifecycleAndDeleteRemovesDespesaNotBolsa(): void
    {
        $owner = $this->createUser('owner_desp', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Despesas', 0, 0);
        $member = $this->createUser('member_desp', Role::Member);
        $this->addMemberToFamily($familia, $member, Role::Member);

        $orcamento = $this->createOrcamentoForFamily($familia);
        $this->createRendimentoForOrcamento($orcamento, 'Salário', 1500.0);
        $bolsa = $this->createBolsaForOrcamento($orcamento, 'Supermercado', 500.0);
        $this->assignUserToBolsa($bolsa, $member);

        // 1. Member atribuído à bolsa cria despesa -> 201
        [$createStatus, $createBody] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'create',
            'POST',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'bolsaId' => (string) $bolsa->id,
            ],
            ['nome' => 'Compras Semanais', 'valor' => 120.50, 'mensal' => false],
            $member->auth_key
        );
        verify($createStatus)->equals(201);
        $despesaId = (int) $createBody['data']['id'];
        verify($createBody['data']['id_criador'])->equals($member->id);

        // 2. Listar despesas da bolsa -> 200
        [$viewStatus, $viewBody] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'view',
            'GET',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'bolsaId' => (string) $bolsa->id,
            ],
            [],
            $member->auth_key
        );
        verify($viewStatus)->equals(200);
        verify(count($viewBody['data']))->equals(1);

        // 3. PUT atualiza a despesa (validando limites sem somar a própria despesa em duplicado) -> 200
        [$putStatus, $putBody] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'update',
            'PUT',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'bolsaId' => (string) $bolsa->id,
                'despesaId' => (string) $despesaId,
            ],
            ['nome' => 'Compras Mensais', 'valor' => 450.0],
            $member->auth_key
        );
        verify($putStatus)->equals(200);
        verify((float) $putBody['data']['valor'])->equals(450.0);

        // 4. PATCH persiste realmente a alteração na despesa (e NÃO na bolsa!) -> 200
        [$patchStatus, $patchBody] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'patch',
            'PATCH',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'bolsaId' => (string) $bolsa->id,
                'despesaId' => (string) $despesaId,
            ],
            ['nome' => 'Compras Ajustadas', 'valor' => 480.0],
            $member->auth_key
        );
        verify($patchStatus)->equals(200);
        verify($patchBody['data']['nome'])->equals('Compras Ajustadas');

        $despesaDb = Despesa::findOne($despesaId);
        verify($despesaDb->nome)->equals('Compras Ajustadas');
        verify((float) $despesaDb->valor)->equals(480.0);
        $bolsa->refresh();
        verify($bolsa->nome)->equals('Supermercado');

        // 5. DELETE apaga (soft-delete) a DESPESA e mantém a BOLSA intacta!
        [$delStatus] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'delete',
            'DELETE',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'bolsaId' => (string) $bolsa->id,
                'despesaId' => (string) $despesaId,
            ],
            [],
            $member->auth_key
        );
        verify($delStatus)->equals(200);

        $despesaDb->refresh();
        verify($despesaDb->deleted_at)->notNull();

        $bolsaAfter = Bolsa::findOne(['id' => $bolsa->id, 'deleted_at' => null]);
        verify($bolsaAfter)->notNull();
    }

    public function testBolsaAndOrcamentoLimitEnforcementAndStrangeValues(): void
    {
        $owner = $this->createUser('owner_desp_lim', Role::Owner);
        // Caso A: não permite exceder bolsa (0), permite exceder orçamento (1)
        $familia = $this->createFamilyWithOwner($owner, 'Família Limites Despesa', 1, 0);
        $orcamento = $this->createOrcamentoForFamily($familia);
        $this->createRendimentoForOrcamento($orcamento, 'Salário', 500.0);
        $bolsa1 = $this->createBolsaForOrcamento($orcamento, 'Bolsa 1', 300.0);
        $bolsa2 = $this->createBolsaForOrcamento($orcamento, 'Bolsa 2', 300.0);

        // Exceder valor alocado da bolsa (350 > 300) -> 400
        [$exceedBolsa] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsa1->id],
            ['nome' => 'Cara', 'valor' => 350.0],
            $owner->auth_key
        );
        verify($exceedBolsa)->equals(400);

        // Criar despesa válida de 250 na Bolsa 1 -> 201
        [$ok1, $ok1Body] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsa1->id],
            ['nome' => 'Normal 1', 'valor' => 250.0],
            $owner->auth_key
        );
        verify($ok1)->equals(201);
        $despesa1Id = (int) $ok1Body['data']['id'];

        // Caso B: permite exceder bolsa (1), NÃO permite exceder orçamento (0 -> limite 500)
        $familia->permitir_exceder_bolsa = 1;
        $familia->permitir_exceder_orcamento = 0;
        $familia->save(false);

        // Tentar criar despesa de 300 na Bolsa 2 (250 + 300 = 550 > 500 orçamento total!) -> 400
        [$exceedOrcCreate] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsa2->id],
            ['nome' => 'Estoura Orçamento', 'valor' => 300.0],
            $owner->auth_key
        );
        verify($exceedOrcCreate)->equals(400);

        // Tentar PUT na despesa 1 subindo para 600 (> 500 orçamento total) -> 400 (antes save(false) deixava passar!)
        [$exceedOrcUpdate] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'update',
            'PUT',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'bolsaId' => (string) $bolsa1->id,
                'despesaId' => (string) $despesa1Id,
            ],
            ['nome' => 'Bypass Tentativa', 'valor' => 600.0],
            $owner->auth_key
        );
        verify($exceedOrcUpdate)->equals(400);

        // Valores estranhos / inválidos -> 422 sem erro 500
        foreach ([
            [],
            ['nome' => '', 'valor' => 50],
            ['nome' => 'Zero', 'valor' => 0],
            ['nome' => 'Negativo', 'valor' => -20],
            ['nome' => 'Texto', 'valor' => 'cem'],
            ['nome' => 'Array', 'valor' => [10]],
            ['nome' => 'Mensal Mau', 'valor' => 10, 'mensal' => 'invalido'],
        ] as $weird) {
            [$weirdStatus] = $this->runApiAction(
                DespesaController::class,
                'despesa',
                'create',
                'POST',
                ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsa1->id],
                $weird,
                $owner->auth_key
            );
            verify($weirdStatus)->equals(422);
        }
    }

    public function testMultiMemberCreatorIsolationAndCrossFamilyPenTesting(): void
    {
        $owner1 = $this->createUser('owner_desp_f1', Role::Owner);
        $familia1 = $this->createFamilyWithOwner($owner1, 'Família Desp 1', 1, 1);
        $leader1 = $this->createUser('leader_desp_f1', Role::Leader);
        $this->addMemberToFamily($familia1, $leader1, Role::Leader);
        $memberA = $this->createUser('memberA_desp', Role::Member);
        $this->addMemberToFamily($familia1, $memberA, Role::Member);
        $memberB = $this->createUser('memberB_desp', Role::Member);
        $this->addMemberToFamily($familia1, $memberB, Role::Member);

        $orc1 = $this->createOrcamentoForFamily($familia1);
        $bolsaShared = $this->createBolsaForOrcamento($orc1, 'Bolsa Partilhada', 500.0);
        $bolsaOnlyA = $this->createBolsaForOrcamento($orc1, 'Bolsa Privada A', 300.0);

        $this->assignUserToBolsa($bolsaShared, $memberA);
        $this->assignUserToBolsa($bolsaShared, $memberB);
        $this->assignUserToBolsa($bolsaOnlyA, $memberA);

        $owner2 = $this->createUser('owner_desp_f2', Role::Owner);
        $familia2 = $this->createFamilyWithOwner($owner2, 'Família Desp 2', 1, 1);
        $orc2 = $this->createOrcamentoForFamily($familia2);
        $bolsa2 = $this->createBolsaForOrcamento($orc2, 'Bolsa F2', 500.0);

        // 1. memberB tenta ver ou criar despesa na Bolsa Privada A (não atribuída a memberB) -> 403
        [$mBViewPriv] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'view',
            'GET',
            ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1->id, 'bolsaId' => (string) $bolsaOnlyA->id],
            [],
            $memberB->auth_key
        );
        verify($mBViewPriv)->equals(403);

        [$mBCreatePriv] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'create',
            'POST',
            ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1->id, 'bolsaId' => (string) $bolsaOnlyA->id],
            ['nome' => 'Intruso', 'valor' => 10.0],
            $memberB->auth_key
        );
        verify($mBCreatePriv)->equals(403);

        // 2. Na Bolsa Partilhada, memberA cria uma despesa; memberB NÃO pode editar/apagar a despesa de memberA (403), mas Leader/Owner podem (200)!
        [, $createdByA] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'create',
            'POST',
            ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1->id, 'bolsaId' => (string) $bolsaShared->id],
            ['nome' => 'Jantar A', 'valor' => 40.0],
            $memberA->auth_key
        );
        $despesaAId = (int) $createdByA['data']['id'];

        [$mBPatchA] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'patch',
            'PATCH',
            [
                'familiaId' => (string) $familia1->id,
                'orcamentoId' => (string) $orc1->id,
                'bolsaId' => (string) $bolsaShared->id,
                'despesaId' => (string) $despesaAId,
            ],
            ['valor' => 5.0],
            $memberB->auth_key
        );
        verify($mBPatchA)->equals(403);

        [$mBDeleteA] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'delete',
            'DELETE',
            [
                'familiaId' => (string) $familia1->id,
                'orcamentoId' => (string) $orc1->id,
                'bolsaId' => (string) $bolsaShared->id,
                'despesaId' => (string) $despesaAId,
            ],
            [],
            $memberB->auth_key
        );
        verify($mBDeleteA)->equals(403);

        // Leader consegue editar a despesa na bolsa da família -> 200
        [$leaderPatchA] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'patch',
            'PATCH',
            [
                'familiaId' => (string) $familia1->id,
                'orcamentoId' => (string) $orc1->id,
                'bolsaId' => (string) $bolsaShared->id,
                'despesaId' => (string) $despesaAId,
            ],
            ['valor' => 45.0],
            $leader1->auth_key
        );
        verify($leaderPatchA)->equals(200);

        // 3. Cross-family e IDOR entre bolsas diferentes -> 403 e 404
        [$crossFamily] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'view',
            'GET',
            ['familiaId' => (string) $familia2->id, 'orcamentoId' => (string) $orc2->id, 'bolsaId' => (string) $bolsa2->id],
            [],
            $owner1->auth_key
        );
        verify($crossFamily)->equals(403);

        // Tentar apagar despesa da Bolsa Partilhada passando o bolsaId da Bolsa Privada A -> 404
        [$wrongBagIdor] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'delete',
            'DELETE',
            [
                'familiaId' => (string) $familia1->id,
                'orcamentoId' => (string) $orc1->id,
                'bolsaId' => (string) $bolsaOnlyA->id,
                'despesaId' => (string) $despesaAId,
            ],
            [],
            $owner1->auth_key
        );
        verify($wrongBagIdor)->equals(404);
    }
}
