<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Familia $model */

$this->title = 'Eliminar Família';
?>

<div class="familia-delete">
    <h1><?= Html::encode($this->title) ?></h1>

    <p class="fbh-delete-desc">
        Todos os membros perderão o acesso à família e aos dados partilhados.
    </p>

    <p class="fbh-delete-warning">
        Esta ação é permanente e não pode ser anulada.
    </p>

    <button type="button"
            class="btn btn-danger"
            data-bs-toggle="modal"
            data-bs-target="#confirmDeleteFamilyModal">
        Eliminar família
    </button>
</div>

<!-- Modal de Confirmação -->
<div class="modal fade" id="confirmDeleteFamilyModal" tabindex="-1" aria-labelledby="confirmDeleteFamilyLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-semibold" id="confirmDeleteFamilyLabel">Eliminar família</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body text-secondary">
                Tens a certeza que queres eliminar esta família? Todos os membros perderão o acesso e <strong>esta ação não pode ser anulada</strong>.
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancelar</button>

                <?= Html::beginForm(['familia/delete'], 'post', ['class' => 'd-inline']) ?>
                    <?= Html::submitButton('Confirmar eliminação', [
                        'class' => 'btn btn-danger rounded-3',
                    ]) ?>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</div>
