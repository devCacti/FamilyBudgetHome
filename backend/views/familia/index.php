<?php

use common\models\Familia;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\ActionColumn;
use yii\grid\GridView;

/** @var yii\web\View $this */
/** @var backend\models\SearchFamilia $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Familias';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="familia-index">

    <h1><?= Html::encode($this->title) ?></h1>

    <p>
        <?= Html::a('Create Familia', ['create'], ['class' => 'btn btn-success']) ?>
    </p>

    <?php // echo $this->render('_search', ['model' => $searchModel]); ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
        ['class' => 'yii\grid\SerialColumn'],

        'id',
        'nome',
        [
            'attribute' => 'codigo_convite',
            'label' => 'Código de convite',
            'value' => 'codigo.codigo',
        ],
        'created_at',
        'updated_at',
        //'deleted_at',
        [
            'class' => ActionColumn::className(),
            'urlCreator' => function ($action, Familia $model, $key, $index, $column) {
                return Url::toRoute([$action, 'id' => $model->id]);
            }
        ],
    ],
    ]); ?>


</div>
