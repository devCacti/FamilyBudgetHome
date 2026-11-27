<?php

namespace backend\modules\api\controllers;

// Incluir os modelos necessários
use Yii;
use yii\rest\Controller; // Tipo de controller para APIs REST (Usado em 'extends Controller')

// Modelos Common
use common\models\Familia;

class FamiliaController extends Controller
{
    /**
     * Endpoint: /backend/web/api/familia/create
     * 
     * Método: POST
     */
    public function actionCreate()
    {
        $model = new Familia();
        $model->nome = Yii::$app->request->getBodyParam('nome'); // Obter o nome da família do corpo da requisição

        // Se foi possível guardar o registo da família, retornar uma resposta de sucesso
        if ($model->save()) {
            Yii::$app->response->statusCode = 201; // Created
            return [
                'message' => 'Familia created successfully.',
                'status' => 'success',
                'familia' => $model,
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