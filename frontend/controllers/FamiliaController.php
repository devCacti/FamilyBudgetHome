<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use common\components\FamiliaRole;
use common\models\Familia;
use common\models\Codigo;
use common\models\User;
use common\models\MembroFamilia;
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
                        'actions' => ['index'],
                        'allow' => true,
                        'roles' => ['viewFamily'],
                    ],
                    [
                        'actions' => ['create', 'join', 'delete', 'escolher'],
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
        if (!$this->request->isPost) {
            return $this->redirect(['escolher']);
        }

        $familia = new Familia();

        if ($this->request->isPost && $familia->load($this->request->post())) {

            // Atribuir Owner
            $familia->owner_id = Yii::$app->user->id;

            if (MembroFamilia::isUserMemberOfAnyActiveFamily(Yii::$app->user->id)) {
                Yii::$app->session->setFlash('error', 'Já faz parte de outra família ativa. Não pode criar uma nova.');
                return $this->redirect(['site/index']);
            }

            // Guardar a família
            if ($familia->save()) {
                $membro = new MembroFamilia();
                $membro->id_user = Yii::$app->user->id;
                $membro->id_familia = $familia->id;
                $membro->save();

                FamiliaRole::set(Yii::$app->user->id, FamiliaRole::LEADER);

                Yii::$app->session->setFlash('success', 'Família criada com sucesso!');
                return $this->redirect(['site/index']);
            }
        }

        return $this->render('escolher', ['model' => $familia, 'codigo' => '']);
    }

    //Entrar numa familia
    public function actionJoin()
    {
        if (!$this->request->isPost) {
            return $this->redirect(['escolher']);
        }

        $model = new Familia();
        $post = $this->request->post('Familia', []);
        $textoCodigo = trim($post['id_codigo'] ?? $this->request->post('codigo', ''));

        // Procurar o código na tabela 'codigo'
        $codigoRegisto = Codigo::findOne(['codigo' => $textoCodigo]);

        if ($codigoRegisto) {
            // Procurar a família ativa associada ao ID desse código
            $familia = Familia::findOne([
                'id_codigo' => $codigoRegisto->id,
                'deleted_at' => null,
            ]);

            if ($familia) {
                if (MembroFamilia::isUserMemberOfAnyActiveFamily(Yii::$app->user->id)) {
                    Yii::$app->session->setFlash('error', 'Já faz parte de outra família ativa. Não pode entrar em mais do que uma.');
                    return $this->redirect(['site/index']);
                }

                // Gerar um novo código para a família
                $novoCodigo = $familia->newInvitationCode();
                if ($novoCodigo === null) {
                    Yii::$app->session->setFlash('error', 'Não foi possível neste momento. Tente novamente mais tarde.');
                    return $this->redirect(['site/index']);
                }

                // Criar a associação na tabela membro_familia
                $membro = new MembroFamilia();
                $membro->id_user = Yii::$app->user->id;
                $membro->id_familia = $familia->id;

                if ($membro->save()) {
                    Yii::$app->session->setFlash('success', 'Entrou na família com sucesso!');
                    return $this->redirect(['site/index']);
                }

                Yii::$app->session->setFlash('error', 'Não foi possível entrar na família.');
            } else {
                Yii::$app->session->setFlash('error', 'Nenhuma família ativa associada a este código.');
            }
        } else {
            Yii::$app->session->setFlash('error', 'Código de família inválido.');
        }

        return $this->render('escolher', ['model' => $model, 'codigo' => $textoCodigo]);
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

    public function actionEscolher()
    {
        // Impedir que um utilizador que já faz parte de uma família ativa aceda a esta página
        if (MembroFamilia::isUserMemberOfAnyActiveFamily(Yii::$app->user->id)) {
            Yii::$app->session->setFlash(
                'error',
                'Não pode aceder a esta página porque já faz parte de uma família.'
            );
            return $this->redirect(['site/index']);
        }

        return $this->render('escolher', [
            'model' => new Familia(),
            'codigo' => '',
        ]);
    }
}
