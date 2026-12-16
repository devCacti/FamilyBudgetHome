<?php
/** @var yii\web\View $this */


$this->title = 'Família | Orçamentos';
?>
<h1>Orçamento (<?= $model->mes ?>/<?= $model->ano ?>)</h1>

<p>Total de rendimentos: <?= number_format($totalRendimentos, 2, ',', ' ') ?> €</p>
