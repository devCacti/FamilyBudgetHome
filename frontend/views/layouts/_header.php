<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
use yii\helpers\Html;

$isPending = Yii::$app->user->can('pending');

$items = [
    // Custom
    [
        'label' => '<span>Criar / Juntar</span><i></i>',
        'url' => ['/familia/escolher'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => $isPending
    ],
    // Secções do Template:
    [
        'id' => 'familia',
        'label' => '<span class="fbh-icon" aria-hidden="true">⌂</span><span>Família</span><i></i>',
        'url' => ['/familia/index'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => $hasFamily
    ],
    [
        'id' => 'orcamento',
        'label' => '<span class="fbh-icon" aria-hidden="true">▤</span><span>Orçamento</span>',
        'url' => ['/orcamento/index'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => $hasFamily
    ],
    [
        'id' => 'rendimentos',
        'label' => '<span class="fbh-icon" aria-hidden="true">↗</span><span>Rendimentos</span>',
        'url' => ['/rendimentos/index'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => $hasFamily
    ],
    [
        'id' => 'bolsas',
        'label' => '<span class="fbh-icon" aria-hidden="true">◉</span><span>Bolsas</span>',
        'url' => ['/bolsas/index'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => $hasFamily
    ],
    [
        'id' => 'despesas',
        'label' => '<span class="fbh-icon" aria-hidden="true">↙</span><span>Despesas</span>',
        'url' => ['/despesas/index'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => $hasFamily
    ],
    [
        'id' => 'membros',
        'label' => '<span class="fbh-icon" aria-hidden="true">♧</span><span>Membros</span>',
        'url' => ['/membros/index'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => $hasFamily
    ],
    // Links originais do Yii2:
    [
        'label' => 'Home',
        'url' => ['/site/index'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => true
    ],
    [
        'label' => 'About',
        'url' => ['/site/about'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => true
    ],
    [
        'label' => 'Contact',
        'url' => ['/site/contact'],
        'linkOptions' => ['class' => 'fbh-nav-link'],
		'visible' => true
    ],
    [
        'label' => 'Signup',
        'url' => ['/site/signup'],
        'visible' => Yii::$app->user->isGuest,
        'linkOptions' => ['class' => 'fbh-nav-link'],
    ],
    [
        'label' => 'Login',
        'url' => ['/site/login'],
        'visible' => Yii::$app->user->isGuest,
        'linkOptions' => ['class' => 'fbh-nav-link'],
    ],
    [
        'label' => 'Logout (' . Html::encode(Yii::$app->user->identity?->username) . ')',
        'url' => ['/site/logout'],
        'linkOptions' => [
            'data-method' => 'post',
            'class' => 'fbh-nav-link',
        ],
        'visible' => !Yii::$app->user->isGuest,
    ],
];

?>
<header id="header">
    <?php NavBar::begin(
        [
            'brandOptions' => ['class' => 'fbh-brand', 'aria-label' => 'Family Budget Home, início'],
            'brandLabel' => '<span class="fbh-brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 11 9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/><path d="M8 10h.01M16 10h.01"/></svg></span><span class="fbh-brand-copy"><strong>FAMILY<span>/</span>HOME</strong><small>FINANÇAS EM FAMÍLIA</small></span>',
            'brandUrl' => $hasFamily ? Yii::$app->homeUrl : null,
            'options' => ['class' => 'fbh-sidebar', 'tag' => 'aside'],
            'collapseOptions' => false,
            'renderInnerContainer' => false,
        ],
    ) ?>

	<?php if ($hasFamily): ?>
		<div class="fbh-sidebar-label">ESPAÇO FAMILIAR</div>
	<?php else: ?>
		<br>
	<?php endif; ?>

    <?= Nav::widget(
        [
            'options' => ['class' => 'fbh-nav'],
            'encodeLabels' => false,
            'items' => $items,
        ],
    ) ?>
	<?php if ($hasFamily): ?>
		<div class="fbh-sidebar-bottom">
			<div class="fbh-sidebar-rule"></div>
			<div class="fbh-family-label">FAMÍLIA ATIVA</div>
			<div class="fbh-family-mini">
				<span class="fbh-family-stack"><i>SF</i><i>MF</i><i>LF</i></span>
				<span><strong>Família Ferreira</strong><small>4 membros</small></span>
				<span class="fbh-chevron">⌄</span>
			</div>
			<div class="fbh-sidebar-note"><span>●</span> Tudo sincronizado</div>
		</div>
    <?php endif; ?>

    <?= Html::button(
        '&#127769;',
        [
            'id' => 'theme-toggle',
            'class' => 'btn btn-link nav-link fs-5',
            'aria-label' => 'Switch to dark mode',
        ],
    ) ?>
    <?php NavBar::end() ?>
</header>
