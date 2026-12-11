<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Familia $model */
?>

<div class="familia-create">
    <h2>Criar Nova Família</h2>

    <?php $form = ActiveForm::begin(['action' => ['familia/create']]); ?>

        <?= $form->field($model, 'nome')->textInput(['maxlength' => true, 'placeholder' => 'Nome da família']) ?>

        <div class="form-group mt-3">
            <?= Html::submitButton('Criar Família', ['class' => 'btn btn-primary']) ?>
        </div>

    <?php ActiveForm::end(); ?>
</div>