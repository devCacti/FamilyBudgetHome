<?php

namespace api\modules\v1\controllers;

use common\models\User;
use yii\rest\Controller;

class BaseApiController extends Controller
{
    public ?User $user = null;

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
