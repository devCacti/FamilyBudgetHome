<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\helpers\Html;

$this->title = 'Família | Family Budget Home';
$this->params['meta_description'] = 'Resumo do orçamento, rendimentos e despesas da família.';
$this->params['meta_keywords'] = 'orçamento familiar, rendimentos, despesas, poupança';
$this->params['bodyClass'] = trim(($this->params['bodyClass'] ?? '') . ' fbh-theme--dark');

// Valores padrão para demonstração.
$categories = [
    ['icon' => '01', 'class' => 'food', 'name' => 'Alimentação', 'limit' => 'Limite: 600 €', 'amount' => '342,80 €', 'percent' => '57%'],
    ['icon' => '02', 'class' => 'home', 'name' => 'Casa', 'limit' => 'Limite: 600 €', 'amount' => '281,60 €', 'percent' => '47%'],
    ['icon' => '03', 'class' => 'fun', 'name' => 'Lazer', 'limit' => 'Limite: 300 €', 'amount' => '180,00 €', 'percent' => '60%'],
];
$expenses = [
    ['icon' => '⌂', 'class' => 'market', 'name' => 'Continente', 'detail' => 'Cartão ·· 2841', 'category' => 'ALIMENTAÇÃO', 'tag' => '', 'date' => 'HOJE, 10:42', 'amount' => '− 68,40 €'],
    ['icon' => '⌂', 'class' => 'home', 'name' => 'EDP Comercial', 'detail' => 'Débito direto', 'category' => 'CASA', 'tag' => 'blue', 'date' => '14 OUT, 09:15', 'amount' => '− 92,30 €'],
    ['icon' => '✎', 'class' => 'school', 'name' => 'Papelaria Central', 'detail' => 'Cartão ·· 1190', 'category' => 'EDUCAÇÃO', 'tag' => 'lilac', 'date' => '12 OUT, 16:08', 'amount' => '− 24,50 €'],
    ['icon' => '✳', 'class' => 'fun', 'name' => 'Cinema City', 'detail' => 'Cartão ·· 2841', 'category' => 'LAZER', 'tag' => 'peach', 'date' => '11 OUT, 20:30', 'amount' => '− 18,00 €'],
];
$members = [
    ['initials' => 'SF', 'class' => 'rose', 'name' => 'Sofia Ferreira', 'role' => 'Administradora'],
    ['initials' => 'MF', 'class' => 'blue', 'name' => 'Miguel Ferreira', 'role' => 'Membro'],
    ['initials' => 'LF', 'class' => 'yellow', 'name' => 'Leonor Ferreira', 'role' => 'Membro'],
    ['initials' => 'AF', 'class' => 'green', 'name' => 'André Ferreira', 'role' => 'Membro'],
];
$chartBars = [
    [58, 28],
    [73, 35],
    [65, 30],
    [86, 43],
    [77, 32],
    [96, 39],
];
?>

<div class="fbh-app">
    <main class="fbh-content">
            <section class="fbh-welcome" id="familia">
                <div>
                    <p class="fbh-eyebrow"><span aria-hidden="true"></span> QUARTA-FEIRA · 15 OUTUBRO 2025</p>
                    <h1>O vosso dinheiro,<br><em>em boa companhia.</em></h1>
                    <p class="fbh-subtitle">Um olhar simples sobre as finanças da Família Ferreira.</p>
                </div>
                <?= Html::a(
                    '<span aria-hidden="true">＋</span> NOVA DESPESA',
                    '#despesas',
                    ['class' => 'fbh-button fbh-button--primary', 'encode' => false],
                ) ?>
            </section>

            <section class="fbh-stat-grid" aria-label="Resumo financeiro">
                <article class="fbh-stat-card fbh-stat-card--featured">
                    <div class="fbh-stat-heading"><span>SALDO DISPONÍVEL</span><span class="fbh-stat-icon">€</span></div>
                    <strong class="fbh-stat-value">2 845<span>,60</span><small>€</small></strong>
                    <div class="fbh-stat-foot"><span class="fbh-trend">↗ 8,2%</span><span>este mês</span></div>
                    <div class="fbh-stat-spark" aria-hidden="true">
                        <?php foreach ([28, 43, 37, 56, 49, 68, 59, 82, 70, 100] as $height): ?>
                            <i style="--h: <?= (int) $height ?>%"></i>
                        <?php endforeach; ?>
                    </div>
                </article>
                <article class="fbh-stat-card" id="rendimentos">
                    <div class="fbh-stat-heading"><span>RENDIMENTOS</span><span class="fbh-stat-icon fbh-icon--income">↗</span></div>
                    <strong class="fbh-stat-value">3 650<small>€</small></strong>
                    <div class="fbh-stat-foot"><span>02 entradas</span><span class="fbh-stat-context">· mês atual</span></div>
                    <div class="fbh-stat-line"><i style="width:73%"></i></div>
                </article>
                <article class="fbh-stat-card" id="despesas-resumo">
                    <div class="fbh-stat-heading"><span>DESPESAS</span><span class="fbh-stat-icon fbh-icon--expense">↙</span></div>
                    <strong class="fbh-stat-value">804<small>,40 €</small></strong>
                    <div class="fbh-stat-foot"><span class="fbh-trend">↓ 12,5%</span><span class="fbh-stat-context">· vs. mês anterior</span></div>
                    <div class="fbh-stat-line fbh-line--gold"><i style="width:46%"></i></div>
                </article>
                <article class="fbh-stat-card" id="objetivos">
                    <div class="fbh-stat-heading"><span>POUPANÇA</span><span class="fbh-stat-icon fbh-icon--save">◎</span></div>
                    <strong class="fbh-stat-value">1 200<small>€</small></strong>
                    <div class="fbh-stat-foot"><span>60% do objetivo</span><span class="fbh-stat-context">· 2 000 €</span></div>
                    <div class="fbh-stat-line fbh-line--violet"><i style="width:60%"></i></div>
                </article>
            </section>

            <section class="fbh-dashboard-grid">
                <article class="fbh-panel fbh-overview-panel" id="orcamento">
                    <div class="fbh-panel-header">
                        <div><span class="fbh-panel-kicker">PANORAMA</span><h2>O ritmo do vosso mês</h2></div>
                        <span class="fbh-select">ÚLTIMOS 6 MESES <span aria-hidden="true">⌄</span></span>
                    </div>
                    <div class="fbh-chart-summary">
                        <strong>3 650 €</strong>
                        <span>rendimento médio mensal</span>
                        <span class="fbh-chart-legend"><i></i> ENTRADAS <b></b> SAÍDAS</span>
                    </div>
                    <div class="fbh-chart" role="img" aria-label="Gráfico ilustrativo de rendimentos e despesas dos últimos seis meses">
                        <div class="fbh-chart-y"><span>4K</span><span>3K</span><span>2K</span><span>1K</span><span>0</span></div>
                        <div class="fbh-chart-plot">
                            <div class="fbh-chart-grid"><i></i><i></i><i></i><i></i><i></i></div>
                            <div class="fbh-chart-columns">
                                <?php foreach ($chartBars as [$income, $expense]): ?>
                                    <div class="fbh-chart-pair">
                                        <i style="--bar: <?= (int) $income ?>%"></i>
                                        <i class="fbh-bar--expense" style="--bar: <?= (int) $expense ?>%"></i>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="fbh-chart-x"><span>MAI</span><span>JUN</span><span>JUL</span><span>AGO</span><span>SET</span><span>OUT</span></div>
                        </div>
                    </div>
                </article>

                <article class="fbh-panel fbh-budget-panel" id="bolsas">
                    <div class="fbh-panel-header">
                        <div><span class="fbh-panel-kicker">PLANO DE OUTUBRO</span><h2>Orçamento em curso</h2></div>
                        <?= Html::a('DETALHES ↗', '#bolsas', ['class' => 'fbh-text-link']) ?>
                    </div>
                    <div class="fbh-budget-total"><strong>804,40 €</strong><span> / 1 500,00 €</span></div>
                    <div class="fbh-budget-progress"><span style="width:54%"></span></div>
                    <p class="fbh-budget-note">54% do orçamento utilizado <strong>· dentro do plano</strong></p>
                    <div class="fbh-category-list">
                        <?php foreach ($categories as $category): ?>
                            <div class="fbh-category-row">
                                <span class="fbh-category-icon fbh-category-icon--<?= Html::encode($category['class']) ?>"><?= Html::encode($category['icon']) ?></span>
                                <span class="fbh-category-name"><?= Html::encode($category['name']) ?><small><?= Html::encode($category['limit']) ?></small></span>
                                <span class="fbh-category-amount"><?= Html::encode($category['amount']) ?><small><?= Html::encode($category['percent']) ?></small></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            </section>

            <section class="fbh-dashboard-grid fbh-dashboard-grid--bottom">
                <article class="fbh-panel fbh-transactions-panel" id="despesas">
                    <div class="fbh-panel-header">
                        <div><span class="fbh-panel-kicker">MOVIMENTOS</span><h2>Despesas recentes</h2></div>
                        <?= Html::a('VER TUDO ↗', '#despesas', ['class' => 'fbh-text-link']) ?>
                    </div>
                    <div class="fbh-table-wrap">
                        <table class="fbh-table">
                            <thead><tr><th>DESCRIÇÃO</th><th>CATEGORIA</th><th>DATA</th><th class="fbh-align-right">VALOR</th></tr></thead>
                            <tbody>
                                <?php foreach ($expenses as $expense): ?>
                                    <tr>
                                        <td>
                                            <span class="fbh-merchant-icon fbh-merchant-icon--<?= Html::encode($expense['class']) ?>"><?= Html::encode($expense['icon']) ?></span>
                                            <span class="fbh-merchant"><?= Html::encode($expense['name']) ?><small><?= Html::encode($expense['detail']) ?></small></span>
                                        </td>
                                        <td><span class="fbh-tag<?= $expense['tag'] === '' ? '' : ' fbh-tag--' . Html::encode($expense['tag']) ?>"><?= Html::encode($expense['category']) ?></span></td>
                                        <td><?= Html::encode($expense['date']) ?></td>
                                        <td class="fbh-align-right fbh-expense-value"><?= Html::encode($expense['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="fbh-panel fbh-family-panel" id="membros">
                    <div class="fbh-panel-header">
                        <div><span class="fbh-panel-kicker">A EQUIPA</span><h2>Família Ferreira</h2></div>
                        <?= Html::a('＋', '#membros', ['class' => 'fbh-add-member', 'aria-label' => 'Adicionar membro']) ?>
                    </div>
                    <div class="fbh-member-list">
                        <?php foreach ($members as $member): ?>
                            <div class="fbh-member-row">
                                <span class="fbh-avatar fbh-avatar--<?= Html::encode($member['class']) ?>"><?= Html::encode($member['initials']) ?></span>
                                <span class="fbh-member-name"><?= Html::encode($member['name']) ?><small><?= Html::encode($member['role']) ?></small></span>
                                <span class="fbh-member-status" aria-label="Ativo">●</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="fbh-family-foot">4 MEMBROS <span>·</span> UM OBJETIVO PARTILHADO</div>
                </article>
            </section>

    </main>
</div>
