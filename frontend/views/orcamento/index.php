<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var common\models\Orcamento $model */
/** @var float $totalRendimentos */

use yii\helpers\Html;

$this->title = 'Família | Orçamentos';
$this->params['meta_description'] = 'Orçamento mensal e rendimentos da família.';
$this->params['bodyClass'] = trim(($this->params['bodyClass'] ?? '') . ' fbh-theme--dark');

$meses = [
    1 => 'Janeiro',
    2 => 'Fevereiro',
    3 => 'Março',
    4 => 'Abril',
    5 => 'Maio',
    6 => 'Junho',
    7 => 'Julho',
    8 => 'Agosto',
    9 => 'Setembro',
    10 => 'Outubro',
    11 => 'Novembro',
    12 => 'Dezembro',
];

$mesNome = $meses[$model->mes] ?? (string) $model->mes;
$familiaNome = $model->familia?->nome ?? 'Família';
$rendimentos = $model->getRendimentos()
    ->where(['deleted_at' => null])
    ->orderBy(['id' => SORT_DESC])
    ->all();
?>

<section class="fbh-welcome" id="orcamento-topo">
    <div>
        <p class="fbh-eyebrow"><span aria-hidden="true"></span> <?= Html::encode(mb_strtoupper($mesNome)) ?> · <?= (int) $model->ano ?></p>
        <h1>Orçamento de <em><?= Html::encode($mesNome) ?>.</em></h1>
        <p class="fbh-subtitle">Resumo do orçamento mensal da família <?= Html::encode($familiaNome) ?>.</p>
    </div>
    <?= Html::a(
        '<span aria-hidden="true">＋</span> GERIR RENDIMENTOS',
        ['/rendimentos/index'],
        ['class' => 'fbh-button fbh-button--primary', 'encode' => false],
    ) ?>
</section>

<section class="fbh-stat-grid" aria-label="Resumo do orçamento">
    <article class="fbh-stat-card fbh-stat-card--featured">
        <div class="fbh-stat-heading"><span>ORÇAMENTO DISPONÍVEL</span><span class="fbh-stat-icon">€</span></div>
        <strong class="fbh-stat-value"><?= Html::encode(number_format((float) $totalRendimentos, 2, ',', ' ')) ?><small>€</small></strong>
        <div class="fbh-stat-foot">
            <span class="fbh-trend"><?= $totalRendimentos > 0 ? '● Ativo' : '● Sem rendimentos' ?></span>
            <span><?= Html::encode($mesNome . ' ' . $model->ano) ?></span>
        </div>
        <div class="fbh-stat-spark" aria-hidden="true">
            <?php foreach ([24, 38, 32, 50, 44, 62, 54, 76, 68, 92] as $height): ?>
                <i style="--h: <?= (int) $height ?>%"></i>
            <?php endforeach; ?>
        </div>
    </article>
</section>

<section class="fbh-panel fbh-transactions-panel" id="orcamento-rendimentos">
    <div class="fbh-panel-header">
        <div>
            <span class="fbh-panel-kicker">RENDIMENTOS DE <?= Html::encode(mb_strtoupper($mesNome)) ?></span>
            <h2>Entradas do orçamento</h2>
        </div>
        <?= Html::a('GERIR ↗', ['/rendimentos/index'], ['class' => 'fbh-text-link']) ?>
    </div>

    <div class="fbh-table-wrap">
        <table class="fbh-table">
            <thead>
                <tr>
                    <th>DESCRIÇÃO</th>
                    <th>TIPO</th>
                    <th class="fbh-align-right">VALOR</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rendimentos)): ?>
                    <tr>
                        <td colspan="3">Nenhum rendimento registado neste mês. O orçamento começa a 0,00 €.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rendimentos as $rendimento): ?>
                        <tr>
                            <td>
                                <span class="fbh-merchant-icon fbh-merchant-icon--market">↗</span>
                                <span class="fbh-merchant">
                                    <?= Html::encode($rendimento->nome) ?>
                                    <small><?= (int) $rendimento->mensal === 1 ? 'Renova automaticamente todos os meses' : 'Apenas neste mês' ?></small>
                                </span>
                            </td>
                            <td>
                                <span class="fbh-tag<?= (int) $rendimento->mensal === 1 ? '' : ' fbh-tag--blue' ?>">
                                    <?= (int) $rendimento->mensal === 1 ? 'MENSAL' : 'PONTUAL' ?>
                                </span>
                            </td>
                            <td class="fbh-align-right">
                                + <?= Html::encode(number_format((float) $rendimento->valor, 2, ',', ' ')) ?> €
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
