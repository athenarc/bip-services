<?php

/**
 * Admin › Profile Templates landing page: categories + filters sidebar, template cards.
 * Selecting a category shows its settings (admins) and lets admins reorder its templates.
 *
 * @var yii\web\View $this
 * @var app\models\ProfileTemplateCategories[] $categories
 * @var array<int, int> $categoryCounts category id => number of templates
 * @var app\models\ProfileTemplateCategories|null $currentCategory
 * @var app\models\Templates[] $templates
 * @var array<int, int> $elementCounts template id => number of elements
 * @var array $filters category, status, owner, language, q
 * @var array<int, string> $owners user id => username (admins)
 * @var array<string, string> $languages
 * @var bool $isEditorOnly
 * @var bool $canManageCategories
 * @var bool $canReorderTemplates
 * @var int $pendingCount
 * @var string $previewOrcid
 */

use app\models\AdminAccess;
use app\models\Templates;
use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;

$this->title = 'BIP! Services - Admin - Profile Templates';

$this->registerCssFile('@web/css/fixed-sidebar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/library-sidebar-toggle.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerJsFile('@web/js/library-sidebar-toggle.js', [
    'position' => View::POS_HEAD,
    'data-panels' => 'categories,filters',
    'data-storage-key' => 'bipAdminTemplatesSidebarState',
]);
$this->registerJsFile('@web/js/third-party/sortablejs/Sortable.min.js', ['position' => View::POS_END]);
$this->registerJsFile('@web/js/admin-sortable.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);

if ($currentCategory !== null && $canManageCategories) {
    $this->registerJsFile('@web/js/third-party/tinymce_8.5.1/tinymce.min.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);
    $this->registerJsFile('@web/js/tinymceAdminPanel.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);
}

// Filters apply as soon as a select changes; the search box submits on Enter.
$this->registerJs("$('#admin-filters-form').on('change', 'select', function () { this.form.submit(); });", View::POS_READY);

$activeFilterCount = count(array_filter([$filters['status'], $filters['owner'], $filters['language'], $filters['q'] !== '' ? $filters['q'] : null]));
$totalTemplates = array_sum($categoryCounts);
$pageTitle = $currentCategory !== null
    ? $currentCategory->name
    : ($isEditorOnly ? 'My templates' : 'All templates');
$newTemplateUrl = ['create-template'];

if ($currentCategory !== null) {
    $newTemplateUrl['profile_template_category_id'] = $currentCategory->id;
}

/** Keeps the other filters when switching category. */
$categoryUrl = static function (?int $categoryId) use ($filters): array {
    return array_filter([
        'profiles',
        'category' => $categoryId,
        'status' => $filters['status'],
        'owner' => $filters['owner'],
        'language' => $filters['language'],
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
    ], static fn ($v) => $v !== null);
};
?>
<div id="admin-templates">
    <?php foreach (['success', 'danger'] as $flashType): ?>
        <?php if (Yii::$app->session->hasFlash($flashType)): ?>
            <div class="alert alert-<?= $flashType ?>"><?= Html::encode(Yii::$app->session->getFlash($flashType)) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="row admin-layout-row">
        <div class="col-md-3 admin-sidebar-col sidebar">

            <div id="admin-categories-panel" class="library-panel admin-sidebar-panel">
                <div class="library-panel-header">
                    <button type="button"
                            class="library-panel-toggle"
                            data-library-panel="categories"
                            data-library-label="categories"
                            aria-controls="admin-categories-panel-body"
                            aria-expanded="true">
                        <i class="fa-solid fa-folder-tree library-panel-icon" aria-hidden="true"></i>
                        <span class="library-panel-title">Categories</span>
                        <span class="library-panel-context" title="<?= Html::encode($pageTitle) ?>"><?= Html::encode($pageTitle) ?></span>
                        <i class="fa-solid fa-chevron-down library-panel-chevron" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="library-panel-body" id="admin-categories-panel-body">
                    <a href="<?= Url::to($categoryUrl(null)) ?>" class="admin-category-link <?= $currentCategory === null ? 'is-active' : '' ?>">
                        <span class="admin-category-name"><?= $isEditorOnly ? 'My templates' : 'All templates' ?></span>
                        <span class="admin-count"><?= (int) $totalTemplates ?></span>
                    </a>
                    <ul class="admin-category-list"
                        <?php if ($canManageCategories): ?>
                            data-admin-sortable
                            data-sort-url="<?= Url::to(['reorder-categories']) ?>"
                        <?php endif; ?>>
                        <?php foreach ($categories as $category): ?>
                            <?php
                            $count = $categoryCounts[(int) $category->id] ?? 0;

                            // Editors only see the categories they have templates in.
                            if ($isEditorOnly && $count === 0) {
                                continue;
                            }
                            $isActive = $currentCategory !== null && (int) $currentCategory->id === (int) $category->id;
                            ?>
                            <li class="admin-category-item" data-id="<?= (int) $category->id ?>">
                                <?php if ($canManageCategories): ?>
                                    <span class="admin-drag-handle" title="Drag to reorder (also changes the order on profiles)">
                                        <i class="fa fa-bars" aria-hidden="true"></i>
                                    </span>
                                <?php endif; ?>
                                <a href="<?= Url::to($categoryUrl((int) $category->id)) ?>" class="admin-category-link <?= $isActive ? 'is-active' : '' ?>">
                                    <span class="admin-category-name"><?= Html::encode($category->name) ?></span>
                                    <?php if (! $category->visible): ?>
                                        <i class="fa-solid fa-eye-slash" title="Hidden from researchers" aria-label="Hidden from researchers"></i>
                                    <?php endif; ?>
                                    <span class="admin-count"><?= (int) $count ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($canManageCategories): ?>
                        <a href="<?= Url::to(['create-template-category']) ?>" class="admin-sidebar-link main-green">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i> New category
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div id="admin-filters-panel" class="library-panel admin-sidebar-panel">
                <div class="library-panel-header">
                    <button type="button"
                            class="library-panel-toggle"
                            data-library-panel="filters"
                            data-library-label="filters"
                            aria-controls="admin-filters-panel-body"
                            aria-expanded="true">
                        <i class="fa-solid fa-filter library-panel-icon" aria-hidden="true"></i>
                        <span class="library-panel-title">Filters</span>
                        <?php if ($activeFilterCount > 0): ?>
                            <span class="library-panel-badge" title="<?= (int) $activeFilterCount ?> active filter(s)"><?= (int) $activeFilterCount ?></span>
                        <?php endif; ?>
                        <i class="fa-solid fa-chevron-down library-panel-chevron" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="library-panel-body" id="admin-filters-panel-body">
                    <form id="admin-filters-form" class="admin-filters-form" method="get" action="<?= Url::to(['profiles']) ?>">
                        <?php if ($currentCategory !== null): ?>
                            <input type="hidden" name="category" value="<?= (int) $currentCategory->id ?>">
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="admin-filter-q">Search</label>
                            <input type="search" id="admin-filter-q" name="q" class="form-control" value="<?= Html::encode($filters['q']) ?>" placeholder="Name or URL name">
                        </div>
                        <div class="form-group">
                            <label for="admin-filter-status">
                                Status
                                <?php if ($pendingCount > 0): ?>
                                    <a href="<?= Url::to(array_merge($categoryUrl($currentCategory !== null ? (int) $currentCategory->id : null), ['status' => Templates::STATUS_PENDING])) ?>"
                                       class="admin-chip is-pending admin-chip-inline">
                                        <?= (int) $pendingCount ?> pending
                                    </a>
                                <?php endif; ?>
                            </label>
                            <?= Html::dropDownList('status', $filters['status'], Templates::listingStatusLabels(), [
                                'id' => 'admin-filter-status',
                                'class' => 'form-control',
                                'prompt' => 'Any status',
                            ]) ?>
                        </div>
                        <?php if (! $isEditorOnly && ! empty($owners)): ?>
                            <div class="form-group">
                                <label for="admin-filter-owner">Created by</label>
                                <?= Html::dropDownList('owner', $filters['owner'], $owners, [
                                    'id' => 'admin-filter-owner',
                                    'class' => 'form-control',
                                    'prompt' => 'Anyone',
                                ]) ?>
                            </div>
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="admin-filter-language">Language</label>
                            <?= Html::dropDownList('language', $filters['language'], $languages, [
                                'id' => 'admin-filter-language',
                                'class' => 'form-control',
                                'prompt' => 'Any language',
                            ]) ?>
                        </div>
                        <div class="admin-filters-actions">
                            <?php if ($activeFilterCount > 0): ?>
                                <a href="<?= Url::to(['profiles', 'category' => $currentCategory->id ?? null]) ?>" class="grey-link">
                                    Clear filters <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </a>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-default btn-sm">Apply</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-9 admin-main-col">
            <div class="admin-page-header">
                <div>
                    <h2 class="admin-page-title"><?= Html::encode($pageTitle) ?></h2>
                    <p class="admin-page-subtitle">
                        <?= count($templates) === 1 ? '1 template' : count($templates) . ' templates' ?>
                        <?php if ($activeFilterCount > 0): ?>
                            matching the filters
                        <?php endif; ?>
                        <?php if ($currentCategory !== null && ! $currentCategory->visible): ?>
                            · <span class="admin-chip is-hidden"><i class="fa-solid fa-eye-slash" aria-hidden="true"></i> Hidden from researchers</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="admin-page-actions">
                    <?= Html::a('<i class="fa-solid fa-plus" aria-hidden="true"></i> New template', $newTemplateUrl, ['class' => 'btn btn-success btn-sm']) ?>
                </div>
            </div>

            <?php if ($currentCategory !== null && $canManageCategories): ?>
                <details class="admin-section-card">
                    <summary><i class="fa-solid fa-sliders" aria-hidden="true"></i> Category settings</summary>
                    <?php $categoryForm = ActiveForm::begin([
                        'action' => ['update-template-category', 'id' => $currentCategory->id],
                        'id' => 'category-settings-form',
                    ]); ?>
                        <?= $categoryForm->field($currentCategory, 'name')->textInput(['maxlength' => true]) ?>
                        <?= $categoryForm->field($currentCategory, 'description')->textarea(['rows' => 4, 'class' => 'rich_text_area_admin']) ?>
                        <?= $categoryForm->field($currentCategory, 'visible')->checkbox()->hint('Hidden categories, and their templates, are not offered to researchers.') ?>
                        <div class="admin-save-bar">
                            <?= Html::a('<i class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete category', ['delete-template-category', 'id' => $currentCategory->id], [
                                'class' => 'btn btn-link text-danger admin-save-bar-note',
                                'title' => 'Only categories without templates can be deleted',
                                'data' => [
                                    'confirm' => 'Delete the category "' . $currentCategory->name . '"?',
                                    'method' => 'post',
                                ],
                            ]) ?>
                            <?= Html::submitButton('<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save category', ['class' => 'btn btn-success btn-sm']) ?>
                        </div>
                    <?php ActiveForm::end(); ?>
                </details>
            <?php endif; ?>

            <?php if (empty($templates)): ?>
                <div class="admin-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <?php if ($activeFilterCount > 0): ?>
                        No templates match these filters.
                    <?php elseif ($isEditorOnly): ?>
                        You have not created any templates yet.
                    <?php else: ?>
                        No templates here yet.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php if ($canReorderTemplates && count($templates) > 1): ?>
                    <p class="admin-list-hint">
                        <i class="fa fa-bars" aria-hidden="true"></i>
                        Drag templates to change the order researchers see in the template menu. Changes are saved right away.
                    </p>
                <?php endif; ?>
                <ul class="admin-card-list"
                    <?php if ($canReorderTemplates): ?>
                        data-admin-sortable
                        data-sort-url="<?= Url::to(['reorder-templates', 'category_id' => $currentCategory->id]) ?>"
                    <?php endif; ?>>
                    <?php foreach ($templates as $template): ?>
                        <?php
                        $canEdit = AdminAccess::canEditTemplate($template);
                        $description = trim(html_entity_decode(strip_tags((string) $template->description), ENT_QUOTES | ENT_HTML5));
                        $numElements = $elementCounts[(int) $template->id] ?? 0;
                        ?>
                        <li class="admin-card" data-id="<?= (int) $template->id ?>">
                            <?php if ($canReorderTemplates): ?>
                                <span class="admin-drag-handle" title="Drag to reorder">
                                    <i class="fa fa-bars" aria-hidden="true"></i>
                                </span>
                            <?php endif; ?>
                            <div class="admin-card-main">
                                <h3 class="admin-card-title">
                                    <?= Html::a(Html::encode($template->name), ['update-template', 'id' => $template->id]) ?>
                                    <?= $this->render('profiles/_template_status_chip', ['model' => $template]) ?>
                                </h3>
                                <div class="admin-card-meta">
                                    <?php if ($currentCategory === null && $template->profileTemplateCategory !== null): ?>
                                        <span><i class="fa-solid fa-folder" aria-hidden="true"></i><?= Html::encode($template->profileTemplateCategory->name) ?></span>
                                    <?php endif; ?>
                                    <span><i class="fa-solid fa-cubes" aria-hidden="true"></i><?= $numElements === 1 ? '1 element' : $numElements . ' elements' ?></span>
                                    <span><i class="fa-solid fa-language" aria-hidden="true"></i><?= Html::encode($languages[$template->language] ?? $template->language) ?></span>
                                    <?php if (! $isEditorOnly): ?>
                                        <span><i class="fa-solid fa-user" aria-hidden="true"></i><?= Html::encode($template->getOwnerUsername()) ?></span>
                                    <?php endif; ?>
                                    <span><i class="fa-solid fa-link" aria-hidden="true"></i><?= Html::encode($template->url_name) ?></span>
                                </div>
                                <?php if ($description !== ''): ?>
                                    <p class="admin-card-desc"><?= Html::encode(StringHelper::truncate($description, 180)) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="admin-card-actions">
                                <?= Html::a(
                                    $canEdit ? '<i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit' : '<i class="fa-solid fa-eye" aria-hidden="true"></i> Open',
                                    ['update-template', 'id' => $template->id],
                                    ['class' => 'btn btn-default btn-sm']
                                ) ?>
                                <span class="dropdown">
                                    <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="More actions" aria-label="More actions">
                                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">
                                        <li>
                                            <a href="<?= Url::to(['scholar/profile/' . $previewOrcid . '/' . $template->url_name]) ?>" target="_blank" rel="noopener">
                                                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Preview on Scholar
                                            </a>
                                        </li>
                                        <li>
                                            <a href="<?= Url::to(['scholar/template/' . $template->url_name]) ?>" target="_blank" rel="noopener">
                                                <i class="fa-solid fa-table-columns" aria-hidden="true"></i> View definition
                                            </a>
                                        </li>
                                        <?php if ($canEdit): ?>
                                            <li role="separator" class="divider"></li>
                                            <li>
                                                <?= Html::a('<i class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete', ['delete-template', 'id' => $template->id], [
                                                    'class' => 'text-danger',
                                                    'data' => [
                                                        'confirm' => 'Delete the template "' . $template->name . '" and all its elements?',
                                                        'method' => 'post',
                                                    ],
                                                ]) ?>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
