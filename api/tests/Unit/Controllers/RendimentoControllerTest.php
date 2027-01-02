<?php

declare(strict_types=1);

namespace api\tests\Unit\Controllers;

use api\modules\v1\controllers\RendimentoController;
use common\components\Role;
use common\models\Rendimento;

final class RendimentoControllerTest extends ApiControllerTestCase
{
    public function testFullCrudAndSoftDeleteLifecycle(): void
    {
        $owner = $this->createUser('owner_rend', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Rendimentos');
        $member = $this->createUser('member_rend', Role::Member);
        $this->addMemberToFamily($familia, $member, Role::Member);
        $orcamento = $this->createOrcamentoForFamily($familia);

        // 1. Member cria rendimento com mensal booleano true -> 201
        [$createStatus, $createBody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'create',
            'POST',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
            ],
            [
                'nome' => 'Salário Mensal',
                'valor' => 1850.50,
                'mensal' => true,
            ],
            $member->auth_key
        );
        verify($createStatus)->equals(201);
        verify($createBody['status'])->equals('success');
        $rendimentoId = (int) $createBody['data']['id'];
        verify($createBody['data']['mensal'])->equals(1);
        verify((int) $createBody['data']['id_criador'])->equals($member->id);

        // 2. Listar e consultar rendimento individual -> 200
        [$listStatus, $listBody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            [],
            $owner->auth_key
        );
        verify($listStatus)->equals(200);
        verify(count($listBody['data']))->equals(1);

        [$singleStatus, $singleBody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view-rendimento',
            'GET',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'rendimentoId' => (string) $rendimentoId,
            ],
            [],
            $member->auth_key
        );
        verify($singleStatus)->equals(200);
        verify($singleBody['data']['nome'])->equals('Salário Mensal');

        // 3. Atualizar completo via PUT -> 200
        [$putStatus, $putBody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'update',
            'PUT',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'rendimentoId' => (string) $rendimentoId,
            ],
            [
                'nome' => 'Salário Atualizado',
                'valor' => 2100.00,
                'mensal' => false,
            ],
            $owner->auth_key
        );
        verify($putStatus)->equals(200);
        verify($putBody['data']['nome'])->equals('Salário Atualizado');
        verify($putBody['data']['mensal'])->equals(0);

        // 4. Atualizar parcialmente via PATCH -> 200
        [$patchStatus, $patchBody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'patch',
            'PATCH',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'rendimentoId' => (string) $rendimentoId,
            ],
            ['valor' => 2250.75],
            $member->auth_key
        );
        verify($patchStatus)->equals(200);
        verify($patchBody['data']['nome'])->equals('Salário Atualizado');
        verify((float) $patchBody['data']['valor'])->equals(2250.75);

        // 5. Eliminar (soft delete com timestamp inteiro) -> 200 e deixa de ser encontrado (404)
        [$delStatus] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'delete',
            'DELETE',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'rendimentoId' => (string) $rendimentoId,
            ],
            [],
            $owner->auth_key
        );
        verify($delStatus)->equals(200);

        $deletedDb = Rendimento::findOne($rendimentoId);
        verify($deletedDb->deleted_at)->notNull();
        verify(is_int($deletedDb->deleted_at))->true();

        // Tentar ver/editar rendimento já apagado -> 404 (andWhere preserva filtro deleted_at => null)
        [$afterDelView] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view-rendimento',
            'GET',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'rendimentoId' => (string) $rendimentoId,
            ],
            [],
            $owner->auth_key
        );
        verify($afterDelView)->equals(404);
    }

    public function testUserErrorsAndStrangeValues(): void
    {
        $owner = $this->createUser('owner_rend_err', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Rend Err');
        $orcamento = $this->createOrcamentoForFamily($familia);

        // Orçamento sem rendimentos -> 404
        [$emptyStatus] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            [],
            $owner->auth_key
        );
        verify($emptyStatus)->equals(404);

        // Campos obrigatórios em falta, valor negativo/zero, tipos inválidos em valor e mensal -> 422
        $invalidPayloads = [
            [],
            ['nome' => 'Bónus', 'valor' => 0],
            ['nome' => 'Bónus Negativo', 'valor' => -500],
            ['nome' => 'Texto no Valor', 'valor' => 'mil_euros'],
            ['nome' => 'Array no Valor', 'valor' => ['100']],
            ['nome' => 'Mensal Estranho', 'valor' => 100, 'mensal' => 'talvez'],
            ['nome' => 'Mensal Fora Range', 'valor' => 100, 'mensal' => 9],
        ];

        foreach ($invalidPayloads as $payload) {
            [$status, $body] = $this->runApiAction(
                RendimentoController::class,
                'rendimento',
                'create',
                'POST',
                ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
                $payload,
                $owner->auth_key
            );
            verify($status)->equals(422);
            verify($body['status'])->equals('error');
        }

        // PATCH com body vazio {} mantém o registo intacto -> 200
        $rendimento = $this->createRendimentoForOrcamento($orcamento, 'Rendimento Fixo', 900.0, 1);
        [$emptyPatchStatus, $emptyPatchBody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'patch',
            'PATCH',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'rendimentoId' => (string) $rendimento->id,
            ],
            [],
            $owner->auth_key
        );
        verify($emptyPatchStatus)->equals(200);
        verify($emptyPatchBody['data']['nome'])->equals('Rendimento Fixo');
    }

    public function testCrossFamilyCrossBudgetIsolationAndPendingBlocked(): void
    {
        $owner1 = $this->createUser('owner_rend_f1', Role::Owner);
        $familia1 = $this->createFamilyWithOwner($owner1, 'Família Rend 1');
        $orc1A = $this->createOrcamentoForFamily($familia1, 1, 2026);
        $orc1B = $this->createOrcamentoForFamily($familia1, 2, 2026);
        $rend1B = $this->createRendimentoForOrcamento($orc1B, 'Salário Fev', 1500.0);

        $owner2 = $this->createUser('owner_rend_f2', Role::Owner);
        $familia2 = $this->createFamilyWithOwner($owner2, 'Família Rend 2');
        $orc2 = $this->createOrcamentoForFamily($familia2, 1, 2026);
        $rend2 = $this->createRendimentoForOrcamento($orc2, 'Salário F2', 3000.0);

        $pending = $this->createUser('pending_rend', Role::Pending);

        // Utilizador da Família 1 tenta ver/apagar rendimento da Família 2 -> 403
        [$crossFamilyStatus] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'delete',
            'DELETE',
            [
                'familiaId' => (string) $familia2->id,
                'orcamentoId' => (string) $orc2->id,
                'rendimentoId' => (string) $rend2->id,
            ],
            [],
            $owner1->auth_key
        );
        verify($crossFamilyStatus)->equals(403);

        // Misturar familiaId 1 com orcamentoId da Família 2 -> 404
        [$mixedOrcStatus] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view',
            'GET',
            ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc2->id],
            [],
            $owner1->auth_key
        );
        verify($mixedOrcStatus)->equals(404);

        // Misturar orcamentoId 1A com rendimentoId do orcamento 1B -> 404
        [$mixedRendStatus] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'patch',
            'PATCH',
            [
                'familiaId' => (string) $familia1->id,
                'orcamentoId' => (string) $orc1A->id,
                'rendimentoId' => (string) $rend1B->id,
            ],
            ['valor' => 10.0],
            $owner1->auth_key
        );
        verify($mixedRendStatus)->equals(404);

        // Utilizador pending bloqueado pelo AccessControl -> 403
        [$pendingStatus] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view',
            'GET',
            ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1B->id],
            [],
            $pending->auth_key
        );
        verify($pendingStatus)->equals(403);
    }

    public function testCreatorAndLeaderAccessControl(): void
    {
        $owner = $this->createUser('owner_rend_acl', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Rend ACL');

        $leader = $this->createUser('leader_rend_acl', Role::Leader);
        $this->addMemberToFamily($familia, $leader, Role::Leader);

        $memberA = $this->createUser('member_a_rend_acl', Role::Member);
        $this->addMemberToFamily($familia, $memberA, Role::Member);

        $memberB = $this->createUser('member_b_rend_acl', Role::Member);
        $this->addMemberToFamily($familia, $memberB, Role::Member);

        $orcamento = $this->createOrcamentoForFamily($familia);

        $rendMemberA = $this->createRendimentoForOrcamento($orcamento, 'Salário A', 1500.0, 1, $memberA);
        $rendMemberB = $this->createRendimentoForOrcamento($orcamento, 'Salário B', 1200.0, 1, $memberB);

        // Member A lista rendimentos -> só vê o seu próprio rendimento
        [$listAStatus, $listABody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            [],
            $memberA->auth_key
        );
        verify($listAStatus)->equals(200);
        verify(count($listABody['data']))->equals(1);
        verify((int) $listABody['data'][0]['id'])->equals($rendMemberA->id);

        // Leader e Owner listam rendimentos -> veem todos os rendimentos do orçamento
        [$listLeaderStatus, $listLeaderBody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            [],
            $leader->auth_key
        );
        verify($listLeaderStatus)->equals(200);
        verify(count($listLeaderBody['data']))->equals(2);

        [$listOwnerStatus, $listOwnerBody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            [],
            $owner->auth_key
        );
        verify($listOwnerStatus)->equals(200);
        verify(count($listOwnerBody['data']))->equals(2);

        // Member B tenta GET individual, PUT, PATCH e DELETE no rendimento de Member A -> 403 em todos
        $paramsA = [
            'familiaId' => (string) $familia->id,
            'orcamentoId' => (string) $orcamento->id,
            'rendimentoId' => (string) $rendMemberA->id,
        ];

        [$bGetStatus] = $this->runApiAction(RendimentoController::class, 'rendimento', 'view-rendimento', 'GET', $paramsA, [], $memberB->auth_key);
        verify($bGetStatus)->equals(403);

        [$bPutStatus] = $this->runApiAction(RendimentoController::class, 'rendimento', 'update', 'PUT', $paramsA, ['nome' => 'Hack', 'valor' => 999], $memberB->auth_key);
        verify($bPutStatus)->equals(403);

        [$bPatchStatus] = $this->runApiAction(RendimentoController::class, 'rendimento', 'patch', 'PATCH', $paramsA, ['valor' => 999], $memberB->auth_key);
        verify($bPatchStatus)->equals(403);

        [$bDelStatus] = $this->runApiAction(RendimentoController::class, 'rendimento', 'delete', 'DELETE', $paramsA, [], $memberB->auth_key);
        verify($bDelStatus)->equals(403);

        // Leader consegue ver, editar e apagar rendimento criado por Member A -> 200
        [$leaderGetStatus] = $this->runApiAction(RendimentoController::class, 'rendimento', 'view-rendimento', 'GET', $paramsA, [], $leader->auth_key);
        verify($leaderGetStatus)->equals(200);

        [$leaderPatchStatus, $leaderPatchBody] = $this->runApiAction(RendimentoController::class, 'rendimento', 'patch', 'PATCH', $paramsA, ['valor' => 1600.0], $leader->auth_key);
        verify($leaderPatchStatus)->equals(200);
        verify((float) $leaderPatchBody['data']['valor'])->equals(1600.0);

        [$leaderDelStatus] = $this->runApiAction(RendimentoController::class, 'rendimento', 'delete', 'DELETE', $paramsA, [], $leader->auth_key);
        verify($leaderDelStatus)->equals(200);

        // Member A sem rendimentos ativos após remoção -> GET lista devolve 404 (não vê o de Member B)
        [$listAEmptyStatus] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            [],
            $memberA->auth_key
        );
        verify($listAEmptyStatus)->equals(404);

        // Member B continua a ver o seu próprio rendimento
        [$bOwnGetStatus] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'view-rendimento',
            'GET',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamento->id,
                'rendimentoId' => (string) $rendMemberB->id,
            ],
            [],
            $memberB->auth_key
        );
        verify($bOwnGetStatus)->equals(200);
    }
}
