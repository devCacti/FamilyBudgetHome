<?php

namespace api\modules\v1\controllers;

use api\modules\v1\components\BearerAuth;
use common\components\MqttService;
use common\components\Role;
use common\models\User;
use yii\filters\AccessControl;
use yii\rest\Controller;

class BaseApiController extends Controller
{
    public ?User $user = null;

    /**
     * Configura o behavior de autenticação via Bearer Token sem depender de Yii::$app->user.
     *
     * @param array $only Lista opcional de actions onde aplicar o autenticador.
     * @return array
     */
    protected function bearerAuthBehavior(array $only = []): array
    {
        $config = [
            'class' => BearerAuth::class,
            'auth' => function ($identity) {
                $this->user = $identity;
            },
        ];

        if (!empty($only)) {
            $config['only'] = $only;
        }

        return $config;
    }

    /**
     * Configura o behavior AccessControl desacoplado de Yii::$app->user.
     *
     * @param array $rules Lista de regras geradas por roleAccessRule().
     * @return array
     */
    protected function roleAccessBehavior(array $rules): array
    {
        return [
            'class' => AccessControl::class,
            'user' => false,
            'rules' => $rules,
        ];
    }

    /**
     * Cria uma regra de AccessControl baseada na role do utilizador autenticado ($this->user).
     *
     * @param array $actions Actions abrangidas pela regra.
     * @param array $roles Roles permitidas (constantes de Role).
     * @return array
     */
    protected function roleAccessRule(array $actions, array $roles): array
    {
        return [
            'actions' => $actions,
            'allow' => true,
            'matchCallback' => function () use ($roles) {
                if ($this->user === null) {
                    return false;
                }

                return in_array(Role::get($this->user->id), $roles, true);
            },
        ];
    }

    /**
     * Publica um evento MQTT (Signal & Fetch) no(s) tópico(s) da família.
     *
     * @param string[] $topics
     * @param string $entity
     * @param string $action
     * @param int $id
     * @param int $familiaId
     * @param int|null $orcamentoId
     * @param int|null $bolsaId
     */
    protected function publishMqttEvent(
        array $topics,
        string $entity,
        string $action,
        int $id,
        int $familiaId,
        ?int $orcamentoId = null,
        ?int $bolsaId = null
    ): void {
        MqttService::publishEvent(
            $topics,
            $entity,
            $action,
            $id,
            $familiaId,
            $this->user?->id,
            $orcamentoId,
            $bolsaId
        );
    }

    /**
     * Retorna uma resposta de sucesso padronizada.
     *
     * @param mixed $data
     * @param string $message
     * @param int $statusCode
     * @return array
     */
    protected function success($data = null, string $message = 'Sucesso.', int $statusCode = 200): array
    {
        $this->response->statusCode = $statusCode;

        return [
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ];
    }

    /**
     * Retorna uma resposta de erro padronizada.
     *
     * @param string $message
     * @param int $statusCode
     * @param array|null $errors
     * @return array
     */
    protected function error(string $message, int $statusCode = 400, ?array $errors = null): array
    {
        $this->response->statusCode = $statusCode;

        return [
            'status' => 'error',
            'message' => $message,
            'data' => $errors !== null ? ['errors' => $errors] : null,
        ];
    }
}
