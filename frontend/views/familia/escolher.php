<?php
/** @var yii\web\View $this */
/** @var common\models\Familia $model */
/** @var string $codigo */

$this->title = 'Escolher Família';
?>
<div class="familia-escolher container py-4">
    <div class="text-center mb-4">
        <h1>Quase lá!</h1>
        <p>Para começares a gerir despesas e orçamentos, escolhe uma opção.</p>
    </div>

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <?= $this->render('create', ['model' => $model]) ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <?= $this->render('juntar', ['model' => $model, 'codigo' => $codigo]) ?>
                </div>
            </div>
        </div>
    </div>
</div>