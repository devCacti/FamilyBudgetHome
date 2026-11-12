<?php

namespace backend\controllers;

use common\models\User;
use backend\models\SearchUser;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;

/**
 * UserController implements the CRUD actions for User model.
 */
class UserController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(
            parent::behaviors(),
            [
                'verbs' => [
                    'class' => VerbFilter::className(),
                    'actions' => [
                        'delete' => ['POST'],
                    ],
                ],
            ]
        );
    }

    /**
     * Lists all User models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $searchModel = new SearchUser();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single User model.
     * @param int $id
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);

        $auth = Yii::$app->authManager;
        $roles = $auth->getRolesByUser($model->id);
        $model->role = !empty($roles) ? key($roles) : null;

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new User model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $model = new User();
        $model->role = "pending";
        $auth = Yii::$app->authManager;

        if ($this->request->isPost) {
            $password = $this->request->post("password");

            if ($model->load($this->request->post())) {
                if (empty($password)) {
                    $model->addError("password_hash", "A password é obrigatoria");
                } else {
                    $model->setPassword($password);
                    $model->generateAuthKey();
                    $model->generateEmailVerificationToken();
                    
                    $model->status = USER::STATUS_ACTIVE;
                    
                    if ($model->save()) {
                        $role = $auth->getRole($model->role);
                        $auth->assign($role, $model->id);

                        return $this->redirect(['view', 'id' => $model->id]);
                    }
                }
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing User model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $auth = Yii::$app->authManager;

        if ($this->request->isPost && $model->load($this->request->post())) {
            $password = $this->request->post('password');

            if (!empty($password)) {
                $model->setPassword($password);
            }

            if ($model->save()) {
                $auth->revokeAll($model->id);
                $role = $auth->getRole($model->role);

                if (!empty($model->role) && $role) {
                    $auth->assign($role, $model->id);
                }

                return $this->redirect(['index']);
            }
        }
        
        $roles = $auth->getRolesByUser($model->id);
        $model->role = !empty($roles) ? key($roles) : null;

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing User model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $model->status = User::STATUS_DELETED;
        $model->save(false);

        return $this->redirect(['index']);
    }

    /**
     * Finds the User model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id
     * @return User the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = User::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }
}
