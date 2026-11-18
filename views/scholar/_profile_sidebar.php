<?php

/**
 * Scholar profile sidebar: brand header, template selector with the template's details
 * (category, language, expandable description), section index and the Facets elements
 * placed in the sidebar.
 * Reuses the Library sidebar components (brand partial, collapsible .library-panel,
 * js/library-sidebar-toggle.js). Styles: css/scholar-profile-sidebar.css.
 *
 * @var yii\web\View $this
 * @var app\models\Templates $template Current template
 * @var array $templateDropdownData Template categories (each with ->name and ->templates)
 * @var app\models\Researcher $researcher
 * @var string[] $sidebarFacetPanels HTML of the Facets elements placed in the sidebar
 */

use yii\helpers\Html;
use yii\helpers\Url;

$isPrototype = $template->isHidden();

// Template details, shown under the selector.
$templateCategory = $template->profileTemplateCategory->name ?? null;
$templateLanguage = ! empty($template->language)
    ? (Yii::$app->params['languages'][$template->language] ?? $template->language)
    : null;
$templateDescription = trim(strip_tags((string) $template->description)) !== ''
    ? Yii::$app->formatter->asHtml($template->description)
    : null;

$this->registerJsFile('@web/js/scholar-template-info.js', ['depends' => [\yii\web\JqueryAsset::class]]);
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

        <?php if ($templateCategory || $templateLanguage || $templateDescription): ?>
            <div class="scholar-template-info">
                <?php if ($templateCategory || $templateLanguage): ?>
                    <div class="scholar-template-meta">
                        <?php if ($templateCategory): ?>
                            <span class="scholar-template-chip" title="Template category">
                                <i class="fa-solid fa-folder" aria-hidden="true"></i>
                                <span class="sr-only">Category:</span>
                                <?= Html::encode($templateCategory) ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($templateLanguage): ?>
                            <span class="scholar-template-chip" title="Template language">
                                <i class="fa-solid fa-language" aria-hidden="true"></i>
                                <span class="sr-only">Language:</span>
                                <?= Html::encode($templateLanguage) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($templateDescription): ?>
                    <div class="scholar-template-desc is-clamped" id="scholar-template-desc">
                        <?= $templateDescription ?>
                    </div>
                    <button type="button"
                            class="scholar-template-desc-toggle"
                            aria-controls="scholar-template-desc"
                            aria-expanded="false"
                            hidden>Show more</button>
                <?php endif; ?>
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

<?php // Facets elements placed in the sidebar (built by profile.php, in template order). ?>
<?php foreach ($sidebarFacetPanels ?? [] as $panelHtml): ?>
    <?= $panelHtml ?>
<?php endforeach; ?>
