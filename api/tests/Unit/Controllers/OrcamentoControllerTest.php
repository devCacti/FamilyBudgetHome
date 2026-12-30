<?php

declare(strict_types=1);

namespace api\tests\Unit\Controllers;

use api\modules\v1\controllers\OrcamentoController;
use common\components\Role;

final class OrcamentoControllerTest extends ApiControllerTestCase
{
    public function testNormalCreateListAndViewOrcamento(): void
    {
        $owner = $this->createUser('owner_orc', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Orçamento');

        // Criar orçamento do mês/ano atual -> 201
        [$createStatus, $createBody] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id],
            [],
            $owner->auth_key
        );
        verify($createStatus)->equals(201);
        verify($createBody['status'])->equals('success');
        $orcamentoId = (int) $createBody['data']['id'];
        verify($createBody['data']['id_familia'])->equals($familia->id);
        verify($createBody['data']['mes'])->equals((int) date('n'));
        verify($createBody['data']['ano'])->equals((int) date('Y'));

        // Criar também um orçamento antigo apagado (soft-deleted) para garantir que não aparece na listagem
        $deletedOrc = $this->createOrcamentoForFamily($familia, 1, 2020);
        $deletedOrc->deleted_at = time();
        $deletedOrc->save(false);

        // Listar orçamentos -> 200 e devolve os registos reais (apenas ativos)
        [$listStatus, $listBody] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id],
            [],
            $owner->auth_key
        );
        verify($listStatus)->equals(200);
        verify(count($listBody['data']))->equals(1);
        verify($listBody['data'][0]['id'])->equals($orcamentoId);

        // Ver orçamento individual (com IDs passados como strings da URL) -> 200
        [$viewStatus, $viewBody] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'view-orcamento',
            'GET',
            [
                'familiaId' => (string) $familia->id,
                'orcamentoId' => (string) $orcamentoId,
            ],
            [],
            $owner->auth_key
        );
        verify($viewStatus)->equals(200);
        verify($viewBody['data']['id'])->equals($orcamentoId);
    }

    public function testUserErrorsDuplicateMonthAndEmptyOrcamentos(): void
    {
        $leader = $this->createUser('leader_orc', Role::Leader);
        $owner = $this->createUser('owner_orc2', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Sem Orçamentos');
        $this->addMemberToFamily($familia, $leader, Role::Leader);

        // Família sem orçamentos -> 404
        [$emptyStatus] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'view',
            'GET',
            ['familiaId' => (string) $familia->id],
            [],
            $leader->auth_key
        );
        verify($emptyStatus)->equals(404);

        // Primeiro create -> 201; segundo create no mesmo mês/ano -> 400
        [$firstStatus] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id],
            [],
            $leader->auth_key
        );
        verify($firstStatus)->equals(201);

        [$dupStatus, $dupBody] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id],
            [],
            $leader->auth_key
        );
        verify($dupStatus)->equals(400);
        verify($dupBody['status'])->equals('error');
    }

    public function testStrangeRouteParametersDoNotCause500(): void
    {
        $owner = $this->createUser('owner_weird_orc', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Weird Orc');

        foreach (['0', '-1', 'nao-numerico'] as $badId) {
            [$s1] = $this->runApiAction(OrcamentoController::class, 'orcamento', 'view', 'GET', ['familiaId' => $badId], [], $owner->auth_key);
            verify($s1)->equals(404);

            [$s2] = $this->runApiAction(
                OrcamentoController::class,
                'orcamento',
                'view-orcamento',
                'GET',
                ['familiaId' => (string) $familia->id, 'orcamentoId' => $badId],
                [],
                $owner->auth_key
            );
            verify($s2)->equals(404);
        }
    }

    public function testCrossFamilyHierarchicalIdorAndRoleRestrictions(): void
    {
        $owner1 = $this->createUser('owner_orc_f1', Role::Owner);
        $familia1 = $this->createFamilyWithOwner($owner1, 'Família Orc 1');
        $member1 = $this->createUser('member_orc_f1', Role::Member);
        $this->addMemberToFamily($familia1, $member1, Role::Member);
        $pending = $this->createUser('pending_orc', Role::Pending);

        $owner2 = $this->createUser('owner_orc_f2', Role::Owner);
        $familia2 = $this->createFamilyWithOwner($owner2, 'Família Orc 2');
        $orcamento2 = $this->createOrcamentoForFamily($familia2);

        // Owner da Família 1 tenta ver/criar orçamentos na Família 2 -> 403
        [$crossList] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'view',
            'GET',
            ['familiaId' => (string) $familia2->id],
            [],
            $owner1->auth_key
        );
        verify($crossList)->equals(403);

        [$crossCreate] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'create',
            'POST',
            ['familiaId' => (string) $familia2->id],
            [],
            $owner1->auth_key
        );
        verify($crossCreate)->equals(403);

        // IDOR hierárquico: familiaId da Família 1 + orcamentoId da Família 2 -> 404
        [$idorView] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'view-orcamento',
            'GET',
            ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orcamento2->id],
            [],
            $owner1->auth_key
        );
        verify($idorView)->equals(404);

        // Member e Pending não podem ver nem criar orçamentos (AccessControl sem Yii::$app->user) -> 403
        [$memberStatus] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'view',
            'GET',
            ['familiaId' => (string) $familia1->id],
            [],
            $member1->auth_key
        );
        verify($memberStatus)->equals(403);

        [$pendingStatus] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'create',
            'POST',
            ['familiaId' => (string) $familia1->id],
            [],
            $pending->auth_key
        );
        verify($pendingStatus)->equals(403);
    }
}
