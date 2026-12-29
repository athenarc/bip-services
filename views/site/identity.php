<?php

/**
 * Visual identity: logo evolution, colours and special editions.
 *
 * @var yii\web\View $this
 * @var app\models\LogoVersion[] $mainLogos
 * @var app\models\LogoVersion[] $specialEditions
 * @var array<string, array<string, string>> $palette
 */

use yii\helpers\Html;

$this->title = 'BIP! Services - Visual identity';
$this->registerCssFile('@web/css/identity.css', ['depends' => [\app\assets\AppAsset::class]]);
?>

<div class="container identity-page">
    <h1>Visual identity</h1>
    <hr/>

    <?php if ($mainLogos !== []): ?>
        <h3 id="logo">BIP! logo over the years</h3>
        <div class="logo-grid">
            <?php foreach ($mainLogos as $logo): ?>
                <?= $this->render('_identity_logo_card', ['logo' => $logo, 'dateFormat' => 'Y']) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h3 id="colours">Colours</h3>
    <?php foreach ($palette as $group => $colours): ?>
        <h4 class="grey-text"><?= Html::encode($group) ?></h4>
        <ul class="identity-palette">
            <?php foreach ($colours as $hex => $name): ?>
                <li class="identity-colour">
                    <span class="identity-colour__swatch" style="background: <?= Html::encode($hex) ?>"></span>
                    <span><?= Html::encode($name) ?></span>
                    <code><?= Html::encode($hex) ?></code>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endforeach; ?>

    <?php if ($specialEditions !== []): ?>
        <h3 id="special-editions">Special editions</h3>
        <p>From time to time the BIP! logo dresses up for the occasion. Hover over the logos: some of them move.</p>
        <div class="logo-grid">
            <?php foreach ($specialEditions as $logo): ?>
                <?= $this->render('_identity_logo_card', ['logo' => $logo, 'dateFormat' => 'M Y']) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
