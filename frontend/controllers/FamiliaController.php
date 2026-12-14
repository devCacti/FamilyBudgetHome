<?php

namespace frontend\controllers;

use common\components\FamiliaRole;
use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use common\models\Familia;
use yii\web\NotFoundHttpException;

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
						'roles' => ['createFamily'],
					],
                    [
                        'actions' => ['delete', 'index'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    public function actionIndex(): string
    {
        return $this->render('index');
    }

    public function actionCreate()
    {
        $model = new Familia();

        if ($this->request->isPost && $model->load($this->request->post())) {

            // Atribuir Owner
            $model->owner_id = Yii::$app->user->id;

            // Guardar a família
            if ($model->save()) {
                FamiliaRole::set(Yii::$app->user->id, FamiliaRole::LEADER);
                Yii::$app->session->setFlash('success', 'Família criada com sucesso!');
                return $this->redirect(['site/index']);
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionDelete()
    {
		// Verificar se o utilizador tem permissão para eliminar a familia
		if (!Yii::$app->user->can("eliminateFamily")) {
			return $this->redirect(['site/index']);
		}

		$model = Familia::findOne([
			"owner_id" => Yii::$app->user->id,
			"deleted_at" => null,
		]);
        
        if ($model === null) {
            throw new NotFoundHttpException('Familia não encontrada');
        }

        if ($this->request->isPost) {
			$model->deleted_at = time();

            if ($model->save(false)) {
                Yii::$app->session->setFlash('success', 'Família eliminada com sucesso!');
                return $this->redirect(['site/index']);
            }

			Yii::$app->session->setFlash('error', 'Não foi possível eliminar a família.');
        }

        return $this->render('delete', ['model' => $model]);
    }
}
