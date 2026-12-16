<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Familia $model */
?>

<div class="familia-create">
    <p class="familia-escolher__option-label">01 / COMEÇAR DE NOVO</p>
    <h2>Criar uma família</h2>
    <p class="familia-escolher__description">Cria o teu espaço familiar e convida os restantes membros.</p>

    <?php $form = ActiveForm::begin([
        'action' => ['familia/create'],
        'fieldConfig' => [
            'options' => ['class' => 'familia-escolher__field'],
            'labelOptions' => ['class' => 'familia-escolher__label'],
            'inputOptions' => ['class' => 'familia-escolher__input'],
            'errorOptions' => ['class' => 'familia-escolher__error'],
        ],
    ]); ?>

        <?= $form->field($model, 'nome')->textInput([
            'maxlength' => true,
            'placeholder' => 'Ex.: Família Silva',
            'class' => 'familia-escolher__input',
        ]) ?>

        <div class="familia-escolher__submit">
            <?= Html::submitButton('Criar família', ['class' => 'fbh-button fbh-button--primary familia-escolher__button']) ?>
        </div>

    <?php ActiveForm::end(); ?>
</div>