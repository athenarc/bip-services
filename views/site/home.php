<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'BIP! Services';
$this->registerCssFile('@web/css/home.css');
$this->registerJsFile('@web/js/indexAnimation.js', ['depends' => [\yii\web\JqueryAsset::class]]);

$servicesByLabel = [];
foreach (Yii::$app->params['services'] as $service) {
    $servicesByLabel[$service['label']] = $service;
}

$finder = $servicesByLabel['Finder'] ?? null;
$scholar = $servicesByLabel['Scholar'] ?? null;
$library = $servicesByLabel['Library'] ?? null;
$spaces = $servicesByLabel['Spaces'] ?? null;

$serviceIcons = [
    'Finder' => 'fa-solid fa-magnifying-glass',
    'Scholar' => 'fa-solid fa-graduation-cap',
    'Library' => 'fa-solid fa-book',
    'Spaces' => 'fa-solid fa-layer-group',
];

$renderCard = static function ($service, $extraClass = '') use ($serviceIcons) {
    if ($service === null) {
        return;
    }
    $classes = trim('service-card btn btn-default bip-animate ' . $extraClass);
    $iconClass = $serviceIcons[$service['label']] ?? null;
    ?>
    <a class="<?= Html::encode($classes) ?>" role="button" href="<?= Url::to($service['url']) ?>">
        <div class="service-header main-green">
            <?php if ($iconClass !== null): ?>
                <i class="<?= Html::encode($iconClass) ?> service-header-icon" aria-hidden="true"></i>
            <?php endif; ?>
            <span><?= Html::encode($service['label']) ?></span>
        </div>
        <div class="service-description grey-text">
            <?= Html::encode($service['description']) ?>
        </div>
    </a>
    <?php
};
?>

<div class="site-index site-home">
    <div class="jumbotron home-hero">
        <h1>
            <a href="<?= Url::to(['blog/default/view', 'id' => 1]) ?>">
                <?= $this->render('_logo-flame') ?>
            </a>
        </h1>
        <p class="home-tagline">Amplifying valuable research</p>

        <div class="home-services">
            <div class="home-services-top">
                <?php $renderCard($finder, 'service-card--finder'); ?>
                <div class="home-services-stack">
                    <?php $renderCard($scholar, 'service-card--stack'); ?>
                    <?php $renderCard($library, 'service-card--stack'); ?>
                </div>
            </div>
            <?php $renderCard($spaces, 'service-card--spaces'); ?>
        </div>
    </div>
</div>
