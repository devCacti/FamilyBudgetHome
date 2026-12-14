<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use common\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\helpers\Html;

$this->render('_head');

$user = Yii::$app->user;
$isAdmin = $user->can('admin');

$hasFamily = !$user->isGuest && !$isAdmin && !$user->can('pending');
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100" data-bs-theme="dark">
<head>
    <?php $this->head() ?>
    <title><?= Html::encode($this->title) ?></title>
</head>
<body class="h-100 <?= Html::encode($this->params['bodyClass'] ?? 'fbh-theme--dark') ?>">
<?php $this->beginBody() ?>

<?= $this->render('_header', ["hasFamily" => $hasFamily]) ?>

<main id="main" class="fbh-main" role="main">
	<?php if ($hasFamily): ?>
		<?= $this->render('_topbar') ?>
	<?php endif; ?>

    <div class="fbh-content">

        <?php if (!empty($this->params['breadcrumbs'])): ?>
            <?= Breadcrumbs::widget(['links' => $this->params['breadcrumbs']]) ?>
        <?php endif ?>
        <?= Alert::widget() ?>

        <?= $content ?>
        <?= $this->render('_footer') ?>
    </div>
</main>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
