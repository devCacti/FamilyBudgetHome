<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use common\models\Familia;

class FamiliaController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['create'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    public function actionCreate()
    {
        $model = new Familia();

        if ($this->request->isPost && $model->load($this->request->post())) {

            // Guardar a família
            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Família criada com sucesso!');
                return $this->redirect(['site/index']);
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionDelete()
    {
		// Nao vai funcionar
        $model = Familia::find();
        return $this->render('delete', ['model' => $model]);
    }
}
