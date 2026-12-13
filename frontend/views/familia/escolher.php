<?php
/** @var yii\web\View $this */
/** @var common\models\Familia $model */
/** @var string $codigo */

$this->title = 'Escolher Família';
?>
<div class="familia-escolher">
    <div class="familia-escolher__panel">
        <header class="familia-escolher__header">
            <h1>Como queres começar?</h1>
            <p>Escolhe uma opção para configurares a tua família.</p>
        </header>

        <div class="familia-escolher__options">
            <section class="familia-escolher__card">
                <?= $this->render('create', ['model' => $model]) ?>
            </section>
            <section class="familia-escolher__card">
                <?= $this->render('juntar', ['model' => $model, 'codigo' => $codigo]) ?>
            </section>
        </div>
    </div>
</div>