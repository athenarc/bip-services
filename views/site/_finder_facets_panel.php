<?php

use yii\helpers\Html;

/**
 * Readings-style facets panel for BIP! Finder.
 *
 * @var \yii\web\View $this
 * @var \app\models\SearchForm $model
 * @var \yii\widgets\ActiveForm $form
 * @var bool $in_space
 * @var \app\models\Spaces|null $space_model
 * @var int $filters_count
 * @var int $start_year
 * @var int $end_year
 */

$impactItems = [
    'top001' => 'Top 0.01%',
    'top01' => 'Top 0.1%',
    'top1' => 'Top 1%',
    'top10' => 'Top 10%',
    'all' => 'All',
];
$impactMetrics = [
    'popularity' => ['label' => 'Popularity', 'icon' => 'fa fa-fire', 'value' => $model->popularity],
    'influence' => ['label' => 'Influence', 'icon' => 'fa fa-university', 'value' => $model->influence],
    'cc' => ['label' => 'Citation Count', 'icon' => 'fa-solid fa-quote-left', 'value' => $model->cc],
    'impulse' => ['label' => 'Impulse', 'icon' => 'fa fa-rocket', 'value' => $model->impulse],
];
$impactActive = false;
foreach ($impactMetrics as $metric) {
    if ((string) ($metric['value'] ?? 'all') !== 'all') {
        $impactActive = true;
        break;
    }
}
$workTypes = array_map(static function ($value) {
    return $value['name'];
}, Yii::$app->params['work_types']);
$openness = array_map(static function ($v) {
    return $v['name'];
}, array_filter(Yii::$app->params['openness'], static function ($k) {
    return $k !== '';
}, ARRAY_FILTER_USE_KEY));

$showPubmed = ! $in_space || (! empty($space_model) && $space_model->has_pubmed_types);
$selectedTopics = array_values(array_filter((array) $model->topics, static function ($v) {
    return $v !== null && $v !== '';
}));
$selectedPubmed = array_values(array_map('strval', (array) $model->pubmed_types));
$pubmedLabels = Yii::$app->params['pubmed_types_fields'] ?? [];

$renderCheckboxFacet = static function (string $name, string $title, string $icon, array $items, array $selected, bool $loadCounts = false) {
    $selected = array_map('strval', $selected);
    $hasSelection = count(array_filter($selected, static function ($v) use ($items) {
        return array_key_exists($v, $items);
    })) > 0;
    $rowAttrs = 'class="facet-row facet-row-' . Html::encode($name) . '"';
    if ($loadCounts) {
        $rowAttrs .= ' data-counts-facet="' . Html::encode($name) . '"';
    }
    $html = '<div ' . $rowAttrs . '>';
    $html .= '<div class="facet-header"><span class="facet-header-title"><i class="' . Html::encode($icon) . ' main-icon" aria-hidden="true"></i> <strong>' . Html::encode($title) . '</strong></span>';
    if ($hasSelection) {
        $html .= '<button type="button" class="btn btn-xs facet-clear-btn js-finder-clear-facet" data-facet="' . Html::encode($name) . '">clear <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>';
    }
    $html .= '</div><div class="facet-items-list">';
    foreach ($items as $value => $label) {
        $valueStr = (string) $value;
        $isChecked = in_array($valueStr, $selected, true);
        $itemId = 'finder-facet-' . $name . '-' . preg_replace('/\W+/', '_', $valueStr);
        $inputId = $itemId . '-i';
        $html .= '<div id="' . Html::encode($itemId) . '" class="facet-item' . ($isChecked ? ' is-checked' : '') . '" role="button" tabindex="0" data-facet="' . Html::encode($name) . '" data-value="' . Html::encode($valueStr) . '" aria-pressed="' . ($isChecked ? 'true' : 'false') . '">';
        $html .= '<div class="facet-checkbox-col">';
        $html .= '<input type="checkbox" class="facet-checkbox" ' . ($isChecked ? 'checked="checked" ' : '') . 'tabindex="-1" aria-hidden="true" />';
        $html .= '<input id="' . Html::encode($inputId) . '" type="hidden" name="' . Html::encode($name) . '[]" value="' . Html::encode($valueStr) . '"' . ($isChecked ? '' : ' disabled="disabled"') . ' />';
        $html .= '</div><div class="facet-item-content"><span class="facet-item-label">' . Html::encode($label) . '</span>';
        if ($loadCounts) {
            $html .= '<span class="facet-item-count" aria-hidden="true"></span>';
        }
        $html .= '</div></div>';
    }
    $html .= '</div></div>';

    return $html;
};
?>

<div id="finder-facets-panel" class="bip-facets-panel library-panel"
     data-facets-url="<?= Html::encode(\yii\helpers\Url::to(['/site/ajax-finder-facets'])) ?>"
     data-initial-limit="5"
     data-expanded-limit="40">
    <div class="facets-panel-header library-panel-header">
        <h4 class="facets-panel-title">
            <button type="button"
                    class="library-panel-toggle"
                    data-library-panel="filters"
                    data-library-label="filters"
                    aria-controls="finder-facets-panel-body"
                    aria-expanded="true">
                <i class="fa-solid fa-filter main-icon library-panel-icon" aria-hidden="true"></i>
                <span class="library-panel-title">Filters</span>
                <?php if (! empty($filters_count)): ?>
                    <span class="library-panel-badge" title="<?= (int) $filters_count ?> active filter(s)"><?= (int) $filters_count ?></span>
                <?php endif; ?>
                <i class="fa-solid fa-chevron-down library-panel-chevron" aria-hidden="true"></i>
            </button>
        </h4>
        <?php if (! empty($filters_count)): ?>
            <a href="#" id="remove_filters" class="facets-clear-all-btn">Clear all <i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
        <?php endif; ?>
    </div>
    <div class="library-panel-body" id="finder-facets-panel-body">

    <div class="facet-row facet-row-impact">
        <div class="facet-header">
            <span class="facet-header-title"><i class="fa-solid fa-chart-line main-icon" aria-hidden="true"></i> <strong>Impact</strong></span>
            <?php if ($impactActive): ?>
                <button type="button" class="btn btn-xs facet-clear-btn js-finder-clear-facet" data-facet="impact">clear <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            <?php endif; ?>
        </div>
        <div class="impact-metrics-list">
            <?php foreach ($impactMetrics as $name => $metric): ?>
                <?php
                $selected = (string) ($metric['value'] ?? 'all');
                if ($selected === '' || ! array_key_exists($selected, $impactItems)) {
                    $selected = 'all';
                }
                $selectId = 'finder-facet-' . $name;
                $isActive = $selected !== 'all';
                ?>
                <div class="impact-metric-row<?= $isActive ? ' is-active' : '' ?>">
                    <label class="impact-metric-label" for="<?= Html::encode($selectId) ?>">
                        <i class="<?= Html::encode($metric['icon']) ?>" aria-hidden="true"></i>
                        <span><?= Html::encode($metric['label']) ?></span>
                    </label>
                    <select id="<?= Html::encode($selectId) ?>"
                            class="form-control impact-metric-select finder-static-facet finder-impact-facet"
                            name="<?= Html::encode($name) ?>"
                            aria-label="<?= Html::encode($metric['label']) ?>">
                        <?php foreach ($impactItems as $value => $label): ?>
                            <option value="<?= Html::encode($value) ?>"<?= $selected === (string) $value ? ' selected' : '' ?>>
                                <?= Html::encode($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?= $renderCheckboxFacet('type', 'Type', 'fa-solid fa-shapes', $workTypes, (array) $model->type, true) ?>
    <?= $renderCheckboxFacet('is_oa', 'Availability', 'fa-solid fa-unlock', $openness, (array) $model->is_oa, true) ?>

    <?php if ($showPubmed): ?>
        <div class="facet-row facet-row-pubmed_types" data-dynamic-facet="pubmed_types">
            <div class="facet-header">
                <span class="facet-header-title"><i class="fa-solid fa-book-medical main-icon" aria-hidden="true"></i> <strong>NLM Types</strong></span>
                <div class="facet-header-actions">
                    <button type="button"
                            class="facet-header-icon-btn js-facet-search-toggle"
                            data-facet="pubmed_types"
                            title="Search NLM types"
                            aria-label="Search NLM types"
                            aria-expanded="false">
                        <i class="fa fa-search" aria-hidden="true"></i>
                    </button>
                    <?php if (! empty($selectedPubmed)): ?>
                        <button type="button" class="btn btn-xs facet-clear-btn js-finder-clear-facet" data-facet="pubmed_types">clear <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                    <?php endif; ?>
                </div>
            </div>
            <input type="search" class="form-control search-box facet-search-input js-facet-search" data-facet="pubmed_types" placeholder="Search NLM types…" autocomplete="off" hidden />
            <div class="js-facet-selected-inputs">
                <?php foreach ($selectedPubmed as $pid): ?>
                    <input type="hidden" name="pubmed_types[]" value="<?= Html::encode($pid) ?>" data-selected-facet="pubmed_types" />
                <?php endforeach; ?>
            </div>
            <div class="facet-items-list js-facet-items" data-facet="pubmed_types">
                <div class="facet-loading"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Loading…</div>
            </div>
            <div class="facet-toggle-row" style="display:none;">
                <button type="button" class="facet-see-more-link js-facet-more" data-facet="pubmed_types">Show more</button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($in_space && ! empty($space_model->solr_name)): ?>
        <?php
        $spaceItems = array_column($space_model->solr_name, 'label', 'value');
        echo $renderCheckboxFacet('provided_by', 'Provided by', 'fa-solid fa-database', $spaceItems, (array) $model->provided_by);
        ?>
    <?php endif; ?>

    <?php if (! empty($space_model) && $space_model->has_annotations_flag): ?>
        <?php
        $facet_annotations = $space_model->facetAnnotations;
        $annotation_options = [];
        if (! empty($facet_annotations)) {
            foreach ($facet_annotations as $annotation) {
                $annotation_options[$annotation->id] = $annotation->display_name_plural ?? $annotation->name;
            }
        }
        if (! empty($annotation_options)) {
            $selectedAnnotations = array_map('strval', (array) $model->annotations);
            $selectedAnnotationValues = \app\models\SearchForm::normalizeAnnotationValues(
                $model->annotation_values ?? []
            );
            $selectedValuesByType = [];
            foreach ($selectedAnnotationValues as $raw) {
                [$tid, $lab] = explode('|', $raw, 2);
                $selectedValuesByType[(string) $tid][] = $raw;
            }
            $annHasSelection = count(array_filter($selectedAnnotations, static function ($v) use ($annotation_options) {
                return array_key_exists($v, $annotation_options);
            })) > 0 || ! empty($selectedAnnotationValues);
            ?>
            <div class="facet-row facet-row-annotations" data-counts-facet="annotations">
                <div class="facet-header">
                    <span class="facet-header-title">
                        <i class="fa-solid fa-tags main-icon" aria-hidden="true"></i>
                        <strong>Show results with</strong>
                    </span>
                    <?php if ($annHasSelection): ?>
                        <button type="button" class="btn btn-xs facet-clear-btn js-finder-clear-facet" data-facet="annotations">clear <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                    <?php endif; ?>
                </div>
                <div class="facet-items-list">
                    <?php foreach ($annotation_options as $value => $label):
                        $valueStr = (string) $value;
                        $isChecked = in_array($valueStr, $selectedAnnotations, true);
                        $typeSelectedValues = $selectedValuesByType[$valueStr] ?? [];
                        $isExpanded = ! empty($typeSelectedValues);
                        $itemId = 'finder-facet-annotations-' . preg_replace('/\W+/', '_', $valueStr);
                        $inputId = $itemId . '-i';
                        ?>
                        <div class="facet-annotation-group" data-annotation-type="<?= Html::encode($valueStr) ?>">
                            <div id="<?= Html::encode($itemId) ?>"
                                 class="facet-item<?= $isChecked ? ' is-checked' : '' ?>"
                                 role="button"
                                 tabindex="0"
                                 data-facet="annotations"
                                 data-value="<?= Html::encode($valueStr) ?>"
                                 data-label="<?= Html::encode($label) ?>"
                                 aria-pressed="<?= $isChecked ? 'true' : 'false' ?>">
                                <div class="facet-checkbox-col">
                                    <input type="checkbox" class="facet-checkbox" <?= $isChecked ? 'checked="checked" ' : '' ?>tabindex="-1" aria-hidden="true" />
                                    <input id="<?= Html::encode($inputId) ?>"
                                           type="hidden"
                                           name="annotations[]"
                                           value="<?= Html::encode($valueStr) ?>"
                                           <?= $isChecked ? '' : 'disabled="disabled"' ?> />
                                </div>
                                <div class="facet-item-content">
                                    <span class="facet-item-label"><?= Html::encode($label) ?></span>
                                    <span class="facet-item-meta">
                                        <button type="button"
                                                class="facet-item-expand-btn js-annotation-type-expand<?= $isExpanded ? ' is-expanded' : '' ?>"
                                                title="<?= $isExpanded ? 'Collapse' : 'Expand' ?> top <?= Html::encode($label) ?>"
                                                aria-label="<?= $isExpanded ? 'Collapse' : 'Expand' ?> top <?= Html::encode($label) ?>"
                                                aria-expanded="<?= $isExpanded ? 'true' : 'false' ?>">
                                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                        </button>
                                        <button type="button"
                                                class="facet-item-viz-btn js-annotation-top-chart"
                                                title="Top annotations chart"
                                                aria-label="Show top <?= Html::encode($label) ?> chart">
                                            <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                                        </button>
                                        <span class="facet-item-count" aria-hidden="true"></span>
                                    </span>
                                </div>
                            </div>
                            <div class="facet-annotation-children<?= $isExpanded ? ' is-open' : '' ?>"
                                 data-type-id="<?= Html::encode($valueStr) ?>"
                                 data-loaded="0"
                                 <?= $isExpanded ? '' : 'hidden' ?>>
                                <?php foreach ($typeSelectedValues as $rawVal):
                                    $lab = explode('|', $rawVal, 2)[1] ?? $rawVal;
                                    $childId = 'finder-facet-annval-' . preg_replace('/\W+/', '_', $rawVal);
                                    ?>
                                    <div class="facet-item facet-item-nested is-checked"
                                         role="button"
                                         tabindex="0"
                                         data-facet="annotation_values"
                                         data-value="<?= Html::encode($rawVal) ?>"
                                         data-label="<?= Html::encode($lab) ?>"
                                         aria-pressed="true">
                                        <div class="facet-checkbox-col">
                                            <input type="checkbox" class="facet-checkbox" checked="checked" tabindex="-1" aria-hidden="true" />
                                            <input id="<?= Html::encode($childId) ?>"
                                                   type="hidden"
                                                   name="annotation_values[]"
                                                   value="<?= Html::encode($rawVal) ?>" />
                                        </div>
                                        <div class="facet-item-content">
                                            <span class="facet-item-label"><?= Html::encode($lab) ?></span>
                                            <span class="facet-item-meta">
                                                <span class="facet-item-count" aria-hidden="true"></span>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php
        }
        ?>
    <?php endif; ?>

    <?php $yearsActive = ! empty($start_year) || ! empty($end_year); ?>
    <div class="facet-row facet-row-years">
        <div class="facet-header">
            <span class="facet-header-title"><i class="fa-solid fa-calendar main-icon" aria-hidden="true"></i> <strong>Publication years</strong></span>
            <?php if ($yearsActive): ?>
                <button type="button" class="btn btn-xs facet-clear-btn js-finder-clear-facet" data-facet="years">clear <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            <?php endif; ?>
        </div>
        <div id="years_form_group" class="form-group years-fields" style="margin-bottom: 0;">
            <div class="years-field-row<?= ! empty($start_year) ? ' is-active' : '' ?>">
                <label for="start_year_input">Start Year</label>
                <input class="search-box form-control" type="number" step="1" name="start_year" id="start_year_input" placeholder="Starting year" min="1400" max="<?= date('Y') ?>" value="<?= $start_year ? Html::encode($start_year) : '' ?>" />
            </div>
            <div class="years-field-row<?= ! empty($end_year) ? ' is-active' : '' ?>">
                <label for="end_year_input">End Year</label>
                <input class="search-box form-control" type="number" step="1" name="end_year" id="end_year_input" placeholder="Ending year" min="1400" max="<?= date('Y') ?>" value="<?= $end_year ? Html::encode($end_year) : '' ?>" />
            </div>
        </div>
        <div id="years_error" class="help-block alert-danger"></div>
    </div>

    <div class="facet-row facet-row-topics" data-dynamic-facet="topics">
        <div class="facet-header">
            <span class="facet-header-title">
                <i class="fa-solid fa-atom main-icon" aria-hidden="true"></i>
                <strong>Topics</strong>
            </span>
            <div class="facet-header-actions">
                <button type="button"
                        id="visualize-topic-evolution-btn"
                        class="facet-header-icon-btn"
                        title="Visualize topic evolution"
                        aria-label="Visualize topic evolution">
                    <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                </button>
                <button type="button"
                        class="facet-header-icon-btn js-facet-search-toggle"
                        data-facet="topics"
                        title="Search topics"
                        aria-label="Search topics"
                        aria-expanded="false">
                    <i class="fa fa-search" aria-hidden="true"></i>
                </button>
                <?php if (! empty($selectedTopics)): ?>
                    <button type="button" class="btn btn-xs facet-clear-btn js-finder-clear-facet" data-facet="topics">clear <i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                <?php endif; ?>
            </div>
        </div>
        <input type="search" class="form-control search-box facet-search-input js-facet-search" data-facet="topics" placeholder="Search topics…" autocomplete="off" hidden />
        <div class="js-facet-selected-inputs">
            <?php foreach ($selectedTopics as $topic): ?>
                <input type="hidden" name="topics[]" value="<?= Html::encode($topic) ?>" data-selected-facet="topics" />
            <?php endforeach; ?>
        </div>
        <div class="facet-items-list js-facet-items" data-facet="topics">
            <div class="facet-loading"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Loading…</div>
        </div>
        <div class="facet-toggle-row" style="display:none;">
            <button type="button" class="facet-see-more-link js-facet-more" data-facet="topics">Show more</button>
        </div>
    </div>

    <input type="hidden" name="clear_all" id="clear_all_input"/>
    </div>
</div>
<?php
// Expose selected pubmed labels for initial paint before ajax returns.
$this->registerJs(
    'window.FINDER_FACET_BOOTSTRAP = ' . json_encode([
        'pubmedLabels' => $pubmedLabels,
        'selectedTopics' => $selectedTopics,
        'selectedPubmed' => $selectedPubmed,
    ]) . ';',
    \yii\web\View::POS_HEAD
);
