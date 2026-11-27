<?php
use yii\helpers\Html;
$this->title = 'Configurar Família';
?>
<div class="familia-escolher text-center mt-5">
    <h2>Quase lá!</h2>
    <p>Para começares a gerir despesas e orçamentos, precisas de pertencer a uma família.</p>
    
    <div class="mt-4">
        <?= Html::a('Criar Nova Família', ['familia/create'], ['class' => 'btn btn-primary btn-lg me-2']) ?>
        <?= Html::a('Tenho um Código de Convite', ['familia/juntar'], ['class' => 'btn btn-outline-secondary btn-lg']) ?>
    </div>
</div>