<?php

/**
 * Admin › Spaces landing: Filters sidebar + compact space cards.
 *
 * @var yii\web\View $this
 * @var app\models\Spaces[] $spaces
 * @var array{q: string, annotation_db: string} $filters
 * @var array<string, string> $annotationDbOptions
 * @var int $activeFilterCount
 */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

$this->title = 'BIP! Services - Admin - Spaces';

$this->registerCssFile('@web/css/fixed-sidebar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/library-sidebar-toggle.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerJsFile('@web/js/library-sidebar-toggle.js', [
    'position' => View::POS_HEAD,
    'data-panels' => 'filters',
    'data-storage-key' => 'bipAdminSpacesSidebarState',
]);
$this->registerJs("$('#admin-filters-form').on('change', 'select', function () { this.form.submit(); });", View::POS_READY);

$spaceCount = count($spaces);
?>
<div id="admin-spaces">
    <?php foreach (['success', 'danger'] as $flashType): ?>
        <?php if (Yii::$app->session->hasFlash($flashType)): ?>
            <div class="alert alert-<?= $flashType ?>"><?= Html::encode(Yii::$app->session->getFlash($flashType)) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <div class="row admin-layout-row">
        <div class="col-md-3 admin-sidebar-col sidebar">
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
                    <form id="admin-filters-form" class="admin-filters-form" method="get" action="<?= Url::to(['spaces']) ?>">
                        <div class="form-group">
                            <label for="admin-filter-q">Search</label>
                            <input type="search"
                                   id="admin-filter-q"
                                   name="q"
                                   class="form-control"
                                   value="<?= Html::encode($filters['q']) ?>"
                                   placeholder="Name or URL suffix">
                        </div>
                        <div class="form-group">
                            <label for="admin-filter-annotation-db">Annotation database</label>
                            <?= Html::dropDownList('annotation_db', $filters['annotation_db'], $annotationDbOptions, [
                                'id' => 'admin-filter-annotation-db',
                                'class' => 'form-control',
                                'prompt' => 'Any database',
                            ]) ?>
                        </div>
                        <div class="admin-filters-actions">
                            <?php if ($activeFilterCount > 0): ?>
                                <a href="<?= Url::to(['spaces']) ?>" class="grey-link">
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
                    <h2 class="admin-page-title">Spaces</h2>
                    <p class="admin-page-subtitle">
                        <?= $spaceCount === 1 ? '1 space' : $spaceCount . ' spaces' ?>
                        <?php if ($activeFilterCount > 0): ?>
                            matching the filters
                        <?php endif; ?>
                    </p>
                </div>
                <div class="admin-page-actions">
                    <?= Html::a('<i class="fa-solid fa-plus" aria-hidden="true"></i> New space', ['spaces', 'new' => 1], ['class' => 'btn btn-success btn-sm']) ?>
                </div>
            </div>

            <?php if (empty($spaces)): ?>
                <div class="admin-empty">
                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                    <?php if ($activeFilterCount > 0): ?>
                        No spaces match these filters.
                    <?php else: ?>
                        No spaces yet.
                        <?= Html::a('Create the first space', ['spaces', 'new' => 1], ['class' => 'main-green']) ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <ul class="admin-card-list">
                    <?php foreach ($spaces as $space): ?>
                        <?php
                        $label = $space->display_name !== '' && $space->display_name !== null
                            ? $space->display_name
                            : $space->url_suffix;
                        $editUrl = ['spaces', 'id' => $space->id];
                        // Route form keeps the app baseUrl (e.g. /sbip/web); a bare "/search/..." path does not.
                        $spacePublicUrl = Url::to(['/search/' . $space->url_suffix], true);
                        $annotationCount = count($space->allAnnotations);
                        ?>
                        <li class="admin-card">
                            <?php if (! empty($space->theme_color)): ?>
                                <span class="admin-space-swatch" style="background: <?= Html::encode($space->theme_color) ?>" title="Theme colour" aria-hidden="true"></span>
                            <?php endif; ?>
                            <div class="admin-card-main">
                                <h3 class="admin-card-title">
                                    <?= Html::a(Html::encode($label), $editUrl) ?>
                                </h3>
                                <div class="admin-card-meta">
                                    <span>
                                        <i class="fa-solid fa-link" aria-hidden="true"></i>
                                        <a href="<?= Html::encode($spacePublicUrl) ?>" target="_blank" rel="noopener" class="admin-space-path-link">
                                            /<?= Html::encode($space->url_suffix) ?>
                                        </a>
                                    </span>
                                    <span><i class="fa-solid fa-tags" aria-hidden="true"></i><?= $annotationCount === 1 ? '1 annotation' : $annotationCount . ' annotations' ?></span>
                                    <?php if (! empty($space->ordering)): ?>
                                        <span><i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i><?= Html::encode(ucfirst(str_replace('_', ' ', (string) $space->ordering))) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="admin-card-actions">
                                <?= Html::a(
                                    '<i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit',
                                    $editUrl,
                                    ['class' => 'btn btn-default btn-sm']
                                ) ?>
                                <span class="dropdown">
                                    <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="More actions" aria-label="More actions">
                                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right">
                                        <li>
                                            <a href="<?= Html::encode($spacePublicUrl) ?>" target="_blank" rel="noopener">
                                                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Open space
                                            </a>
                                        </li>
                                        <li>
                                            <a href="#"
                                               class="admin-copy-space-url"
                                               data-space-url="<?= Html::encode($spacePublicUrl) ?>"
                                               onclick="event.preventDefault(); if (window.BipClipboard) { BipClipboard.copy(this.getAttribute('data-space-url'), this); } return false;">
                                                <i class="fa-solid fa-copy" aria-hidden="true"></i> Copy space URL
                                            </a>
                                        </li>
                                        <li role="separator" class="divider"></li>
                                        <li>
                                            <?= Html::a('<i class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete', ['delete-spaces', 'space_id' => $space->id], [
                                                'class' => 'text-danger',
                                                'data' => [
                                                    'confirm' => 'Delete the space "' . $label . '"? This cannot be undone.',
                                                    'method' => 'post',
                                                ],
                                            ]) ?>
                                        </li>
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
