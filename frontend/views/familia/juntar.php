<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Familia $model */
/** @var string $codigo */
?>
<div class="familia-juntar">
    <p class="familia-escolher__option-label">02 / JÁ TENHO CONVITE</p>
    <h2>Juntar-me a uma família</h2>
    <p class="familia-escolher__description">Introduz o código de convite que recebeste de um membro.</p>

    <?php $form = ActiveForm::begin(['action' => ['familia/join']]); ?>
        <div class="familia-escolher__field">
            <label class="familia-escolher__label" for="codigo">Código de convite</label>
            <?= Html::textInput('codigo', $codigo, [
                'id' => 'codigo',
                'class' => 'familia-escolher__input',
                'placeholder' => 'Ex.: A8F9B2C1',
                'required' => true,
            ]) ?>
        </div>
        <div class="familia-escolher__submit">
            <?= Html::submitButton('Entrar na família', ['class' => 'fbh-button fbh-button--primary familia-escolher__button']) ?>
        </div>
    <?php ActiveForm::end(); ?>
</div>

