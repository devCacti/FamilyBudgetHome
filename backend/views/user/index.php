<?php

use common\models\User;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\SearchUser $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Users';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Create User', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

<<<<<<< HEAD
            //'id',
=======
            'id',
>>>>>>> origin/dev
            'username',
            'email:email',
            [
                "attribute" => "status",
                "value" => fn($model) => $model->status == 9 ? "Inativo" : "Ativo"
            ],
<<<<<<< HEAD
            [
                'label' => 'Role',
                'value' => function(User $model){
                    $roles = Yii::$app->authManager->getRolesByUser($model->id);
                    return $roles ? key($roles) : '-';
                }
            ],
            //'auth_key',
            //'password_hash',
            //'password_reset_token',
            'created_at',
            'updated_at',
=======
            'auth_key',
            'password_hash',
            'password_reset_token',
            //'created_at',
            //'updated_at',
>>>>>>> origin/dev
            //'verification_token',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, User $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                 }
            ],
        ],
    ]); ?>


</div>
