<?php

namespace backend\modules\api\controllers;

// Incluir os modelos necessários
use Yii;
use yii\rest\Controller; // Tipo de controller para APIs REST (Usado em 'extends Controller')

// Modelos Common
use common\models\Familia;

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
}