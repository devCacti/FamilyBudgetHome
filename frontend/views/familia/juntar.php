<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Familia $model */
/** @var string $codigo */
?>
<div class="familia-juntar">
    <h2>Entrar com um Código de Convite</h2>

    <?php $form = ActiveForm::begin(['action' => ['familia/join']]); ?>
        <div class="mb-3">
            <label class="form-label">Código da Família</label>
            <?= Html::textInput('codigo', $codigo, ['class' => 'form-control', 'placeholder' => 'Ex: A8F9B2C1', 'required' => true]) ?>
        </div>
        <?= Html::submitButton('Entrar na Família', ['class' => 'btn btn-success']) ?>
    <?php ActiveForm::end(); ?>
</div>

