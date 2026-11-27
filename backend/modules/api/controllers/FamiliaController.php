<?php

namespace backend\modules\api\controllers;

// Incluir os modelos necessários
use Yii;
use yii\rest\Controller; // Tipo de controller para APIs REST (Usado em 'extends Controller')

// Modelos Common
use common\models\Familia;
use yii\filters\auth\HttpBearerAuth;

class FamiliaController extends Controller
{
    public function behaviors()
    {
        $behaviors = parent::behaviors();

        // Adicionar autenticação via Bearer Token
        $behaviors['authenticator'] = [
            'class' => \yii\filters\auth\HttpBearerAuth::class,
        ];

        // Adicionar filtro de verbos para os endpoints do controller
        $behaviors['verbFilter'] = [
            'class' => \yii\filters\VerbFilter::class,
            'actions' => [
                'create' => ['POST'], // Apenas permitir POST para o endpoint create
            ],
        ];

        return $behaviors;
    }
    /**
     * Endpoint: /backend/web/api/familia/create
     * 
     * Método: POST
     */
    public function actionCreate()
    {
        $model = new Familia();
        $model->nome = Yii::$app->request->getBodyParam('nome'); // Obter o nome da família do corpo da requisição

        // Obter o ID do usuário autenticado (owner_id)
        $model->owner_id = Yii::$app->user->id;

        // Se foi possível guardar o registo da família, retornar uma resposta de sucesso
        if ($model->save()) {
            Yii::$app->response->statusCode = 201; // Created
            return [
                'message' => 'Familia created successfully.',
                'status' => 'success',
                'familia' => $model->toArray([], ['owner']),
            ];
        }

        Yii::$app->response->statusCode = 422; // Unprocessable Entity
        return [
            'message' => 'Familia creation failed.',
            'status' => 'error',
            'errors' => $model->errors,
        ];
    }

    /**
     * Endpoint: /backend/web/api/familia/{id}
     * 
     * Método: DELETE
	 * Soft Delete: nao apaga a linha, apenas preenche o deleted_at
     */
    public function actionDelete($id)
    {
		// Verificar se o user atual tem premissão para eliminar a familia
		if (!Yii::$app->user->can("eliminateFamily")) {
			Yii::$app->response->statusCode = 403;

			return [
				"message" => "Familia deletion is not possible",
				"status" => "error",

			];
		}

		$model = Familia::find()
			->where(["id" => $id, "deleted_at" => null])->one();

		if ($model === null) {
			Yii::$app->response->statusCode = 500;

			return [
				"message" => ",",
				"status" => "error"
			];
		}

		/*
		// Descomentar quando o owner_id da tabela familia estiver a funcionar
		if ($model->owner_id != Yii::$app->user->id) {
			Yii::$app->response->statusCode = 403;

			return [
				"message" => "Familia deletion is not possible",
				"status" => "error",

			];
		}
		 */

		// updateAttributes() grava só esta coluna, sem passar pela validação
		$updated = $model->updateAttributes([
			"deleted_at" => time(),
		]);

		if ($updated === false) {
			Yii::$app->response->statusCode = 500;

			return [
				"message" => "Familia deletion failed.",
				"status" => "error",
				"errors" => $model->errors

			];
		}

        Yii::$app->response->statusCode = 200; 
        return [
            "message" => "Familia deleted successfully.",
            "status" => "success",
            "familia" => $model,
        ];
    }
}
