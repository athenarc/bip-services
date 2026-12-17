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
use yii\helpers\Html;

$this->title = 'BIP! Scholar — ' . $template->name;

$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/scholar-template-demo.css', ['depends' => [\app\assets\AppAsset::class]]);

$category = $template->profileTemplateCategory;
$languageLabel = ! empty($template->language)
    ? (Yii::$app->params['languages'][$template->language] ?? $template->language)
    : null;
$hasDescription = trim(strip_tags((string) $template->description)) !== '';
?>

<div id="scholar-template-demo" class="container">
    <header class="scholar-template-demo__header">
        <div class="admin-page-header">
            <div>
                <ol class="admin-breadcrumb">
                    <li><?= Html::a('BIP! Scholar', ['scholar/index']) ?></li>
                    <?php if ($category !== null): ?>
                        <li><?= Html::encode($category->name) ?></li>
                    <?php endif; ?>
                </ol>
                <h1 class="admin-page-title">
                    <?= Html::encode($template->name) ?>
                    <?= $this->render('/site/admin/profiles/_template_status_chip', ['model' => $template]) ?>
                </h1>
            </div>
            <div class="admin-page-actions">
                <?= Html::a(
                    '<i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> See live example',
                    $liveExampleUrl,
                    ['class' => 'btn btn-default btn-sm', 'target' => '_blank', 'rel' => 'noopener']
                ) ?>
            </div>
        </div>
        <dl class="scholar-template-demo__meta">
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
