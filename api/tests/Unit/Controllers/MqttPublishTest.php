<?php

declare(strict_types=1);

namespace api\tests\Unit\Controllers;

use api\modules\v1\controllers\BolsaController;
use api\modules\v1\controllers\DespesaController;
use api\modules\v1\controllers\FamiliaController;
use api\modules\v1\controllers\OrcamentoController;
use api\modules\v1\controllers\RendimentoController;
use common\components\MqttService;
use common\components\Role;

final class MqttPublishTest extends ApiControllerTestCase
{
    protected function _before(): void
    {
        parent::_before();
        MqttService::clearCapturedMessages();
    }

    public function testFamiliaEventsPublishToGeralTopicOnly(): void
    {
        $owner = $this->createUser('mqtt_owner', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família MQTT');
        $joiner = $this->createUser('mqtt_joiner', Role::Pending);
        $code = $familia->getInvitationCode();

        // 1. Join -> publica membro/joined em familia/{id}/geral
        MqttService::clearCapturedMessages();
        [$joinStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'join',
            'POST',
            ['id' => $code],
            [],
            $joiner->auth_key
        );
        verify($joinStatus)->equals(200);

        $msgs = MqttService::getCapturedMessages();
        verify(count($msgs))->equals(1);
        verify($msgs[0]['topic'])->equals("familia/{$familia->id}/geral");
        verify($msgs[0]['payload']['entity'])->equals('membro');
        verify($msgs[0]['payload']['action'])->equals('joined');
        verify($msgs[0]['payload']['id'])->equals($joiner->id);
        verify($msgs[0]['payload']['actor_id'])->equals($joiner->id);

        // 2. Update familia -> publica familia/updated em familia/{id}/geral
        MqttService::clearCapturedMessages();
        [$updStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'update',
            'PUT',
            ['id' => (string) $familia->id],
            ['nome' => 'Família MQTT Atualizada'],
            $owner->auth_key
        );
        verify($updStatus)->equals(200);

        $msgs = MqttService::getCapturedMessages();
        verify(count($msgs))->equals(1);
        verify($msgs[0]['topic'])->equals("familia/{$familia->id}/geral");
        verify($msgs[0]['payload']['entity'])->equals('familia');
        verify($msgs[0]['payload']['action'])->equals('updated');

        // 3. Leave -> publica membro/left em familia/{id}/geral
        MqttService::clearCapturedMessages();
        [$leaveStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'leave',
            'DELETE',
            ['id' => (string) $familia->id],
            [],
            $joiner->auth_key
        );
        verify($leaveStatus)->equals(200);

        $msgs = MqttService::getCapturedMessages();
        verify(count($msgs))->equals(1);
        verify($msgs[0]['topic'])->equals("familia/{$familia->id}/geral");
        verify($msgs[0]['payload']['entity'])->equals('membro');
        verify($msgs[0]['payload']['action'])->equals('left');

        // 4. Delete familia -> publica familia/deleted em familia/{id}/geral
        MqttService::clearCapturedMessages();
        [$delStatus] = $this->runApiAction(
            FamiliaController::class,
            'familia',
            'delete',
            'DELETE',
            ['id' => (string) $familia->id],
            [],
            $owner->auth_key
        );
        verify($delStatus)->equals(200);

        $msgs = MqttService::getCapturedMessages();
        verify(count($msgs))->equals(1);
        verify($msgs[0]['topic'])->equals("familia/{$familia->id}/geral");
        verify($msgs[0]['payload']['entity'])->equals('familia');
        verify($msgs[0]['payload']['action'])->equals('deleted');
    }

    public function testOrcamentoAndRendimentoPublishOnlyToGestaoNotGeralOrBolsa(): void
    {
        $owner = $this->createUser('mqtt_owner2', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Gestão');

        // 1. Criar orçamento -> apenas em familia/{id}/gestao
        MqttService::clearCapturedMessages();
        [$orcStatus, $orcBody] = $this->runApiAction(
            OrcamentoController::class,
            'orcamento',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id],
            [],
            $owner->auth_key
        );
        verify($orcStatus)->equals(201);
        $orcamentoId = (int) $orcBody['data']['id'];

        $msgs = MqttService::getCapturedMessages();
        verify(count($msgs))->equals(1);
        verify($msgs[0]['topic'])->equals("familia/{$familia->id}/gestao");
        verify($msgs[0]['payload']['entity'])->equals('orcamento');
        verify($msgs[0]['payload']['action'])->equals('created');

        // 2. Criar/PATCH/DELETE rendimento -> apenas em familia/{id}/gestao (nunca em geral nem bolsa)
        MqttService::clearCapturedMessages();
        [$rendStatus, $rendBody] = $this->runApiAction(
            RendimentoController::class,
            'rendimento',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamentoId],
            ['nome' => 'Salário', 'valor' => 2000.0],
            $owner->auth_key
        );
        verify($rendStatus)->equals(201);
        $rendimentoId = (int) $rendBody['data']['id'];

        $msgs = MqttService::getCapturedMessages();
        verify(count($msgs))->equals(1);
        verify($msgs[0]['topic'])->equals("familia/{$familia->id}/gestao");
        verify($msgs[0]['payload']['entity'])->equals('rendimento');
        verify($msgs[0]['payload']['action'])->equals('created');
        verify($msgs[0]['payload']['id'])->equals($rendimentoId);
        // Nunca expor dados financeiros sensíveis (ex.: 'valor') no payload MQTT
        verify($msgs[0]['payload'])->arrayHasNotKey('valor');
    }

    public function testBolsaAndDespesaPublishToGestaoAndSpecificBolsaTopic(): void
    {
        $owner = $this->createUser('mqtt_owner3', Role::Owner);
        $familia = $this->createFamilyWithOwner($owner, 'Família Bolsas MQTT', 1, 1);
        $member = $this->createUser('mqtt_member3', Role::Member);
        $this->addMemberToFamily($familia, $member, Role::Member);
        $orcamento = $this->createOrcamentoForFamily($familia);

        // 1. Criar bolsa -> publica em gestao
        MqttService::clearCapturedMessages();
        [$bolsaStatus, $bolsaBody] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id],
            ['nome' => 'Supermercado', 'valor_alocado' => 300.0],
            $owner->auth_key
        );
        verify($bolsaStatus)->equals(201);
        $bolsaId = (int) $bolsaBody['data']['id'];

        $msgs = MqttService::getCapturedMessages();
        verify(count($msgs))->equals(1);
        verify($msgs[0]['topic'])->equals("familia/{$familia->id}/gestao");
        verify($msgs[0]['payload']['entity'])->equals('bolsa');
        verify($msgs[0]['payload']['action'])->equals('created');

        // 2. Atualizar bolsa -> publica em gestao E em familia/{id}/bolsa/{bolsaId}
        MqttService::clearCapturedMessages();
        [$patchBolsaStatus] = $this->runApiAction(
            BolsaController::class,
            'bolsa',
            'patch',
            'PATCH',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsaId],
            ['valor_alocado' => 350.0],
            $owner->auth_key
        );
        verify($patchBolsaStatus)->equals(200);

        $msgs = MqttService::getCapturedMessages();
        $topics = array_column($msgs, 'topic');
        verify($topics)->equals([
            "familia/{$familia->id}/gestao",
            "familia/{$familia->id}/bolsa/{$bolsaId}",
        ]);
        verify($msgs[1]['payload']['entity'])->equals('bolsa');
        verify($msgs[1]['payload']['action'])->equals('updated');
        verify($msgs[1]['payload']['bolsa_id'])->equals($bolsaId);

        // 3. Criar despesa -> publica em gestao E em familia/{id}/bolsa/{bolsaId}
        $bolsaModel = \common\models\Bolsa::findOne($bolsaId);
        $this->assignUserToBolsa($bolsaModel, $member);

        MqttService::clearCapturedMessages();
        [$despStatus, $despBody] = $this->runApiAction(
            DespesaController::class,
            'despesa',
            'create',
            'POST',
            ['familiaId' => (string) $familia->id, 'orcamentoId' => (string) $orcamento->id, 'bolsaId' => (string) $bolsaId],
            ['nome' => 'Fruta', 'valor' => 25.0],
            $member->auth_key
        );
        verify($despStatus)->equals(201);
        $despesaId = (int) $despBody['data']['id'];

        $msgs = MqttService::getCapturedMessages();
        $topics = array_column($msgs, 'topic');
        verify($topics)->equals([
            "familia/{$familia->id}/gestao",
            "familia/{$familia->id}/bolsa/{$bolsaId}",
        ]);
        verify($msgs[0]['payload']['entity'])->equals('despesa');
        verify($msgs[0]['payload']['action'])->equals('created');
        verify($msgs[0]['payload']['id'])->equals($despesaId);
        verify($msgs[0]['payload']['actor_id'])->equals($member->id);
        verify($msgs[0]['payload'])->arrayHasNotKey('valor');
    }

    public function testFailedRequestsNeverPublishMqttMessages(): void
    {
        $owner1 = $this->createUser('mqtt_fail_o1', Role::Owner);
        $familia1 = $this->createFamilyWithOwner($owner1, 'Família Fail 1', 0, 0);
        $orc1 = $this->createOrcamentoForFamily($familia1);
        $bolsa1 = $this->createBolsaForOrcamento($orc1, 'Bolsa Limite', 100.0);

        $owner2 = $this->createUser('mqtt_fail_o2', Role::Owner);
        $familia2 = $this->createFamilyWithOwner($owner2, 'Família Fail 2');

        MqttService::clearCapturedMessages();

        // 403 Cross-family delete
        [$s403] = $this->runApiAction(FamiliaController::class, 'familia', 'delete', 'DELETE', ['id' => (string) $familia2->id], [], $owner1->auth_key);
        verify($s403)->equals(403);

        // 422 Validação inválida em rendimento
        [$s422] = $this->runApiAction(RendimentoController::class, 'rendimento', 'create', 'POST', ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1->id], ['nome' => 'Mau', 'valor' => -5], $owner1->auth_key);
        verify($s422)->equals(422);

        // 400 Exceder limite da bolsa em despesa
        [$s400] = $this->runApiAction(DespesaController::class, 'despesa', 'create', 'POST', ['familiaId' => (string) $familia1->id, 'orcamentoId' => (string) $orc1->id, 'bolsaId' => (string) $bolsa1->id], ['nome' => 'Caro', 'valor' => 500.0], $owner1->auth_key);
        verify($s400)->equals(400);

        // Nenhuma mensagem MQTT deve ter sido publicada!
        verify(MqttService::getCapturedMessages())->empty();
    }
}
