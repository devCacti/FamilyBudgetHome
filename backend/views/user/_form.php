<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\User $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="user-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'username')->textInput() ?>
    <br/>
    <?= $form->field($model, 'email')->textInput() ?>
    <br/>
    <div class="form-group">
        <?= Html::label('Password', 'password', ['class' => 'control-label']) ?>
        <?= Html::passwordInput('password', null, [
            'id' => 'password',
            'class' => 'form-control',
            'autocomplete' => 'new-password',
        ]) ?>
        <?= Html::error($model, 'password_hash', ['class' => 'help-block text-danger']) ?>
    </div>
    <br/>
<<<<<<< HEAD
    <?php if (!$model->isNewRecord): ?>
        <?= $form->field($model, 'status')->textInput() ?>
        <br/>
    <?php endif; ?>
    <?= $form->field($model, 'role')->dropDownList([
            'lider' => 'Líder',
            'member' => 'Membro',
            'admin' => 'Admin',
            'pending' => 'Pendente',
    ], [
        'options' => ['pending' => ['selected' => true]],
    ]) ?>
=======
    <?= $form->field($model, 'status')->textInput() ?>
>>>>>>> origin/dev
    <br/>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
