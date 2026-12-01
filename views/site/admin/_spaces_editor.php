<?php

/**
 * Admin › Spaces editor (create / update).
 *
 * @var yii\web\View $this
 * @var app\models\Spaces $model
 * @var app\models\SpacesAnnotations[] $modelsSpacesAnnotations
 * @var app\models\SpacesSynonymsExpansion[] $modelsSpacesSynonymsExpansion
 */

use app\components\CustomBootstrapCheckboxList;
use app\components\CustomBootstrapRadioList;
use app\components\PubmedTypesModal;
use app\models\GraphSchema;
use app\models\SpacesAnnotations;
use kartik\select2\Select2Asset;
use kidzen\dynamicform\DynamicFormWidget;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\jui\AutoComplete;
use yii\web\JsExpression;
use yii\web\View;
use yii\widgets\ActiveForm;

$this->title = 'BIP! Services - Admin - Spaces';

$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/fixed-sidebar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/on-off-my-switch.css');
Select2Asset::register($this);
$this->registerJsFile('@web/js/fixed-sidebar.js', ['depends' => [\yii\web\JqueryAsset::class]]);
$this->registerJsFile('@web/js/scrollToAnchor.js', ['depends' => [\yii\web\JqueryAsset::class]]);
$this->registerJsFile('@web/js/spacesAdmin.js', [
    'position' => View::POS_END,
    'depends' => [\yii\web\JqueryAsset::class, Select2Asset::class],
]);

$spaceEditorSections = [
    'space-general' => 'General',
    'space-search-defaults' => 'Search defaults',
    'space-filtering' => 'Filtering presets',
    'space-annotations' => 'Annotations',
    'space-synonyms' => 'Synonym expansion',
    'space-evaluation' => 'Evaluation',
];

$graphEntityOptions = [];
$graphEntityPropertiesByLabel = [];

if (! empty($model->annotation_db) && ! empty($model->graph_db_system)) {
    try {
        $labels = GraphSchema::listEntities($model->annotation_db, $model->graph_db_system);
        $graphEntityOptions = $labels === [] ? [] : array_combine($labels, $labels);

        $entitiesNeedingProperties = [];

        foreach ($modelsSpacesAnnotations as $annotationModel) {
            $entity = (string) $annotationModel->graph_entity;

            if ($entity !== '') {
                $entitiesNeedingProperties[$entity] = true;
            }
        }

        foreach ($modelsSpacesSynonymsExpansion as $synonymModel) {
            $entity = (string) $synonymModel->graph_entity;

            if ($entity !== '') {
                $entitiesNeedingProperties[$entity] = true;
            }
        }

        foreach (array_keys($entitiesNeedingProperties) as $entity) {
            try {
                $props = GraphSchema::listEntityProperties($model->annotation_db, $model->graph_db_system, $entity);
                $graphEntityPropertiesByLabel[$entity] = $props === [] ? [] : array_combine($props, $props);
            } catch (\Throwable $e) {
                $graphEntityPropertiesByLabel[$entity] = [];
            }
        }
    } catch (\Throwable $e) {
        $graphEntityOptions = [];
    }
}

$ensureSelectOption = static function (array $options, $value): array {
    $value = (string) $value;

    if ($value !== '' && ! isset($options[$value])) {
        $options[$value] = $value;
    }

    return $options;
};

$this->registerJs(
    'window.BIP_SPACES_GRAPH_SCHEMA = ' . json_encode([
        'entitiesUrl' => Url::to(['graph-entities']),
        'propertiesUrl' => Url::to(['graph-entity-properties']),
        'neighborsUrl' => Url::to(['graph-entity-neighbors']),
        'entities' => array_values(array_keys($graphEntityOptions)),
        'propertiesByEntity' => array_map('array_values', $graphEntityPropertiesByLabel),
    ], JSON_UNESCAPED_SLASHES) . ';',
    View::POS_HEAD
);

$isNew = $model->isNewRecord;
$pageTitle = $isNew ? 'New space' : ($model->display_name ?: $model->url_suffix);
$scorePercentages = [
    'all' => 'All',
    'top001' => 'Top 0.01%',
    'top01' => 'Top 0.1%',
    'top1' => 'Top 1%',
    'top10' => 'Top 10%',
];

if (empty($modelsSpacesSynonymsExpansion)) {
    $modelsSpacesSynonymsExpansion = [new \app\models\SpacesSynonymsExpansion()];
}
?>
<div id="admin-spaces-editor">
    <?php foreach (['success', 'danger'] as $flashType): ?>
        <?php if (Yii::$app->session->hasFlash($flashType)): ?>
            <div class="alert alert-<?= $flashType ?>"><?= Html::encode(Yii::$app->session->getFlash($flashType)) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>

            <div class="admin-page-header">
                <div>
                    <h1 class="admin-page-title"><?= Html::encode($pageTitle) ?></h1>
                    <p class="admin-page-subtitle">
                        <?= $isNew
                            ? 'Create a space with its own branding, search defaults, filters, and annotations.'
                            : 'Configure branding, search defaults, filters, annotations, and evaluation for this space.' ?>
                    </p>
                </div>
                <div class="admin-page-actions">
                    <?= Html::a('<i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to spaces', ['spaces'], ['class' => 'btn btn-default btn-sm']) ?>
                    <?php if (! $isNew): ?>
                        <?= Html::a(
                            '<i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Open space',
                            Url::to(['/search/' . $model->url_suffix], true),
                            ['class' => 'btn btn-default btn-sm', 'target' => '_blank', 'rel' => 'noopener']
                        ) ?>
                        <?= Html::a('<i class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete', ['delete-spaces', 'space_id' => $model->id], [
                            'class' => 'btn btn-default btn-sm text-danger',
                            'data' => [
                                'confirm' => 'Delete the space "' . ($model->display_name ?: $model->url_suffix) . '"? This cannot be undone.',
                                'method' => 'post',
                            ],
                        ]) ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row admin-spaces-editor-layout">
                <div class="col-md-3 sidebar">
                    <div id="toc-panel">
                        <div class="toc-header">
                            <span class="toc-header-title"><i class="fa-solid fa-list-ul" aria-hidden="true"></i> On this page</span>
                            <span class="toc-header-toggle"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></span>
                        </div>
                        <div class="sidebar-body">
                            <ul>
                                <?php foreach ($spaceEditorSections as $sectionId => $sectionLabel): ?>
                                    <li class="toc-item">
                                        <a href="#<?= Html::encode($sectionId) ?>" class="toc-link"><?= Html::encode($sectionLabel) ?></a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-md-9 main-content">
            <?php $form = ActiveForm::begin([
                'id' => 'space-form',
                'method' => 'post',
                'action' => ['admin/save-spaces'],
                'options' => ['enctype' => 'multipart/form-data', 'class' => 'admin-spaces-form'],
            ]); ?>

            <?= $form->field($model, 'id')->hiddenInput()->label(false) ?>

            <div class="admin-section-card">
                <h3 class="admin-section-title" id="space-general">General</h3>
                <p class="admin-section-desc">Identity and branding shown in the Finder for this space.</p>
                <div class="row">
                    <div class="col-sm-6">
                        <?= $form->field($model, 'url_suffix')
                            ->textInput(['maxlength' => true, 'class' => 'form-control'])
                            ->hint('Path segment after /search/, e.g. <code>/search/<strong>my-space</strong></code>') ?>
                    </div>
                    <div class="col-sm-6">
                        <?= $form->field($model, 'display_name')
                            ->textInput(['maxlength' => true, 'class' => 'form-control'])
                            ->hint('Human-readable name in the UI') ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-sm-6">
                        <?= $form->field($model, 'theme_color')
                            ->textInput(['maxlength' => true, 'class' => 'form-control', 'type' => 'color', 'style' => 'width: 70px; max-width: 100%;'])
                            ->hint('Accent colour for this space') ?>
                    </div>
                    <div class="col-sm-6">
                        <?= $form->field($model, 'logo_default', [
                            'template' => "{label}\n{input}\n{hint}\n{error}",
                        ])->dropDownList([
                            '1' => 'Use the default logo',
                            '0' => 'Upload a custom logo',
                        ], ['enableClientValidation' => false])
                            ->label('Logo source') ?>
                        <?= $form->field($model, 'logo_upload')
                            ->fileInput(['disabled' => isset($model->logo) ? false : true])
                            ->hint('PNG or JPG, max 1&nbsp;MB') ?>
                        <div id="spaces-form_img" class="admin-spaces-logo-preview">
                            <?php if (isset($model->logo)): ?>
                                <?= Html::img($model->uploadLogoPath() . $model->logo, ['alt' => 'Space logo', 'style' => 'max-height: 120px; max-width: 100%;']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-section-card">
                <h3 class="admin-section-title" id="space-search-defaults">Search defaults</h3>
                <p class="admin-section-desc">Initial ordering and relevance mode when visitors open this space.</p>
                <div class="row">
                    <div class="col-sm-6">
                        <?= $form->field($model, 'ordering')->dropdownList([
                            'popularity' => 'Popularity',
                            'influence' => 'Influence',
                            'citation_count' => 'Citation Count',
                            'impulse' => 'Impulse',
                            'year' => 'Year',
                        ])->hint('Default sort for results. Year forces impact-only relevance.') ?>
                    </div>
                    <div class="col-sm-6">
                        <?= $form->field($model, 'relevance')->dropdownList([
                            'combined' => 'Yes (combined keyword + impact)',
                            'impact' => 'No (impact only)',
                        ])->hint('Whether keyword relevance is mixed into ranking') ?>
                    </div>
                </div>
            </div>

            <div class="admin-section-card">
                <h3 class="admin-section-title" id="space-filtering">Filtering presets</h3>
                <p class="admin-section-desc">Default filters applied on entry. Visitors can still change them in Finder.</p>

                <h4 class="admin-subsection-title">Work type &amp; availability</h4>
                <?= CustomBootstrapCheckboxList::widget([
                    'name' => 'type', 'model' => $model, 'form' => $form,
                    'items' => array_map(function ($value) { return $value['name']; }, Yii::$app->params['work_types']),
                    'item_class' => 'checkbox checkbox-custom checkbox-inline',
                    'unselect' => '',
                ]) ?>
                <?= CustomBootstrapCheckboxList::widget([
                    'name' => 'is_oa', 'model' => $model, 'form' => $form,
                    'items' => array_map(function ($v) { return $v['name']; }, array_filter(Yii::$app->params['openness'], function ($k) { return $k !== ''; }, ARRAY_FILTER_USE_KEY)),
                    'item_class' => 'checkbox checkbox-custom checkbox-inline',
                    'unselect' => '',
                ]) ?>

                <h4 class="admin-subsection-title">NLM / PubMed types</h4>
                <p class="admin-section-desc">Optionally restrict to selected NLM publication types.</p>
                <?= $form->field($model, 'has_pubmed_types', [
                    'enableClientValidation' => false,
                    'template' => "<div class=\"checkbox checkbox-custom checkbox-inline\">{input}\n{label}</div>\n{error}\n{hint}",
                ])->checkbox([], false) ?>

                <div id="spaces-pubmed-types-container" style="<?= (empty($model->has_pubmed_types)) ? 'display:none;' : '' ?>">
                    <?= $form->field($model, 'pubmed_types')
                        ->hiddenInput([
                            'id' => 'spaces-pubmed-types-hidden',
                            'value' => implode(',', (array) $model->pubmed_types),
                        ])
                        ->label(false) ?>
                    <button type="button" class="btn btn-custom-color btn-sm" data-toggle="modal" data-target="#spacesPubmedTypesModal">
                        Edit NLM Types (<span id="spaces-pubmed-types-count"><?= count((array) $model->pubmed_types) ?></span>)
                    </button>
                    <div class="help-block"></div>
                </div>

                <h4 class="admin-subsection-title">Year range</h4>
                <div class="row">
                    <div class="col-sm-6">
                        <?= $form->field($model, 'start_year')->textInput(['type' => 'number', 'class' => 'form-control']) ?>
                    </div>
                    <div class="col-sm-6">
                        <?= $form->field($model, 'end_year')->textInput(['type' => 'number', 'class' => 'form-control']) ?>
                    </div>
                </div>

                <h4 class="admin-subsection-title">Impact percentiles</h4>
                <p class="admin-section-desc">Pre-select popularity, influence, citation count, and impulse bands.</p>
                <?= CustomBootstrapRadioList::widget([
                    'name' => 'popularity',
                    'model' => $model,
                    'form' => $form,
                    'items' => $scorePercentages,
                    'unselect' => null,
                ]) ?>
                <?= CustomBootstrapRadioList::widget([
                    'name' => 'influence',
                    'model' => $model,
                    'form' => $form,
                    'items' => $scorePercentages,
                    'unselect' => null,
                ]) ?>
                <?= CustomBootstrapRadioList::widget([
                    'name' => 'cc',
                    'model' => $model,
                    'form' => $form,
                    'items' => $scorePercentages,
                    'unselect' => null,
                ]) ?>
                <?= CustomBootstrapRadioList::widget([
                    'name' => 'impulse',
                    'model' => $model,
                    'form' => $form,
                    'items' => $scorePercentages,
                    'unselect' => null,
                ]) ?>

                <h4 class="admin-subsection-title">Topics</h4>
                <?= $form->field($model, 'topics')->widget(AutoComplete::class, [
                    'name' => 'topics',
                    'clientOptions' => [
                        'source' => new JsExpression('
                            function(request, response) {
                                var term = request.term.split(/,\s*/).pop();
                                var autoCompleteUrl = "' . Url::toRoute(['site/auto-complete-concepts/both/10']) . '";
                                $.getJSON(autoCompleteUrl, { term: term }, response);
                            }
                        '),
                    ],
                    'clientEvents' => [
                        'search' => new JsExpression('
                            function(event, ui) {
                                var term = this.value.split(/,\s*/).pop();
                                if (term.length < 1) {
                                    return false;
                                }
                            }
                        '),
                        'focus' => new JsExpression('function(event, ui) { return false; }'),
                        'select' => new JsExpression('
                            function(event, ui) {
                                if (ui.item.value == "No suggestions found") return false;
                                var terms = this.value.split(/,\s*/);
                                terms.pop();
                                terms.push(ui.item.value);
                                terms.push("");
                                this.value = terms.join(", ");
                                return false;
                            }
                        '),
                        'close' => new JsExpression('
                            function(event, ui) {
                                var terms = this.value.split(/,\s*/);
                                terms.pop();
                                terms.push("");
                                this.value = terms.join(", ");
                                return false;
                            }
                        '),
                    ],
                    'options' => ['class' => 'form-control', 'placeholder' => 'Select topics'],
                ])->hint('Comma-separated concept names; autocomplete suggests matches') ?>
            </div>

            <div class="admin-section-card">
                <h3 class="admin-section-title" id="space-annotations">Annotations</h3>
                <p class="admin-section-desc">Graph-backed enrichment types and facet behaviour for this space.</p>

                <h4 class="admin-subsection-title">Filter visibility</h4>
                <p class="admin-section-desc">“Show annotations filter” reveals the UI; “Enable annotations filter” lets visitors use it.</p>
                <?= $form->field($model, 'has_annotations_flag', [
                    'enableClientValidation' => false,
                    'options' => ['tag' => false],
                    'errorOptions' => ['tag' => 'span', 'class' => 'help-inline-block'],
                    'template' => "<div class=\"checkbox checkbox-custom checkbox-inline\">{input}\n{label}{error}</div>",
                ])->checkbox([], false) ?>

                <?= $form->field($model, 'enable_annotations_flag', [
                    'enableClientValidation' => false,
                    'options' => ['tag' => false],
                    'errorOptions' => ['tag' => 'span', 'class' => 'help-inline-block'],
                    'template' => "<div class=\"checkbox checkbox-custom checkbox-inline\">{input}\n{label}{error}</div>",
                ])->checkbox(['disabled' => ! $model->has_annotations_flag], false) ?>
                <div class="help-block"></div>

                <h4 class="admin-subsection-title">Databases</h4>
                <div class="row">
                    <div class="col-sm-6">
                        <?= $form->field($model, 'annotation_db')->dropdownList(
                            array_map(function ($db) { return $db['name']; }, Yii::$app->params['annotation_dbs']),
                            ['prompt' => '— Select annotation database —']
                        )->hint('Solr / annotation store used for this space') ?>
                    </div>
                    <div class="col-sm-6">
                        <?= $form->field($model, 'graph_db_system')->dropdownList(
                            Yii::$app->params['graph_db_systems'],
                            ['prompt' => '— Select graph database system —']
                        )->hint('Graph backend for entity metadata and synonym expansion') ?>
                    </div>
                </div>

                <?php
                DynamicFormWidget::begin([
                    'widgetContainer' => 'dynamicform_wrapper',
                    'widgetBody' => '.container-items',
                    'widgetItem' => '.item',
                    'limit' => 10,
                    'min' => 0,
                    'insertButton' => '.add-item',
                    'deleteButton' => '.remove-item',
                    'insertPosition' => 'top',
                    'model' => $modelsSpacesAnnotations[0],
                    'formId' => 'space-form',
                    'formFields' => [
                        'name',
                        'display_name_plural',
                        'description',
                        'color',
                        'query',
                        'query_mode',
                        'query_hops',
                        'graph_entity',
                        'graph_entity_identifier',
                        'graph_entity_label',
                        'metadata_fields',
                        'enable_facet',
                    ],
                ]);
                ?>
                <div class="admin-dynamic-header">
                    <div>
                        <h4 class="admin-subsection-title" style="margin: 0;">Annotation types</h4>
                        <p class="admin-section-desc" style="margin: 4px 0 0;">Define enrichment types (e.g. Disease) and how they map to the graph.</p>
                    </div>
                    <button type="button" class="add-item btn btn-success btn-sm">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Add annotation type
                    </button>
                </div>
                <div class="container-items">
                    <?php foreach ($modelsSpacesAnnotations as $i => $modelSpacesAnnotations): ?>
                        <div class="item panel panel-default admin-dynamic-item">
                            <div class="panel-heading panel-heading-unset admin-annotation-item-header">
                                <?php
                                if (! $modelSpacesAnnotations->isNewRecord) {
                                    echo Html::activeHiddenInput($modelSpacesAnnotations, "[{$i}]id");
                                }
                                ?>
                                <div class="admin-annotation-item-header-main">
                                    <?= $form->field($modelSpacesAnnotations, "[{$i}]name", [
                                        'options' => ['class' => 'form-group admin-annotation-name-field'],
                                    ])->textInput([
                                        'maxlength' => true,
                                        'class' => 'form-control input-sm',
                                        'placeholder' => 'Name',
                                    ])->label(false) ?>
                                    <div class="admin-inline-checks admin-annotation-item-toggles">
                                        <?= $form->field($modelSpacesAnnotations, "[{$i}]enabled", [
                                            'enableClientValidation' => false,
                                            'options' => ['tag' => false],
                                            'errorOptions' => ['tag' => 'span', 'class' => 'help-inline-block'],
                                            'template' => "<div class=\"checkbox checkbox-custom checkbox-inline\">{input}\n{label}{error}</div>",
                                        ])->checkbox([], false) ?>
                                        <?= $form->field($modelSpacesAnnotations, "[{$i}]enable_facet", [
                                            'enableClientValidation' => false,
                                            'options' => ['tag' => false],
                                            'errorOptions' => ['tag' => 'span', 'class' => 'help-inline-block'],
                                            'template' => "<div class=\"checkbox checkbox-custom checkbox-inline\">{input}\n{label}{error}</div>",
                                        ])->checkbox([], false) ?>
                                    </div>
                                </div>
                                <button type="button" class="remove-item btn btn-danger btn-xs" title="Remove annotation type">
                                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="panel-body">
                                <div class="row parent-color-annotation">
                                    <div class="col-sm-6">
                                        <?= $form->field($modelSpacesAnnotations, "[{$i}]display_name_plural")->textInput(['maxlength' => true, 'class' => 'form-control']) ?>
                                    </div>
                                    <div class="col-sm-4">
                                        <?= $form->field($modelSpacesAnnotations, "[{$i}]color")->textInput(['maxlength' => true, 'class' => 'form-control color-annotation']) ?>
                                    </div>
                                    <div class="col-sm-2">
                                        <label class="control-label">Color picker</label>
                                        <input type="color" class="form-control" value="<?= Html::encode($modelSpacesAnnotations->color) ?>" style="width: 70px;" oninput="$(this).closest('.parent-color-annotation').find('.color-annotation').val($(this).val());">
                                        <div class="help-block"></div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-xs-12">
                                        <?= $form->field($modelSpacesAnnotations, "[{$i}]description")->textArea(['maxlength' => true, 'class' => 'form-control', 'style' => 'resize: vertical;']) ?>
                                    </div>
                                </div>
                                <?php
                                if ($modelSpacesAnnotations->graph_mapping_enabled === null || $modelSpacesAnnotations->graph_mapping_enabled === '') {
                                    $modelSpacesAnnotations->graph_mapping_enabled = $modelSpacesAnnotations->hasAnyGraphMappingValue() ? 1 : 0;
                                }
                                $graphMappingOn = (int) $modelSpacesAnnotations->graph_mapping_enabled === 1;
                                $structureData = $modelSpacesAnnotations->getQueryStructureData();
                                $modelSpacesAnnotations->query_mode = $structureData['mode'] ?? 'raw';
                                $modelSpacesAnnotations->query_hops = $structureData['hops'] ?? [];

                                // Existing queries without saved builder state stay in Raw.
                                if ($modelSpacesAnnotations->query_mode === 'builder') {
                                    // keep builder
                                } elseif (! empty($modelSpacesAnnotations->query)) {
                                    $modelSpacesAnnotations->query_mode = 'raw';
                                } elseif ($graphMappingOn) {
                                    $modelSpacesAnnotations->query_mode = 'builder';
                                } else {
                                    $modelSpacesAnnotations->query_mode = 'raw';
                                }
                                $queryBuilderMode = $modelSpacesAnnotations->query_mode === 'builder';
                                $queryHops = is_array($modelSpacesAnnotations->query_hops) ? $modelSpacesAnnotations->query_hops : [];

                                if ($queryHops === []) {
                                    $queryHops = [['direction' => 'out', 'rel' => '', 'label' => '']];
                                }
                                ?>
                                <div class="js-graph-mapping <?= $graphMappingOn ? '' : 'is-disabled' ?>">
                                    <div class="admin-annotation-query-block">
                                        <div class="js-query-mode-wrap admin-query-mode-wrap">
                                            <label class="control-label">Annotation query</label>
                                            <?= Html::activeRadioList($modelSpacesAnnotations, "[{$i}]query_mode", [
                                                'builder' => 'Path builder',
                                                'raw' => 'Raw Cypher',
                                            ], [
                                                'class' => 'js-query-mode admin-query-mode-list',
                                                'itemOptions' => ['class' => 'js-query-mode-input'],
                                                'separator' => ' ',
                                            ]) ?>
                                            <p class="admin-section-desc" style="margin: 4px 0 10px;">
                                                Path builder walks entity → relation → entity hops until Product. Use Raw Cypher for complex queries (e.g. replication indicators).
                                            </p>
                                        </div>

                                        <div class="js-query-builder admin-query-builder" <?= $queryBuilderMode ? '' : 'style="display:none"' ?>>
                                            <?= Html::error($modelSpacesAnnotations, "[{$i}]query_hops", ['class' => 'help-block text-danger']) ?>
                                            <div class="admin-query-hops js-query-hops" data-index="<?= (int) $i ?>">
                                                <?php foreach ($queryHops as $hopIndex => $hop): ?>
                                                    <div class="admin-query-hop js-query-hop row">
                                                        <div class="col-xs-3">
                                                            <label class="control-label">Direction</label>
                                                            <?= Html::dropDownList(
                                                                "SpacesAnnotations[{$i}][query_hops][{$hopIndex}][direction]",
                                                                $hop['direction'] ?? 'out',
                                                                ['out' => 'Outgoing →', 'in' => 'Incoming ←'],
                                                                ['class' => 'form-control input-sm js-hop-direction']
                                                            ) ?>
                                                        </div>
                                                        <div class="col-xs-4">
                                                            <label class="control-label">Relationship</label>
                                                            <?= Html::dropDownList(
                                                                "SpacesAnnotations[{$i}][query_hops][{$hopIndex}][rel]",
                                                                $hop['rel'] ?? '',
                                                                ($hop['rel'] ?? '') !== '' ? [$hop['rel'] => $hop['rel']] : [],
                                                                ['class' => 'form-control input-sm js-hop-rel', 'prompt' => 'Select relationship…']
                                                            ) ?>
                                                        </div>
                                                        <div class="col-xs-4">
                                                            <label class="control-label">Next entity</label>
                                                            <?= Html::dropDownList(
                                                                "SpacesAnnotations[{$i}][query_hops][{$hopIndex}][label]",
                                                                $hop['label'] ?? '',
                                                                ($hop['label'] ?? '') !== '' ? [$hop['label'] => $hop['label']] : [],
                                                                ['class' => 'form-control input-sm js-hop-label', 'prompt' => 'Select entity…']
                                                            ) ?>
                                                        </div>
                                                        <div class="col-xs-1">
                                                            <label class="control-label">&nbsp;</label>
                                                            <button type="button" class="btn btn-default btn-sm btn-block js-remove-hop" title="Remove hop">
                                                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="admin-query-hop-actions">
                                                <button type="button" class="btn btn-default btn-sm js-add-hop">
                                                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Add hop
                                                </button>
                                                <span class="admin-section-desc" style="margin: 0;">Last hop must be <code>Product</code>.</span>
                                            </div>
                                            <label class="control-label">Generated Cypher</label>
                                            <pre class="admin-query-preview js-query-preview"><?= Html::encode((string) $modelSpacesAnnotations->query) ?></pre>
                                        </div>

                                        <div class="js-query-raw" <?= $queryBuilderMode ? 'style="display:none"' : '' ?>>
                                            <?php
                                            $modelSpacesAnnotations->clearErrors('query');
                                            $query = $modelSpacesAnnotations->query;
                                            $fieldOptions = ['enableClientValidation' => false];
                                            $errorText = null;
                                            $validation = null;

                                            if (! empty($query) && ! $queryBuilderMode) {
                                                $validation = SpacesAnnotations::validateQuerySyntax($query);

                                                if (! $validation['valid']) {
                                                    $fieldOptions['options'] = ['class' => 'form-group has-error'];
                                                    $errorListItems = '';

                                                    foreach ($validation['errors'] as $error) {
                                                        $errorListItems .= '<li>' . Html::encode($error) . '</li>';
                                                    }
                                                    $errorText = '<span class="label label-danger">The query is not valid</span><ul class="text-danger">' . $errorListItems . '</ul>';
                                                }
                                            }

                                            $field = $form->field($modelSpacesAnnotations, "[{$i}]query", $fieldOptions);

                                            if (! empty($query) && isset($validation) && ! $queryBuilderMode) {
                                                if ($validation['valid']) {
                                                    $field = $field->hint('<span class="label label-success">The query is valid</span>');
                                                } else {
                                                    $field = $field->hint($errorText);
                                                }
                                            }

                                            echo $field->textArea([
                                                'maxlength' => true,
                                                'class' => 'form-control js-query-textarea',
                                                'style' => 'resize: vertical; min-height: 120px;',
                                            ]);
                                            ?>
                                        </div>
                                    </div>

                                    <div class="admin-graph-mapping <?= $graphMappingOn ? '' : 'is-disabled' ?>">
                                        <div class="admin-graph-mapping-header">
                                            <?= $form->field($modelSpacesAnnotations, "[{$i}]graph_mapping_enabled", [
                                                'enableClientValidation' => false,
                                                'options' => ['tag' => false],
                                                'errorOptions' => ['tag' => 'span', 'class' => 'help-inline-block'],
                                                'template' => "<div class=\"checkbox checkbox-custom checkbox-inline\">{input}\n{label}{error}</div>",
                                            ])->checkbox([
                                                'class' => 'js-graph-mapping-enabled',
                                                'value' => 1,
                                                'uncheck' => 0,
                                            ], false) ?>
                                            <p class="admin-section-desc" style="margin: 6px 0 0;">
                                                When enabled, entity, identifier, and label are required and “Show all relevant works” can appear in popovers.
                                            </p>
                                        </div>
                                        <div class="admin-graph-mapping-body">
                                            <div class="row js-graph-entity-fields">
                                                <div class="col-xs-4">
                                                    <?php
                                                    $entityChoices = $ensureSelectOption($graphEntityOptions, $modelSpacesAnnotations->graph_entity);
                                                    ?>
                                                    <?= $form->field($modelSpacesAnnotations, "[{$i}]graph_entity")
                                                        ->dropDownList($entityChoices, [
                                                            'class' => 'form-control js-graph-entity',
                                                            'prompt' => 'Select entity…',
                                                            'disabled' => ! $graphMappingOn,
                                                        ])
                                                        ->hint('Entity type / label in the graph DB') ?>
                                                </div>
                                                <div class="col-xs-4">
                                                    <?php
                                                    $entityKey = (string) $modelSpacesAnnotations->graph_entity;
                                                    $propertyChoices = $ensureSelectOption(
                                                        $graphEntityPropertiesByLabel[$entityKey] ?? [],
                                                        $modelSpacesAnnotations->graph_entity_identifier
                                                    );
                                                    ?>
                                                    <?= $form->field($modelSpacesAnnotations, "[{$i}]graph_entity_identifier")
                                                        ->dropDownList($propertyChoices, [
                                                            'class' => 'form-control js-graph-entity-property js-graph-entity-identifier',
                                                            'prompt' => 'Select identifier…',
                                                            'disabled' => ! $graphMappingOn,
                                                        ])
                                                        ->hint('Property used as id (e.g. id)') ?>
                                                </div>
                                                <div class="col-xs-4">
                                                    <?php
                                                    $labelChoices = $ensureSelectOption(
                                                        $graphEntityPropertiesByLabel[$entityKey] ?? [],
                                                        $modelSpacesAnnotations->graph_entity_label
                                                    );
                                                    ?>
                                                    <?= $form->field($modelSpacesAnnotations, "[{$i}]graph_entity_label")
                                                        ->dropDownList($labelChoices, [
                                                            'class' => 'form-control js-graph-entity-property js-graph-entity-label',
                                                            'prompt' => 'Select label…',
                                                            'disabled' => ! $graphMappingOn,
                                                        ])
                                                        ->hint('Property used as display name (e.g. name)') ?>
                                                </div>
                                                <div class="col-xs-12">
                                                    <?php
                                                    $metadataStored = $modelSpacesAnnotations->metadata_fields;
                                                    $selectedMetadata = array_values(array_filter(array_map('trim', explode(',', (string) $metadataStored))));
                                                    $metadataChoices = $graphEntityPropertiesByLabel[$entityKey] ?? [];

                                                    foreach ($selectedMetadata as $metadataField) {
                                                        $metadataChoices = $ensureSelectOption($metadataChoices, $metadataField);
                                                    }

                                                    $modelSpacesAnnotations->metadata_fields = $selectedMetadata;
                                                    echo $form->field($modelSpacesAnnotations, "[{$i}]metadata_fields", [
                                                        'enableClientValidation' => false,
                                                    ])
                                                        ->dropDownList($metadataChoices, [
                                                            'class' => 'form-control js-graph-entity-property js-graph-metadata-fields',
                                                            'multiple' => true,
                                                            'data-placeholder' => 'Select metadata fields…',
                                                            'disabled' => ! $graphMappingOn,
                                                        ])
                                                        ->hint('Properties shown in the annotation popover; empty = all fields');
                                                    $modelSpacesAnnotations->metadata_fields = $metadataStored;
                                                    ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php DynamicFormWidget::end(); ?>
            </div>

            <div class="admin-section-card">
                <h3 class="admin-section-title" id="space-synonyms">Synonym expansion</h3>
                <p class="admin-section-desc">Optional graph lookups that expand search query terms (e.g. disease synonyms). Uses the same annotation / graph databases as above.</p>

                <?php
                DynamicFormWidget::begin([
                    'widgetContainer' => 'dynamicform_wrapper_synonyms',
                    'widgetBody' => '.container-items-synonyms',
                    'widgetItem' => '.item-synonyms',
                    'limit' => 10,
                    'min' => 0,
                    'insertButton' => '.add-item-synonyms',
                    'deleteButton' => '.remove-item-synonyms',
                    'insertPosition' => 'top',
                    'model' => $modelsSpacesSynonymsExpansion[0],
                    'formId' => 'space-form',
                    'formFields' => [
                        'display_name',
                        'graph_entity',
                        'graph_entity_label',
                        'expansion_field',
                        'enabled',
                    ],
                ]);
                ?>
                <div class="admin-dynamic-header">
                    <div>
                        <h4 class="admin-subsection-title" style="margin: 0;">Expansions</h4>
                        <p class="admin-section-desc" style="margin: 4px 0 0;">Each row matches a query term to a graph entity property and returns synonyms.</p>
                    </div>
                    <button type="button" class="add-item-synonyms btn btn-success btn-sm">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Add expansion
                    </button>
                </div>
                <div class="container-items-synonyms">
                    <?php foreach ($modelsSpacesSynonymsExpansion as $i => $modelSpacesSynonymsExpansion): ?>
                        <div class="item-synonyms panel panel-default admin-dynamic-item">
                            <div class="panel-heading panel-heading-unset">
                                <div class="pull-right">
                                    <button type="button" class="remove-item-synonyms btn btn-danger btn-xs" title="Remove synonym expansion">
                                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="clearfix"></div>
                            </div>
                            <div class="panel-body">
                                <?php
                                if (! $modelSpacesSynonymsExpansion->isNewRecord) {
                                    echo Html::activeHiddenInput($modelSpacesSynonymsExpansion, "[{$i}]id");
                                }
                                ?>
                                <div class="row">
                                    <div class="col-xs-12">
                                        <?= $form->field($modelSpacesSynonymsExpansion, "[{$i}]display_name")->textInput(['maxlength' => true, 'class' => 'form-control'])->hint('Label shown in the UI (e.g. Disease)') ?>
                                    </div>
                                </div>
                                <div class="row js-graph-entity-fields">
                                    <div class="col-xs-4">
                                        <?php
                                        $synEntityChoices = $ensureSelectOption($graphEntityOptions, $modelSpacesSynonymsExpansion->graph_entity);
                                        ?>
                                        <?= $form->field($modelSpacesSynonymsExpansion, "[{$i}]graph_entity")
                                            ->dropDownList($synEntityChoices, [
                                                'class' => 'form-control js-graph-entity',
                                                'prompt' => 'Select entity…',
                                            ])
                                            ->hint('Entity type / label in the graph DB') ?>
                                    </div>
                                    <div class="col-xs-4">
                                        <?php
                                        $synEntityKey = (string) $modelSpacesSynonymsExpansion->graph_entity;
                                        $synLabelChoices = $ensureSelectOption(
                                            $graphEntityPropertiesByLabel[$synEntityKey] ?? [],
                                            $modelSpacesSynonymsExpansion->graph_entity_label
                                        );
                                        ?>
                                        <?= $form->field($modelSpacesSynonymsExpansion, "[{$i}]graph_entity_label")
                                            ->dropDownList($synLabelChoices, [
                                                'class' => 'form-control js-graph-entity-property js-graph-entity-label',
                                                'prompt' => 'Select match field…',
                                            ])
                                            ->hint('Property matched against the query term (e.g. name)') ?>
                                    </div>
                                    <div class="col-xs-4">
                                        <?php
                                        $synExpansionChoices = $ensureSelectOption(
                                            $graphEntityPropertiesByLabel[$synEntityKey] ?? [],
                                            $modelSpacesSynonymsExpansion->expansion_field
                                        );
                                        ?>
                                        <?= $form->field($modelSpacesSynonymsExpansion, "[{$i}]expansion_field")
                                            ->dropDownList($synExpansionChoices, [
                                                'class' => 'form-control js-graph-entity-property js-graph-expansion-field',
                                                'prompt' => 'Select expansion field…',
                                            ])
                                            ->hint('Property returned as synonyms (e.g. synonyms)') ?>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-xs-12">
                                        <?= $form->field($modelSpacesSynonymsExpansion, "[{$i}]enabled", [
                                            'enableClientValidation' => false,
                                            'options' => ['tag' => false],
                                            'errorOptions' => ['tag' => 'span', 'class' => 'help-inline-block'],
                                            'template' => "<div class=\"checkbox checkbox-custom checkbox-inline\">{input}\n{label}{error}</div>",
                                        ])->checkbox([], false) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php DynamicFormWidget::end(); ?>
            </div>

            <div class="admin-section-card">
                <h3 class="admin-section-title" id="space-evaluation">Evaluation</h3>
                <p class="admin-section-desc">Optional feedback controls for assessing search results and annotations.</p>

                <div class="admin-switch-row">
                    <div>
                        <div class="admin-switch-label">Like / dislike records</div>
                        <div class="admin-section-desc" style="margin: 0;">Let users rate individual works in this space.</div>
                    </div>
                    <div class="my-switch">
                        <?php $isEnabled = isset($model->enable_like_dislike_records) ? (bool) $model->enable_like_dislike_records : false; ?>
                        <input type="hidden" name="Spaces[enable_like_dislike_records]" id="enable-like-dislike-records-value" value="<?= $isEnabled ? '1' : '0' ?>">
                        <input
                            type="checkbox"
                            id="enable-like-dislike-records-toggle"
                            class="my-switch-input"
                            <?= $isEnabled ? 'checked' : '' ?>
                            onchange="document.getElementById('enable-like-dislike-records-value').value = this.checked ? '1' : '0';"
                        >
                        <label for="enable-like-dislike-records-toggle" class="my-switch-slider"></label>
                    </div>
                </div>

                <div class="admin-switch-row">
                    <div>
                        <div class="admin-switch-label">Confirm / report annotations</div>
                        <div class="admin-section-desc" style="margin: 0;">Let users confirm or report annotation labels.</div>
                    </div>
                    <div class="my-switch">
                        <?php $isEnabled = isset($model->enable_like_dislike_annotations) ? (bool) $model->enable_like_dislike_annotations : false; ?>
                        <input type="hidden" name="Spaces[enable_like_dislike_annotations]" id="enable-like-dislike-annotations-value" value="<?= $isEnabled ? '1' : '0' ?>">
                        <input
                            type="checkbox"
                            id="enable-like-dislike-annotations-toggle"
                            class="my-switch-input"
                            <?= $isEnabled ? 'checked' : '' ?>
                            onchange="document.getElementById('enable-like-dislike-annotations-value').value = this.checked ? '1' : '0';"
                        >
                        <label for="enable-like-dislike-annotations-toggle" class="my-switch-slider"></label>
                    </div>
                </div>
            </div>

            <div class="admin-save-bar admin-save-bar-standalone">
                <?= Html::a('Cancel', ['spaces'], ['class' => 'btn btn-default btn-sm']) ?>
                <?= Html::submitButton(
                    '<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> ' . ($isNew ? 'Create space' : 'Save space'),
                    ['class' => 'btn btn-success btn-sm']
                ) ?>
            </div>

            <?php ActiveForm::end(); ?>
                </div>
            </div>
</div>

<?= PubmedTypesModal::widget([
    'modalId' => 'spacesPubmedTypesModal',
    'checkboxClass' => 'spaces-pubmed-type-checkbox',
    'checkboxIdPrefix' => 'spaces_pubmed_type_',
    'applyButtonId' => 'spacesSavePubmedTypes',
    'selectedTypes' => $model->pubmed_types,
]) ?>
