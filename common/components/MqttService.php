<?php

namespace common\components;

use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Yii;

/**
 * Serviço responsável por publicar eventos em tempo real no broker Mosquitto (MQTT).
 *
 * Opera em modo fail-safe: se o broker estiver desligado ou inacessível, regista um aviso
 * no log sem nunca interromper nem falhar o pedido HTTP da API.
 */
class MqttService
{
    /**
     * Registo em memória usado em testes unitários quando `captureInMemory => true`.
     *
     * @var array<int, array{topic: string, payload: array, json: string}>
     */
    private static array $capturedMessages = [];

    /**
     * Limpa as mensagens capturadas em memória (usado em testes unitários).
     */
    public static function clearCapturedMessages(): void
    {
        self::$capturedMessages = [];
    }

    /**
     * Devolve as mensagens capturadas em memória (usado em testes unitários).
     *
     * @return array<int, array{topic: string, payload: array, json: string}>
     */
    public static function getCapturedMessages(): array
    {
        return self::$capturedMessages;
    }

    /**
     * Publica um evento padronizado (Signal & Fetch) num ou mais tópicos MQTT.
     *
     * @param string[] $topics Lista de tópicos de destino (ex.: ['familia/5/gestao', 'familia/5/bolsa/7']).
     * @param string $entity Entidade afetada ('familia', 'membro', 'orcamento', 'rendimento', 'bolsa', 'despesa').
     * @param string $action Ação realizada ('created', 'updated', 'deleted', 'joined', 'left').
     * @param int $id ID do recurso afetado (ou user_id no caso de 'membro').
     * @param int $familiaId ID da família associada.
     * @param int|null $actorId ID do utilizador que executou a ação.
     * @param int|null $orcamentoId ID do orçamento (quando aplicável).
     * @param int|null $bolsaId ID da bolsa (quando aplicável).
     * @return bool True se publicado/capturado com sucesso, false caso contrário.
     */
    public static function publishEvent(
        array $topics,
        string $entity,
        string $action,
        int $id,
        int $familiaId,
        ?int $actorId = null,
        ?int $orcamentoId = null,
        ?int $bolsaId = null
    ): bool {
        $topics = array_values(array_unique(array_filter($topics, static fn($t) => is_string($t) && $t !== '')));
        if (empty($topics)) {
            return false;
        }

        $payload = [
            'entity' => $entity,
            'action' => $action,
            'id' => $id,
            'familia_id' => $familiaId,
            'orcamento_id' => $orcamentoId,
            'bolsa_id' => $bolsaId,
            'actor_id' => $actorId,
            'timestamp' => time(),
        ];

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }

        $config = self::getConfig();

        if (!empty($config['captureInMemory'])) {
            foreach ($topics as $topic) {
                self::$capturedMessages[] = [
                    'topic' => $topic,
                    'payload' => $payload,
                    'json' => $json,
                ];
            }
            return true;
        }

        if (empty($config['enabled'])) {
            return false;
        }

        $client = null;
        try {
            $host = (string) ($config['host'] ?? '127.0.0.1');
            $port = (int) ($config['port'] ?? 1883);
            $clientIdPrefix = (string) ($config['clientIdPrefix'] ?? 'familybudgethome-api-');
            $clientId = $clientIdPrefix . bin2hex(random_bytes(4));
            $timeout = (int) ($config['connectTimeout'] ?? 2);
            $qos = (int) ($config['qos'] ?? MqttClient::QOS_AT_MOST_ONCE);

            $settings = (new ConnectionSettings())
                ->setConnectTimeout($timeout)
                ->setSocketTimeout($timeout)
                ->setKeepAliveInterval(10);

            if (!empty($config['username'])) {
                $settings = $settings->setUsername((string) $config['username']);
            }
            if (!empty($config['password'])) {
                $settings = $settings->setPassword((string) $config['password']);
            }

            $client = new MqttClient($host, $port, $clientId, MqttClient::MQTT_3_1_1);
            $client->connect($settings, true);

            foreach ($topics as $topic) {
                $client->publish($topic, $json, $qos);
            }

            $client->disconnect();
            return true;
        } catch (\Throwable $e) {
            if ($client !== null) {
                try {
                    $client->disconnect();
                } catch (\Throwable) {
                    // Ignorar erro ao fechar ligação já quebrada
                }
            }

            Yii::warning(
                'Falha ao publicar evento MQTT [' . implode(', ', $topics) . ']: ' . $e->getMessage(),
                __METHOD__
            );
            return false;
        }
    }

    /**
     * Obtém a configuração MQTT a partir de params com valores por omissão seguros.
     *
     * @return array
     */
    private static function getConfig(): array
    {
        $defaults = [
            'enabled' => true,
            'host' => '127.0.0.1',
            'port' => 1883,
            'username' => null,
            'password' => null,
            'clientIdPrefix' => 'familybudgethome-api-',
            'connectTimeout' => 2,
            'qos' => MqttClient::QOS_AT_MOST_ONCE,
            'captureInMemory' => false,
        ];

        $configured = (Yii::$app !== null && isset(Yii::$app->params['mqtt']) && is_array(Yii::$app->params['mqtt']))
            ? Yii::$app->params['mqtt']
            : [];

        return array_merge($defaults, $configured);
    }
}
