<?php

declare(strict_types=1);

namespace api\tests\Unit\Controllers;

use api\modules\v1\controllers\BolsaController;
use common\components\Role;
use common\models\Bolsa;

final class BolsaControllerTest extends ApiControllerTestCase
{
    public function testMultiUserVisibilityCrudAndSoftDelete(): void
    {
        $owner = $this->createUser('owner_bolsa', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Bolsas', 0, 0);
        $leader = $this->createUser('leader_bolsa', Role::Leader);
        $this->addMemberToFamily($familia, $leader, Role::Leader);
        $member1 = $this->createUser('member1_bolsa', Role::Member);
        $this->addMemberToFamily($familia, $member1, Role::Member);
        $member2 = $this->createUser('member2_bolsa', Role::Member);
        $this->addMemberToFamily($familia, $member2, Role::Member);

        $orcamento = $this->createOrcamentoForFamily($familia);
        $this->createRendimentoForOrcamento($orcamento, 'Rendimento Familiar', 1000.0);

        // 1. Owner e Leader criam Bolsa A (300) e Bolsa B (400) com IDs passados como string -> 201
        [$sA, $bA] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            ['nome' => 'Bolsa Alimentação', 'valor_alocado' => 300.0, 'mensal' => true],
            $owner->auth_key
        );
        verify($sA)->equals(201);
        $bolsaA = Bolsa::findOne((int) $bA['data']['id']);

        [$sB, $bB] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            ['nome' => 'Bolsa Lazer', 'valor_alocado' => 400.0, 'mensal' => false],
            $leader->auth_key
        );
        verify($sB)->equals(201);
        $bolsaB = Bolsa::findOne((int) $bB['data']['id']);

        // Atribuir member1 apenas à Bolsa A e member2 apenas à Bolsa B
        $this->assignUserToBolsa($bolsaA, $member1);
        $this->assignUserToBolsa($bolsaB, $member2);

        // 2. Owner vê as 2 bolsas; member1 vê apenas Bolsa A; member2 vê apenas Bolsa B (com chaves 0..N sequenciais!)
        [, $ownerList] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            [],
            $owner->auth_key
        );
        verify(count($ownerList['data']))->equals(2);

        [, $m1List] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            [],
            $member1->auth_key
        );
        verify(array_keys($m1List['data']))->equals([0]);
        verify($m1List['data'][0]['id'])->equals($bolsaA->id);

        [, $m2List] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            [],
            $member2->auth_key
        );
        verify(array_keys($m2List['data']))->equals([0]);
        verify($m2List['data'][0]['id'])->equals($bolsaB->id);

        // member1 consegue ver Bolsa A (200), mas leva 403 ao tentar ver Bolsa B!
        [$m1ViewA] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'view-bolsa',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsaA->id],
            [],
            $member1->auth_key
        );
        verify($m1ViewA)->equals(200);

        [$m1ViewB] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'view-bolsa',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsaB->id],
            [],
            $member1->auth_key
        );
        verify($m1ViewB)->equals(403);

        // 3. PUT e PATCH por Leader/Owner -> 200
        [$putStatus, $putBody] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'update',
            'PUT',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsaA->id],
            ['nome' => 'Bolsa Supermercado', 'valor_alocado' => 350.0, 'mensal' => true],
            $leader->auth_key
        );
        verify($putStatus)->equals(200);
        verify((float) $putBody['data']['valor_alocado'])->equals(350.0);

        [$patchStatus, $patchBody] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'patch',
            'PATCH',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsaB->id],
            ['valor_alocado' => 650.0],
            $owner->auth_key
        );
        verify($patchStatus)->equals(200); // 350 + 650 = 1000 <= 1000
        verify((float) $patchBody['data']['valor_alocado'])->equals(650.0);

        // 4. DELETE faz soft-delete na Bolsa B e liberta o orçamento alocado!
        [$delStatus] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'delete',
            'DELETE',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsaB->id],
            [],
            $owner->auth_key
        );
        verify($delStatus)->equals(200);
        $bolsaB->refresh();
        verify($bolsaB->deleted_at)->notNull();

        // Como Bolsa B foi soft-deleted, podemos agora alocar uma nova bolsa de 600 (350 + 600 = 950 <= 1000)
        [$afterDelCreate] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            ['nome' => 'Nova Bolsa', 'valor_alocado' => 600.0],
            $owner->auth_key
        );
        verify($afterDelCreate)->equals(201);
    }

    public function testBudgetLimitsAndStrangeValues(): void
    {
        $owner = $this->createUser('owner_bolsa_lim', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Limites Bolsa', 0, 0);
        $orcamento = $this->createOrcamentoForFamily($familia);

        // Orçamento ainda SEM rendimentos (sum === null -> 0.0): qualquer bolsa > 0 excede quando permitir_exceder_orcamento = 0
        [$zeroBudgetStatus] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            ['nome' => 'Bolsa Sem Rendimento', 'valor_alocado' => 50.0],
            $owner->auth_key
        );
        verify($zeroBudgetStatus)->equals(400);

        $this->createRendimentoForOrcamento($orcamento, 'Salário', 500.0);
        $bolsa1 = $this->createBolsaForOrcamento($orcamento, 'Bolsa 1', 400.0);

        // Tentar criar segunda bolsa de 200 (400 + 200 = 600 > 500) -> 400
        [$exceedCreate] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            ['nome' => 'Bolsa Excesso', 'valor_alocado' => 200.0],
            $owner->auth_key
        );
        verify($exceedCreate)->equals(400);

        // Tentar PATCH na Bolsa 1 para 600 (> 500) -> 400
        [$exceedPatch] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'patch',
            'PATCH',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsa1->id],
            ['valor_alocado' => 600.0],
            $owner->auth_key
        );
        verify($exceedPatch)->equals(400);

        // Ativar permitir_exceder_orcamento = 1 -> agora permite exceder (201)
        $familia->permitir_exceder_orcamento = 1;
        $familia->save(false);

        [$allowedExceed] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            ['nome' => 'Bolsa Permitida', 'valor_alocado' => 200.0],
            $owner->auth_key
        );
        verify($allowedExceed)->equals(201);

        // Valores estranhos (texto/array/negativo em valor_alocado, mensal inválido) -> 422 sem TypeError 500!
        foreach ([
            ['nome' => 'B', 'valor_alocado' => 'texto'],
            ['nome' => 'B', 'valor_alocado' => ['array']],
            ['nome' => 'B', 'valor_alocado' => -10],
            ['nome' => 'B', 'valor_alocado' => 0],
            ['nome' => 'B', 'valor_alocado' => 10, 'mensal' => 'errado'],
            [],
        ] as $weirdPayload) {
            [$weirdStatus] = $this->runApiAction(
                BolsaController::class,
                'bolsa',
                'create',
                'POST',
                ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
                $weirdPayload,
                $owner->auth_key
            );
            verify($weirdStatus)->equals(422);
        }
    }

    public function testCrossFamilyHierarchicalIdorAndRoleEscalation(): void
    {
        $owner1 = $this->createUser('owner_bolsa_f1', Role::Owner);
        $familia1 = $this->createFamilyWithOwner($owner1, 'Família Bolsa 1');
        $member1 = $this->createUser('member_bolsa_f1', Role::Member);
        $this->addMemberToFamily($familia1, $member1, Role::Member);
        $orc1 = $this->createOrcamentoForFamily($familia1);
        $bolsa1 = $this->createBolsaForOrcamento($orc1, 'Bolsa F1', 100.0);
        $this->assignUserToBolsa($bolsa1, $member1);

        $owner2 = $this->createUser('owner_bolsa_f2', Role::Owner);
        $familia2 = $this->createFamilyWithOwner($owner2, 'Família Bolsa 2');
        $orc2 = $this->createOrcamentoForFamily($familia2);
        $bolsa2 = $this->createBolsaForOrcamento($orc2, 'Bolsa F2', 100.0);

        // Member não pode criar, atualizar (PUT/PATCH) nem apagar bolsas -> 403
        [$mCreate] = $this->runApiAction(BolsaController::class, 'bolsa', 'create', 'POST', ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1->id], ['nome' => 'X', 'valor_alocado' => 10], $member1->auth_key);
        verify($mCreate)->equals(403);

        [$mPatch] = $this->runApiAction(BolsaController::class, 'bolsa', 'patch', 'PATCH', ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1->id, 'bolsaId' => (string) $bolsa1->id], ['nome' => 'X'], $member1->auth_key);
        verify($mPatch)->equals(403);

        [$mDelete] = $this->runApiAction(BolsaController::class, 'bolsa', 'delete', 'DELETE', ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1->id, 'bolsaId' => (string) $bolsa1->id], [], $member1->auth_key);
        verify($mDelete)->equals(403);

        // Owner 1 tenta aceder/apagar bolsas da Família 2 -> 403
        [$crossDel] = $this->runApiAction(BolsaController::class, 'bolsa', 'delete', 'DELETE', ['familiaId' => (string) $familia2->id, 'orcamentoId' => (string) $orc2->id, 'bolsaId' => (string) $bolsa2->id], [], $owner1->auth_key);
        verify($crossDel)->equals(403);

        // IDOR hierárquico: familiaId 1 + orcamentoId 2 -> 404; familiaId 1 + orcamentoId 1 + bolsaId 2 -> 404
        [$mixedOrc] = $this->runApiAction(BolsaController::class, 'bolsa', 'view', 'GET', ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc2->id], [], $owner1->auth_key);
        verify($mixedOrc)->equals(404);

        [$mixedBolsa] = $this->runApiAction(BolsaController::class, 'bolsa', 'view-bolsa', 'GET', ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1->id, 'bolsaId' => (string) $bolsa2->id], [], $owner1->auth_key);
        verify($mixedBolsa)->equals(404);
    }
}
