<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Familia $model */

$this->title = "Eliminar Familia"
?>

<div class="card border-0 delete-family-card">
    <div class="card-body p-0">
        <h2 class="h4 fw-normal mb-3 delete-family-title">Eliminar família</h2>

        <p class="mb-3 delete-family-description">
            Todos os membros perderão o acesso à família e aos dados partilhados.
        </p>

        <p class="fw-medium mb-4 delete-family-warning">
            Esta ação é permanente e não pode ser anulada.
        </p>

        <button type="button"
                class="btn w-100 btn-delete-family"
                data-bs-toggle="modal"
                data-bs-target="#confirmDeleteFamilyModal">
            Eliminar família
        </button>
    </div>
</div>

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

                <?= Html::beginForm(['familia/delete', 'id' => $model->id], 'post', ['class' => 'd-inline']) ?>
                    <?= Html::submitButton('Confirmar eliminação', [
                        'class' => 'btn btn-danger rounded-3',
                    ]) ?>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</div>
