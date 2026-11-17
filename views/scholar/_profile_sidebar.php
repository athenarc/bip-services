<?php

/**
 * Scholar profile sidebar: brand header, template selector and section index.
 * Reuses the Library sidebar components (brand partial, collapsible .library-panel,
 * js/library-sidebar-toggle.js). Styles: css/scholar-profile-sidebar.css.
 *
 * @var yii\web\View $this
 * @var app\models\Templates $template Current template
 * @var array $templateDropdownData Template categories (each with ->name and ->templates)
 * @var app\models\Researcher $researcher
 */

use yii\helpers\Html;
use yii\helpers\Url;

$isPrototype = $template->isHidden();
?>
<?= $this->render('/site/_sidebar_brand', ['service' => 'Scholar']) ?>

<div id="scholar-template-panel" class="library-panel scholar-sidebar-panel">
    <div class="library-panel-header">
        <button type="button"
                class="library-panel-toggle"
                data-library-panel="template"
                data-library-label="template"
                aria-controls="scholar-template-panel-body"
                aria-expanded="true">
            <i class="fa-solid fa-id-card library-panel-icon" aria-hidden="true"></i>
            <span class="library-panel-title">Template</span>
            <span class="library-panel-context" title="<?= Html::encode($template->name) ?>"><?= Html::encode($template->name) ?></span>
            <i class="fa-solid fa-chevron-down library-panel-chevron" aria-hidden="true"></i>
        </button>
    </div>
    <div class="library-panel-body" id="scholar-template-panel-body">
        <?php if ($isPrototype): ?>
            <div class="scholar-template-current" title="This is a prototype scholar template">
                <span class="scholar-template-name"><?= Html::encode($template->name) ?></span>
                <small class="text-warning">(prototype)</small>
            </div>
        <?php else: ?>
            <div class="dropdown scholar-template-dropdown">
                <button type="button"
                        id="scholar-template-btn"
                        class="btn btn-default dropdown-toggle scholar-template-btn"
                        data-toggle="dropdown"
                        aria-haspopup="true"
                        aria-expanded="false"
                        title="Choose a scholar profile template">
                    <span class="scholar-template-name"><?= Html::encode($template->name) ?></span>
                    <span class="caret" aria-hidden="true"></span>
                </button>
                <ul class="dropdown-menu bip-toolbar-more-menu scholar-template-menu" aria-labelledby="scholar-template-btn">
                    <?php $firstCategory = true; ?>
                    <?php foreach ($templateDropdownData as $category): ?>
                        <?php if (empty($category->templates)) {
                            continue;
                        } ?>
                        <?php if (! $firstCategory): ?>
                            <li role="separator" class="divider"></li>
                        <?php endif; ?>
                        <?php $firstCategory = false; ?>
                        <li class="dropdown-header"><?= Html::encode($category->name) ?></li>
                        <?php foreach ($category->templates as $categoryTemplate): ?>
                            <?php $isCurrent = (int) $categoryTemplate->id === (int) $template->id; ?>
                            <li class="<?= $isCurrent ? 'active' : '' ?>">
                                <a href="<?= Url::to(['scholar/profile/' . $researcher->orcid]) . '/' . Html::encode($categoryTemplate->url_name) ?>">
                                    <i class="fa-solid <?= $isCurrent ? 'fa-check' : 'fa-file-lines' ?>" aria-hidden="true"></i>
                                    <?= Html::encode($categoryTemplate->name) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="scholar-sections-panel" class="library-panel scholar-sidebar-panel">
    <div class="library-panel-header">
        <button type="button"
                class="library-panel-toggle"
                data-library-panel="sections"
                data-library-label="sections"
                aria-controls="scholar-sections-panel-body"
                aria-expanded="true">
            <i class="fa-solid fa-list-ul library-panel-icon" aria-hidden="true"></i>
            <span class="library-panel-title">Sections</span>
            <i class="fa-solid fa-chevron-down library-panel-chevron" aria-hidden="true"></i>
        </button>
    </div>
    <div class="library-panel-body" id="scholar-sections-panel-body">
        <ul id="profile-toc"></ul>
    </div>
</div>
