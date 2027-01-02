<?php

declare(strict_types=1);

namespace api\tests\Unit\Controllers;

use api\modules\v1\controllers\FamiliaController;
use common\components\Role;
use common\models\Codigo;
use common\models\Familia;
use common\models\MembroFamilia;

final class FamiliaControllerTest extends ApiControllerTestCase
{
    public function testMultiUserCreateJoinCodeRotationLeaveRejoinUpdateAndDeleteFlow(): void
    {
        $owner = $this->createUser('user_owner', Role::Pending);
        $joiner1 = $this->createUser('user_joiner1', Role::Pending);
        $joiner2 = $this->createUser('user_joiner2', Role::Pending);

        // 1. user_owner cria a família -> 201, recebe Role::Owner e código inicial C1
        [$createStatus, $createBody] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'create',
            'POST',
            [],
            ['nome' => 'Família Silva'],
            $owner->auth_key
        );

        verify($createStatus)->equals(201);
        verify($createBody['status'])->equals('success');
        $familiaId = (int) $createBody['data']['id'];
        $code1 = $createBody['data']['codigo']['codigo'];
        verify($code1)->notEmpty();
        verify(Role::get($owner->id))->equals(Role::Owner);

        // 2. user_joiner1 entra com C1 -> 200, passa a Role::Member e o código muda automaticamente para C2
        [$join1Status, $join1Body] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'join',
            'POST',
            ['id' => $code1],
            [],
            $joiner1->auth_key
        );

        verify($join1Status)->equals(200);
        verify($join1Body['status'])->equals('success');
        verify(Role::get($joiner1->id))->equals(Role::Member);

        $familiaDb = Familia::findOne($familiaId);
        $code2 = $familiaDb->getInvitationCode();
        verify($code2)->notEmpty();
        verify($code2)->notEquals($code1);

        // 3. user_joiner2 tenta entrar com o código antigo C1 -> 404 (código antigo já não funciona!)
        [$staleJoinStatus, $staleJoinBody] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'join',
            'POST',
            ['id' => $code1],
            [],
            $joiner2->auth_key
        );
        verify($staleJoinStatus)->equals(404);
        verify($staleJoinBody['status'])->equals('error');
        verify(Role::get($joiner2->id))->equals(Role::Pending);

        // 4. user_joiner2 entra com o novo código C2 -> 200, entra na mesma família e código roda para C3
        [$join2Status] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'join',
            'POST',
            ['id' => $code2],
            [],
            $joiner2->auth_key
        );
        verify($join2Status)->equals(200);
        verify(Role::get($joiner2->id))->equals(Role::Member);

        $familiaDb->refresh();
        $code3 = $familiaDb->getInvitationCode();
        verify($code3)->notEquals($code2);

        // 5. view / my-familia: owner vê os 3 membros + codigo C3; member vê os 3 membros sem codigo
        [$ownerViewStatus, $ownerView] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'view',
            'GET',
            ['id' => (string) $familiaId],
            [],
            $owner->auth_key
        );
        verify($ownerViewStatus)->equals(200);
        verify(count($ownerView['data']['membros']))->equals(3);
        verify($ownerView['data']['codigo']['codigo'])->equals($code3);

        [$memberMyStatus, $memberMy] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'my-familia',
            'GET',
            [],
            [],
            $joiner1->auth_key
        );
        verify($memberMyStatus)->equals(200);
        verify(count($memberMy['data']['membros']))->equals(3);
        verify($memberMy['data'])->arrayHasNotKey('codigo');

        // 6. user_joiner1 sai com leave -> 200, volta a Role::Pending e deixa de conseguir ver a família
        [$leaveStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'leave',
            'DELETE',
            ['id' => (string) $familiaId],
            [],
            $joiner1->auth_key
        );
        verify($leaveStatus)->equals(200);
        verify(Role::get($joiner1->id))->equals(Role::Pending);

        // Se outro membro (ou ex-membro promovido a member noutra família) tentar ver esta família -> 403
        [$exViewStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'view',
            'GET',
            ['id' => (string) $familiaId],
            [],
            $joiner1->auth_key
        );
        verify($exViewStatus)->equals(403);

        // 7. user_joiner1 volta a entrar com C3 -> reativa registo existente sem duplicar linha em membro_familia
        [$rejoinStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'join',
            'POST',
            ['id' => $code3],
            [],
            $joiner1->auth_key
        );
        verify($rejoinStatus)->equals(200);
        verify(Role::get($joiner1->id))->equals(Role::Member);

        $rowsCount = (int) MembroFamilia::find()
            ->where(['id_familia' => $familiaId, 'id_user' => $joiner1->id])
            ->count();
        verify($rowsCount)->equals(1);

        // 8. user_owner atualiza configurações da família via PUT -> 200
        [$updateStatus, $updateBody] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'update',
            'PUT',
            ['id' => (string) $familiaId],
            [
                'nome' => 'Família Silva Atualizada',
                'permitir_exceder_orcamento' => false,
                'permitir_exceder_bolsa' => true,
            ],
            $owner->auth_key
        );
        verify($updateStatus)->equals(200);
        verify($updateBody['data']['nome'])->equals('Família Silva Atualizada');
        verify($updateBody['data']['permitir_exceder_orcamento'])->equals(0);
        verify($updateBody['data']['permitir_exceder_bolsa'])->equals(1);

        // 9. user_owner elimina a família -> soft delete e TODOS os 3 membros passam a Role::Pending
        [$deleteStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'delete',
            'DELETE',
            ['id' => (string) $familiaId],
            [],
            $owner->auth_key
        );
        verify($deleteStatus)->equals(200);

        $deletedFamilia = Familia::findOne($familiaId);
        verify($deletedFamilia->deleted_at)->notNull();
        verify(Role::get($owner->id))->equals(Role::Pending);
        verify(Role::get($joiner1->id))->equals(Role::Pending);
        verify(Role::get($joiner2->id))->equals(Role::Pending);
    }

    public function testUserErrorsAndBusinessRules(): void
    {
        $admin = $this->createUser('admin_user', Role::Admin);
        $owner = $this->createUser('owner_err', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Regras');
        $initialCode = $familia->getInvitationCode();

        // Criar família sem nome -> 422 e NÃO remove a role Admin do utilizador!
        [$badCreateStatus, $badCreateBody] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'create',
            'POST',
            [],
            [],
            $admin->auth_key
        );
        verify($badCreateStatus)->equals(422);
        verify($badCreateBody['data']['errors'])->arrayHasKey('nome');
        verify(Role::get($admin->id))->equals(Role::Admin);

        // Admin associado à família tenta entrar novamente com o código -> 400 e código NÃO roda
        $this->addMemberToFamily($familia, $admin, Role::Admin);
        [$alreadyMemberStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'join',
            'POST',
            ['id' => $initialCode],
            [],
            $admin->auth_key
        );
        verify($alreadyMemberStatus)->equals(400);
        $familia->refresh();
        verify($familia->getInvitationCode())->equals($initialCode);

        // Código apagado (soft-deleted) -> 404
        $pending = $this->createUser('pending_code', Role::Pending);
        $deletedCode = Codigo::generateUniqueCode();
        $deletedCode->deleted_at = time();
        $deletedCode->save(false);

        [$deletedCodeStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'join',
            'POST',
            ['id' => $deletedCode->codigo],
            [],
            $pending->auth_key
        );
        verify($deletedCodeStatus)->equals(404);

        // Owner não pode sair da família sem transferir propriedade -> 403
        [$ownerLeaveStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'leave',
            'DELETE',
            ['id' => (string) $familia->id],
            [],
            $owner->auth_key
        );
        verify($ownerLeaveStatus)->equals(403);

        // Utilizador pending em my-familia -> 404
        [$pendingMyStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'my-familia',
            'GET',
            [],
            [],
            $pending->auth_key
        );
        verify($pendingMyStatus)->equals(404);
    }

    public function testStrangeInputsDoNotCause500(): void
    {
        $owner = $this->createUser('owner_weird', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Weird');
        $pending = $this->createUser('pending_weird', Role::Pending);

        foreach (['0', '-5', 'abc', '9999999'] as $weirdId) {
            [$viewStatus] = $this->runApiAction(FamiliaController::class, 'familia', 'view', 'GET', ['id' => $weirdId], [], $owner->auth_key);
            verify($viewStatus)->equals(404);

            [$updateStatus] = $this->runApiAction(FamiliaController::class, 'familia', 'update', 'PUT', ['id' => $weirdId], ['nome' => 'X'], $owner->auth_key);
            verify($updateStatus)->equals(404);

            [$leaveStatus] = $this->runApiAction(FamiliaController::class, 'familia', 'leave', 'DELETE', ['id' => $weirdId], [], $owner->auth_key);
            verify($leaveStatus)->equals(404);

            [$delStatus] = $this->runApiAction(FamiliaController::class, 'familia', 'delete', 'DELETE', ['id' => $weirdId], [], $owner->auth_key);
            verify($delStatus)->equals(404);
        }

        // Código vazio ou só espaços no join -> 404
        [$blankJoinStatus] = $this->runApiAction(FamiliaController::class, 'familia', 'join', 'POST', ['id' => '   '], [], $pending->auth_key);
        verify($blankJoinStatus)->equals(404);

        // Valores inválidos em update (nome > 255 chars, flag não inteira) -> 422
        [$weirdUpdateStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'update',
            'PUT',
            ['id' => (string) $familia->id],
            [
                'nome' => str_repeat('A', 300),
                'permitir_exceder_orcamento' => 'nao-inteiro',
            ],
            $owner->auth_key
        );
        verify($weirdUpdateStatus)->equals(422);
    }

    public function testCrossFamilySecurityRoleEscalationAndMassAssignmentProtection(): void
    {
        $owner1 = $this->createUser('owner_f1', Role::Owner);
        $familia1 = $this->createFamilyWithOwner($owner1, 'Família 1');
        $leader1 = $this->createUser('leader_f1', Role::Leader);
        $this->addMemberToFamily($familia1, $leader1, Role::Leader);
        $member1 = $this->createUser('member_f1', Role::Member);
        $this->addMemberToFamily($familia1, $member1, Role::Member);

        $owner2 = $this->createUser('owner_f2', Role::Owner);
        $familia2 = $this->createFamilyWithOwner($owner2, 'Família 2');

        // 1. Owner da Família 1 tenta VER, ATUALIZAR e APAGAR a Família 2 -> todos 403!
        [$crossViewStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'view',
            'GET',
            ['id' => (string) $familia2->id],
            [],
            $owner1->auth_key
        );
        verify($crossViewStatus)->equals(403);

        [$crossUpdateStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'update',
            'PUT',
            ['id' => (string) $familia2->id],
            ['nome' => 'Hackeada'],
            $owner1->auth_key
        );
        verify($crossUpdateStatus)->equals(403);

        [$crossDeleteStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'delete',
            'DELETE',
            ['id' => (string) $familia2->id],
            [],
            $owner1->auth_key
        );
        verify($crossDeleteStatus)->equals(403);

        $familia2->refresh();
        verify($familia2->deleted_at)->null();
        verify($familia2->nome)->equals('Família 2');

        // 2. Escalação de roles dentro da mesma família:
        // Member não pode atualizar (403) nem apagar (403)
        [$memberUpdateStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'update',
            'PUT',
            ['id' => (string) $familia1->id],
            ['nome' => 'Member Tentou'],
            $member1->auth_key
        );
        verify($memberUpdateStatus)->equals(403);

        [$memberDeleteStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'delete',
            'DELETE',
            ['id' => (string) $familia1->id],
            [],
            $member1->auth_key
        );
        verify($memberDeleteStatus)->equals(403);

        // Leader pode atualizar (200), mas NÃO pode apagar a família (403 - exclusivo de Owner)
        [$leaderUpdateStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'update',
            'PUT',
            ['id' => (string) $familia1->id],
            ['nome' => 'Leader Atualizou'],
            $leader1->auth_key
        );
        verify($leaderUpdateStatus)->equals(200);

        [$leaderDeleteStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'delete',
            'DELETE',
            ['id' => (string) $familia1->id],
            [],
            $leader1->auth_key
        );
        verify($leaderDeleteStatus)->equals(403);

        // 3. Proteção contra Mass Assignment em PUT update (tentar injetar deleted_at, id_codigo, created_at)
        $originalCodigoId = $familia1->id_codigo;
        $originalCreatedAt = $familia1->created_at;

        [$massAssignStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'update',
            'PUT',
            ['id' => (string) $familia1->id],
            [
                'nome' => 'Nome Seguro',
                'deleted_at' => 1700000000,
                'id_codigo' => 999999,
                'created_at' => 123,
            ],
            $owner1->auth_key
        );
        verify($massAssignStatus)->equals(200);

        $familia1->refresh();
        verify($familia1->deleted_at)->null();
        verify($familia1->id_codigo)->equals($originalCodigoId);
        verify($familia1->created_at)->equals($originalCreatedAt);
    }
}
