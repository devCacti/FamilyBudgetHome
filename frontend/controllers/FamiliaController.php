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
            if (empty($model->codigo_convite)) {
                $model->codigo_convite = strtoupper(Yii::$app->security->generateRandomString(6));
            }

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Família criada com sucesso!');
                return $this->redirect(['site/index']);
            }
        }

        return $this->render('create', ['model' => $model]);
    }
}