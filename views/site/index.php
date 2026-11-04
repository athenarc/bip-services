<?php

use app\assets\TinyColorAsset;
use app\components\CustomBootstrapModal;
use app\components\SummaryPanel;
use app\components\Synonyms;
use app\components\TopAnnotationsItem;
use app\models\SearchForm;
use app\models\SummaryUsage;
use yii\bootstrap\Modal;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;

// Check if we're in a space and set title accordingly
$in_space = isset($space_model) && ($space_model->url_suffix !== null && $space_model->url_suffix !== '');
$this->title = $in_space ? $space_model->display_name . ' - BIP! Space' : 'BIP! Services - Finder';

/* @var $this yii\web\View */
$this->registerJsFile('@web/js/resultsFunctions.js', ['position' => View::POS_HEAD, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/comparison.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerCssFile('@web/css/finder-facets.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/library-sidebar-toggle.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerJsFile('@web/js/library-sidebar-toggle.js', [
    'position' => View::POS_HEAD,
    'data-lists' => '0',
    'data-filters' => (! empty($results['rows']) || ($model->keywords ?? '') !== '') ? '1' : '0',
]);
$this->registerJsFile('@web/js/remove_filters.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/beforeSearchFormSubmit.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/filtersFocusOutSubmit.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/finderFacets.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/finderShowMore.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/reading-list-papers.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);

$own_reading_lists = $own_reading_lists ?? [];
$paper_reading_list_ids = $paper_reading_list_ids ?? [];

// Register tinycolor.js as an asset bundle
TinyColorAsset::register($this);

// Register space colors early if in space (right after tinycolor.js)
if ($in_space) {
    $spaceColor = $space_model->theme_color;
    // set_space_colors.js depends on TinyColorAsset, ensuring it loads after tinycolor.js
    $this->registerJsFile('@web/js/set_space_colors.js', ['position' => View::POS_HEAD, 'depends' => [TinyColorAsset::className()]]);
    // Call setSpaceColors function after both scripts are loaded
    $this->registerJs("if (typeof setSpaceColors !== 'undefined') { setSpaceColors('{$spaceColor}'); }", View::POS_HEAD);
}

$this->registerJsFile('@web/js/third-party/chartjs/chart_v4.2.0.js', [
    'position' => View::POS_END,
    'depends' => [\yii\web\JqueryAsset::className()],
]);
$this->registerJsFile('@web/js/third-party/chartjs/chart_labels_v2.2.0.js', [
    'position' => View::POS_END,
    'depends' => [\yii\web\JqueryAsset::className()],
]);
$this->registerJsFile('@web/js/chartjs_bar_plot.js', [
    'position' => View::POS_END,
    'depends' => [\yii\web\JqueryAsset::className()],
]);
$this->registerJsFile('@web/js/topicEvolutionChart.js', [
    'position' => View::POS_END,
    'depends' => [\app\assets\AppAsset::className(), \yii\web\JqueryAsset::className()],
]);
$this->registerJsFile('@web/js/topicsInResults.js', [
    'position' => View::POS_END,
    'depends' => [\yii\web\JqueryAsset::className(), \app\assets\AppAsset::className()],
]);
$this->registerJsFile('@web/js/annotationsInResults.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/summarize.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/likeDislikeRecords.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);

// Register annotation like/dislike JS if enabled for this space
if (isset($space_model) && $space_model->enable_like_dislike_annotations) {
    $this->registerJsFile('@web/js/likeDislikeAnnotations.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
}

$this->registerCssFile('@web/css/tags.css');
$this->registerCssFile('@web/css/search-strategy-export.css', ['depends' => [\app\assets\AppAsset::className()]]);
$this->registerJsFile('@web/js/searchStrategyExporter.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);

$this->registerJsFile('@web/js/third-party/countUp/countUp_v2.8.0.umd.js', ['depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/indexAnimation.js', ['depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/indexCarousel.js', ['depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/animateIndicators.js', ['depends' => [\yii\web\JqueryAsset::className()]]);

// set vars to be used in the view
$keywords = $model->keywords;
$filters_count = $model->count_filters();
$start_year = $model->start_year;
$end_year = $model->end_year;

$in_space = ($space_model->url_suffix !== null && $space_model->url_suffix !== '');

// Determine evaluation mode flag using model logic
$this->params['evaluationModeActive'] = $space_model->isEvaluationModeActive();

if ($in_space) {
    $spaceColor = $space_model->theme_color;
    // Pass theme color of current space to layout for the evaluation overlay
    $this->params['evaluationModeColor'] = $spaceColor;
    $this->registerJs("var spaceColor = '{$spaceColor}';", View::POS_HEAD);
    $this->registerJsFile('@web/js/set_space_colors.js', ['depends' => [\yii\web\JqueryAsset::className()]]);
}

?>

<div class="site-index">
    <?php
        $keywords_params = ['autofocus' => true, 'aria-label' => 'Search', 'placeholder' => 'Search publications, software, datasets, and more...', 'class' => 'search-box form-control', 'autocomplete' => 'off'];
        $fieldOptions = [
            'template' => "{input}<span class='glyphicon glyphicon-search form-control-feedback' aria-hidden='true'></span>",
            'options' => ['class' => 'form-group has-feedback'],
        ];

        if ($keywords != '') {
            $keywords_params['value'] = $keywords;
        }

        // Form wraps hero search + finder facets so filters POST with the query.
        // loading and some filter validation on form submit happens in beforeSearchFormSubmit.js
        $form = ActiveForm::begin(['id' => 'search-form', 'method' => 'POST', 'action' => Url::to(['site/index']), 'options' => ['autocomplete' => 'off']]);
        $showFinderLayout = ! empty($results['rows']) || ($keywords != '');
    ?>
    <?= Html::hiddenInput('space_url_suffix', $space_model->url_suffix, ['id' => 'space_url_suffix']) ?>

    <?php if (! $showFinderLayout): ?>
    <div class="jumbotron">
        <div class="finder-vt-brand">
            <h1>
                <?php if (isset($space_model->logo)): ?>
                    <?= Html::img($space_model->uploadLogoPath() . $space_model->logo, ['class' => '', 'style' => 'max-height: 150px;max-width: 80%;']) ?>
                <?php else: ?>
                    <a href="<?= Url::to(['blog/default/view', 'id' => 1]) ?>">
                    <?= $this->render('_logo-flame') ?>
                    </a>
                <?php endif; ?>
            </h1>
            <p style="margin-top:-10px;">
                <?= ($in_space) ? $space_model->display_name : 'Amplifying valuable research' ?>
            </p>
        </div>

        <?php if ($in_space): ?>
            <p>
                <small>powered by</small>
                <a href="<?= Url::to(['site/index']) ?>" target="_blank">
                    <?= Html::img('@web/img/bip-minimal.png', ['height' => 30]) ?>
                </a>
            </p>
        <?php endif; ?>

        <div class="row finder-search-row">
            <div class="col-xs-12 col-md-8 col-md-offset-2">
                <div class="finder-vt-search">
                    <?= $this->render('_finder_search_box', [
                        'form' => $form,
                        'model' => $model,
                        'fieldOptions' => $fieldOptions,
                        'keywords_params' => $keywords_params,
                    ]) ?>
                </div>
            </div>
        </div>

        <div id="loading_results" class="finder-landing-loading">
            <i class="fa fa-spinner fa-pulse fa-3x fa-fw" aria-hidden="true"></i>
            <div>Loading results (it may take a couple of seconds)...</div>
        </div>
    </div><!-- /.jumbotron -->
    <?php endif; ?>

            <?php if ($showFinderLayout): ?>
                <div id="finder" class="container-fluid finder-has-sidebar">
                    <div class="finder-layout-row">
                        <div class="finder-sidebar-col">
                            <div class="finder-sidebar-brand finder-vt-brand">
                                <?php if (isset($space_model->logo)): ?>
                                    <?= Html::img($space_model->uploadLogoPath() . $space_model->logo, [
                                        'class' => 'finder-brand-logo-img',
                                        'alt' => $space_model->display_name ?? 'Space',
                                    ]) ?>
                                <?php else: ?>
                                    <a class="finder-brand-logo-link" href="<?= Url::to(['blog/default/view', 'id' => 1]) ?>">
                                        <?= $this->render('_logo-flame') ?>
                                    </a>
                                <?php endif; ?>
                                <?php if ($in_space): ?>
                                    <p class="finder-sidebar-quote grey-text">
                                        <?= Html::encode($space_model->display_name) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="finder-sidebar-quote grey-text">
                                        <span class="finder-sidebar-quote-lead">Amplifying valuable</span>
                                        <span class="finder-sidebar-quote-emphasis main-green">Research</span>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div class="finder-sidebar-filters sidebar">
                                <?= $this->render('_finder_facets_panel', [
                                    'model' => $model,
                                    'form' => $form,
                                    'in_space' => $in_space,
                                    'space_model' => $space_model ?? null,
                                    'filters_count' => $filters_count,
                                    'start_year' => $start_year,
                                    'end_year' => $end_year,
                                ]) ?>
                            </div>
                        </div>

                        <div class="finder-results-col">
                        <div class="finder-results-search finder-vt-search">
                            <?= $this->render('_finder_search_box', [
                                'form' => $form,
                                'model' => $model,
                                'fieldOptions' => $fieldOptions,
                                'keywords_params' => $keywords_params,
                            ]) ?>
                        </div>

                        <div class="finder-results-meta">
                            <?php if (! empty($researcher_count)): ?>
                                <div id="researcher_panel" class="panel-body text-left grey-text" style="font-size: 1.2em;">
                                    Searching for a researcher? Found
                                    <a class="main-green" href="<?= Url::to([
                                        '/scholar/search',
                                        'keywords' => $keywords,
                                        'ordering' => 'name'
                                    ]) ?>">
                                        <?= $researcher_count ?> researcher profile<?= $researcher_count > 1 ? 's' : '' ?>
                                    </a>
                                    matching this query.
                                </div>
                            <?php endif; ?>

                            <?php if (! empty($synonyms_expansions)): ?>
                                <?= Synonyms::widget([
                                    'synonyms_expansions' => $synonyms_expansions ?? [],
                                    'space_url_suffix' => $space_model->url_suffix ?? null,
                                    'current_keywords' => $model->keywords ?? null,
                                    'current_params' => Yii::$app->request->get(),
                                ]) ?>
                            <?php endif; ?>

                            <?php if (! empty($results['rows'])): ?>
                                <?php if ($in_space): ?>
                                    <?= TopAnnotationsItem::widget(['space_url_suffix' => $space_model->url_suffix ?? null]) ?>
                                <?php endif; ?>

                                <?php
                                    $finderTotalCount = (int) $results['pagination']->totalCount;
                                    $finderPageSize = (int) $results['pagination']->pageSize;
                                    $finderPageCount = (int) $results['pagination']->pageCount;
                                    $finderHasMore = $finderPageCount > 1;
                                    $threshold = \app\models\AdminOptions::getValue('summarize_button_threshold') ?? 40;
                                    $aiModelLabel = SummaryUsage::currentAiModelLabel();
                                ?>
                                <div id="results_hdr" class="row finder-results-hdr">
                                    <div class="col-xs-4 text-left results-header finder-results-count-wrap">
                                        <span class="finder-results-count-label">
                                            <span id="finder-results-total"><?= Yii::$app->formatter->asDecimal($finderTotalCount, 0) ?></span> results
                                        </span>
                                        <?= $this->render('_finder_page_size', ['pageSize' => $finderPageSize]) ?>
                                    </div>

                                    <div class="col-xs-4 text-center">
                                        <?= $this->render('_finder_toolbar_actions', [
                                            'totalCount' => $finderTotalCount,
                                            'rows' => $results['rows'],
                                            'keywords' => $keywords,
                                            'threshold' => $threshold,
                                            'aiModelLabel' => $aiModelLabel,
                                            'showSummarize' => SummaryUsage::isAiAssistantEnabledForCurrentUser(),
                                        ]) ?>
                                    </div>

                                    <div class="col-xs-4 text-right finder-ordering-wrap grey-text">
                                        <?= $this->render('_finder_results_controls', [
                                            'form' => $form,
                                            'model' => $model,
                                        ]) ?>
                                    </div>
                                </div>

                                <?php if ($in_space): ?>
                                    <?php
                                        $annotation_ids = array_keys($space_model->getEnabledAnnotationMap());
                                    ?>
                                    <?php if (! empty($annotation_ids)): ?>
                                        <div id="annotation-expand-controls" class="row grey-text text-center" style="margin-bottom: 10px;">
                                            <div class="col-xs-12" style="display: flex; align-items: center; justify-content: center;">
                                                <button type="button" class="btn btn-default btn-xs grey-link" id="expand-collapse-all-annotations" onclick="toggleAllAnnotations(); return false;">
                                                    <i class="fa fa-chevron-down" aria-hidden="true" id="expand-collapse-all-icon"></i> <span id="expand-collapse-all-text">Expand all annotations</span>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <div id="results_hdr" class="row finder-results-hdr">
                                    <div class="col-xs-4 text-left results-header finder-results-count-wrap">
                                        <span class="finder-results-count-label">0 results</span>
                                        <?= $this->render('_finder_page_size', [
                                            'pageSize' => SearchForm::resolvePageSize(),
                                        ]) ?>
                                    </div>
                                    <div class="col-xs-4 text-center">
                                        <?= $this->render('_finder_toolbar_actions', [
                                            'totalCount' => 0,
                                            'rows' => [],
                                            'keywords' => $keywords,
                                            'threshold' => \app\models\AdminOptions::getValue('summarize_button_threshold') ?? 40,
                                            'aiModelLabel' => SummaryUsage::currentAiModelLabel(),
                                            'showSummarize' => SummaryUsage::isAiAssistantEnabledForCurrentUser(),
                                        ]) ?>
                                    </div>
                                    <div class="col-xs-4 text-right finder-ordering-wrap grey-text">
                                        <?= $this->render('_finder_results_controls', [
                                            'form' => $form,
                                            'model' => $model,
                                        ]) ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="finder-results-list-section">
                            <div id="loading_results">
                                <i class="fa fa-spinner fa-pulse fa-3x fa-fw" aria-hidden="true"></i>
                                <div>Loading results (it may take a couple of seconds)...</div>
                            </div>

                            <?php if (! empty($results['rows'])): ?>
                                <div id="results_tbl" class="row">
                                    <div class="col-md-12" id="finder-results-list">
                                        <?= $this->render('_finder_result_items', [
                                            'rows' => $results['rows'],
                                            'pagination' => $results['pagination'],
                                            'impact_indicators' => $impact_indicators,
                                            'space_model' => $space_model,
                                            'user_votes' => $user_votes,
                                            'own_reading_lists' => $own_reading_lists,
                                            'paper_reading_list_ids' => $paper_reading_list_ids,
                                        ]) ?>
                                    </div>
                                </div>
                                <div id="results_ftr" class="row">
                                    <div class="col-md-12 text-center">
                                        <?php if (! empty($finderHasMore)): ?>
                                            <button type="button"
                                                    id="finder-show-more"
                                                    class="btn btn-default finder-show-more-btn"
                                                    data-next-page="2"
                                                    data-page-count="<?= (int) $finderPageCount ?>"
                                                    data-page-size="<?= (int) $finderPageSize ?>"
                                                    data-total-count="<?= (int) $finderTotalCount ?>"
                                                    data-url="<?= Html::encode(Url::to(['site/ajax-finder-results'])) ?>">
                                                <span class="finder-show-more-label">Show more</span>
                                                <span class="finder-show-more-loading" style="display:none;">
                                                    <i class="fa fa-spinner fa-pulse" aria-hidden="true"></i> Loading…
                                                </span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div id="results_set">
                                    <p class="help-text" style="text-align: center;">No results found!<br/>
                                    Please check your spelling or try again with different input parameters</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        </div><!-- /.finder-results-col -->
                    </div>
                </div>
            <?php endif; ?>
            <?php ActiveForm::end(); ?>

            <a href='<?=Url::to(['site/comparison'])?>' target='_blank' id='comparison' class='btn btn-warning'></a>
            <div id='clear-comparison' onclick="clearSelected();">
                Clear all<i class="fa fa-times" aria-hidden="true"></i>
            </div>

            <?php if (! $showFinderLayout): ?>
                <div id="results_set">
                        <div class="bip-home-layout bip-animate">

                            <!-- BIP info Panel -->
                            <div class="panel panel-default bip-animate bip-info-panel">
                                <div class="panel-body">
                                BIP! Services, is a suite of services designed to support researchers and other stakeholders with scientific knowledge discovery, research assessment, and other use cases related to their everyday routines.
                                <a href="<?= Url::to(['site/about']) ?>" class="main-green">
                                    Learn more <i class="fa fa-external-link-square" aria-hidden="true"></i>
                                </a>
                                </div>
                            </div>

                            <div class="bip-main-grid">

                                <!-- Getting Started Panel -->
                                <div class="panel panel-default bip-animate bip-started">
                                    <div class="panel-body">
                                        <h3>Getting started</h3>
                                        <ul>

                                            <li>
                                                <a href="<?= Url::to(['/site/help', '#' => 'create-bip-services-account']) ?>" class="light-grey-link">
                                                    How do I create a BIP! Services account?
                                                </a>
                                            </li>
                                            <li>
                                                <a href="<?= Url::to(['/site/help', '#' => 'create-bip-scholar-academic-profile']) ?>" class="light-grey-link">
                                                    How do I create a BIP! Scholar academic profile?
                                                </a>
                                            </li>
                                            <li>
                                                <a href="<?= Url::to(['/site/indicators']) ?>" class="light-grey-link">
                                                    What indicators are used in BIP! Services?
                                                </a>
                                            </li>
                                            <li>
                                                <a href="<?= Url::to(['/site/data', '#' => 'downloads']) ?>" class="light-grey-link">
                                                    Can I download the data?
                                                </a>
                                            </li>
                                            <li>
                                                <a href="<?= Url::to(['/site/data', '#' => 'api']) ?>" class="light-grey-link">
                                                    Is there a publicly accessible API?
                                                </a>
                                            </li>
                                            <li>
                                                <a href="<?= Url::to(['/site/about', '#' => 'how-to-cite']) ?>" class="light-grey-link">
                                                    How do I cite BIP! Services?
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <!-- Right Column -->
                                <div class="bip-side-boxes bip-animate">
                                    <!-- Research Works Counter -->
                                    <div class="panel panel-default bip-counter bip-animate">
                                        <div class="panel-body text-center">
                                            <strong class="animate-indicator" id="counter-number" data-target="<?= $articlesCount ?>">0</strong><br/>
                                            Research works indexed
                                        </div>
                                    </div>

                                    <!-- Carousel -->
                                    <div class="panel panel-default bip-animate">
                                        <div class="panel-body">
                                            <div class="bip-carousel">
                                                <div class="bip-carousel-inner">
                                                    <div class="bip-carousel-item">
                                                        <?= Html::img('@web/img/bip-minimal.png', ['class' => 'bip-slide-logo']) ?>
                                                        <a href="<?= Url::to(['/scholar']) ?>" class="bip-slide-button">Scholar</a>
                                                    </div>
                                                    <div class="bip-carousel-item">
                                                        <?= Html::img('@web/img/bip-minimal.png', ['class' => 'bip-slide-logo']) ?>
                                                        <a href="<?= Url::to(['/spaces']) ?>" class="bip-slide-button">Spaces</a>
                                                    </div>
                                                    <div class="bip-carousel-item">
                                                        <?= Html::img('@web/img/bip-minimal.png', ['class' => 'bip-slide-logo']) ?>
                                                        <a href="<?= Url::to(['/library']) ?>" class="bip-slide-button">Library</a>
                                                    </div>
                                                </div>

                                                <div class="bip-dots">
                                                    <span class="dot active" data-slide="0"></span>
                                                    <span class="dot" data-slide="1"></span>
                                                    <span class="dot" data-slide="2"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                </div>
            <?php endif; ?>
</div><!-- /.site-index -->

    <?php
        Modal::begin(['headerOptions' => ['id' => 'modalHeader'],
                      'header' => '<h4 class="grey-text">Keyword matches</h4>',
                      'id' => 'modal',
                      'size' => 'modal-lg',
                       //keeps from closing modal with esc key or by clicking out of the modal.
                       // user must click cancel or X to close
                       //'clientOptions' => ['backdrop' => 'static', 'keyboard' => FALSE]
                    ]);
        echo "<div id='modalContent' class='grey-text'></div>";
        Modal::end();

        echo CustomBootstrapModal::widget(['id' => 'versions-modal']);
        echo CustomBootstrapModal::widget(['id' => 'relations-modal']);

    ?>


    <div id="top-topics-modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <span class="modal-title main-green" id="topicModalLabel" style="font-size: 1.2em;">Topic Evolution (Last 10 Years)</span>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Loading...
                </div>
            </div>
        </div>
    </div>

    <?= $this->render('_export_search_strategy_modal') ?>
    <?= $this->render('_save_results_to_library_modal', ['results' => $results, 'keywords' => $keywords]) ?>

    <?php if ($showFinderLayout && SummaryUsage::isAiAssistantEnabledForCurrentUser()): ?>
        <?= SummaryPanel::widget(['mode' => 'modal']) ?>
    <?php endif; ?>

