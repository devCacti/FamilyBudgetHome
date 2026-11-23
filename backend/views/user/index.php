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

$roleNames = [
    'admin' => 'Admin',
    'lider' => 'Lider',
    'member' => 'Membro',
    'pending' => 'Pendente',
];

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

            //'id',
            'username',
            'email:email',
            [
                "attribute" => "status",
                "value" => function ($model) {
                    if ($model->status == User::STATUS_ACTIVE) return 'Ativo';
                    if ($model->status == User::STATUS_INACTIVE) return 'Inativo';
                    return 'Deletado';
                },
                'filter' => [
                    User::STATUS_ACTIVE => 'Ativo',
                    User::STATUS_INACTIVE => 'Inativo',
                    User::STATUS_DELETED => 'Deletado',
                ],
            ],
            [
                'attribute' => 'role',
                'label' => 'Role',
                'enableSorting' => false,
                'value' => function(User $model) use ($roleNames) { // Usar $roleNames para a função poder aceder às traduções das roles
                    $roles = Yii::$app->authManager->getRolesByUser($model->id);
                    return $roles ? ($roleNames[key($roles)] ?? '-') : '-';
                },
                'filter' => $roleNames, // Traduzir cada role para o português através do filter
            ],
            //'auth_key',
            //'password_hash',
            //'password_reset_token',
            'created_at',
            'updated_at',
            //'verification_token',
            [
                'class' => ActionColumn::className(),
                'urlCreator' => function ($action, User $model, $key, $index, $column) {
                    return Url::toRoute([$action, 'id' => $model->id]);
                },
                'visibleButtons' => [
                    'delete' => function ($model, $key, $index) {
                        return (int)$model->id !== (int)Yii::$app->user->id;
                    },
                ],
            ],
        ],
    ]); ?>


</div>
