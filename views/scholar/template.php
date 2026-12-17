<?php

/**
 * Read-only Scholar template definition demo (wireframe of elements).
 *
 * @var yii\web\View $this
 * @var app\models\Templates $template
 * @var app\models\Elements[] $mainElements
 * @var app\models\Elements[] $sidebarElements
 * @var string $liveExampleUrl
 */

use app\components\HtmlContentSanitizer;
use app\models\Templates;
use yii\helpers\Html;

$this->title = 'BIP! Scholar — ' . $template->name;

$this->registerCssFile('@web/css/scholar-template-demo.css', ['depends' => [\app\assets\AppAsset::class]]);

$categoryName = $template->profileTemplateCategory->name ?? null;
$languageLabel = ! empty($template->language)
    ? (Yii::$app->params['languages'][$template->language] ?? $template->language)
    : null;
$hasDescription = trim(strip_tags((string) $template->description)) !== '';
$status = $template->getListingStatus();
$statusLabels = Templates::listingStatusLabels();
$statusIcons = [
    Templates::STATUS_LISTED => 'fa-circle-check',
    Templates::STATUS_PENDING => 'fa-clock',
    Templates::STATUS_UNLISTED => 'fa-pen-to-square',
];
?>

<div id="scholar-template-demo" class="container">
    <header class="scholar-template-demo__header">
        <div class="scholar-template-demo__top">
            <p class="scholar-template-demo__eyebrow">
                <?= Html::a('BIP! Scholar', ['scholar/index'], ['class' => 'main-green']) ?>
                <span aria-hidden="true">/</span>
                Template definition
            </p>
            <?= Html::a(
                '<i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> See live example',
                $liveExampleUrl,
                ['class' => 'btn btn-custom-color btn-sm scholar-template-demo__live', 'target' => '_blank', 'rel' => 'noopener']
            ) ?>
        </div>
        <div class="scholar-template-demo__title-row">
            <h1 class="scholar-template-demo__title"><?= Html::encode($template->name) ?></h1>
            <span class="scholar-template-demo__status scholar-template-demo__status--<?= Html::encode($status) ?>">
                <i class="fa-solid <?= $statusIcons[$status] ?? 'fa-circle' ?>" aria-hidden="true"></i>
                <?= Html::encode($statusLabels[$status] ?? $status) ?>
            </span>
        </div>
        <dl class="scholar-template-demo__meta">
            <?php if ($categoryName !== null): ?>
                <div>
                    <dt>Category</dt>
                    <dd><?= Html::encode($categoryName) ?></dd>
                </div>
            <?php endif; ?>
            <?php if ($languageLabel !== null): ?>
                <div>
                    <dt>Language</dt>
                    <dd><?= Html::encode($languageLabel) ?></dd>
                </div>
            <?php endif; ?>
            <div>
                <dt>URL name</dt>
                <dd><code><?= Html::encode($template->url_name) ?></code></dd>
            </div>
            <div>
                <dt>Elements</dt>
                <dd><?= count($mainElements) + count($sidebarElements) ?></dd>
            </div>
        </dl>
        <?php if ($hasDescription): ?>
            <div class="scholar-template-demo__description">
                <?= HtmlContentSanitizer::purify((string) $template->description) ?>
            </div>
        <?php endif; ?>
    </header>

    <p class="scholar-template-demo__legend">
        Layout preview — elements appear on a researcher profile in this order. Placeholders stand in for real content.
    </p>

    <div class="scholar-template-demo__layout<?= empty($sidebarElements) ? ' is-single' : '' ?>">
        <?php if (! empty($sidebarElements)): ?>
            <aside class="scholar-template-demo__sidebar" aria-label="Sidebar elements">
                <h2 class="scholar-template-demo__column-title">Sidebar</h2>
                <?php foreach ($sidebarElements as $element): ?>
                    <?= $this->render('_template_element_card', [
                        'element' => $element,
                        'inSidebar' => true,
                    ]) ?>
                <?php endforeach; ?>
            </aside>
        <?php endif; ?>

        <main class="scholar-template-demo__main" aria-label="Main profile elements">
            <h2 class="scholar-template-demo__column-title">Profile body</h2>
            <?php if (empty($mainElements)): ?>
                <div class="scholar-template-demo__empty">
                    This template has no main-profile elements yet.
                </div>
            <?php else: ?>
                <?php foreach ($mainElements as $element): ?>
                    <?= $this->render('_template_element_card', [
                        'element' => $element,
                        'inSidebar' => false,
                    ]) ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>
</div>
