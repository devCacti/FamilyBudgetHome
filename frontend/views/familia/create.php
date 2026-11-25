<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Familia $model */

$this->title = 'Criar Família';
?>

<div class="familia-create container py-4">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($model, 'nome')->textInput(['maxlength' => true, 'placeholder' => 'Nome da família']) ?>

        <div class="form-group mt-3">
            <?= Html::submitButton('Criar Família', ['class' => 'btn btn-primary']) ?>
        </div>

    <?php ActiveForm::end(); ?>
</div>