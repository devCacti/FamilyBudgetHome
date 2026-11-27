<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;
$this->title = 'Juntar-se a uma Família';
?>
<div class="familia-juntar">
    <h2>Inserir Código de Convite</h2>

    <?php $form = ActiveForm::begin(); ?>
        <div class="mb-3">
            <label class="form-label">Código da Família</label>
            <?= Html::textInput('codigo_convite', '', ['class' => 'form-control', 'placeholder' => 'Ex: A8F9B2C1', 'required' => true]) ?>
        </div>
        <?= Html::submitButton('Entrar na Família', ['class' => 'btn btn-success']) ?>
    <?php ActiveForm::end(); ?>
</div>