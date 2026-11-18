<?php

/**
 * BIP! Scholar profile search: laid out like the Finder results page
 * (logo top left, search box above the results; css/finder-facets.css), with the
 * profile button in the sidebar. Styles: css/scholar-search.css.
 *
 * @var yii\web\View $this
 * @var app\models\ScholarSearchForm $search_model
 * @var array|null $results ['rows' => Researcher[], 'pagination' => Pagination]
 */

use app\components\ResearcherResultItem;
use app\models\Researcher;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
use yii\widgets\LinkPager;

$this->title = 'BIP! Scholar - Search profiles';

$this->registerCssFile('@web/css/library-sidebar-toggle.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/finder-facets.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/works-list-header.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/scholar-search.css', ['depends' => [\app\assets\AppAsset::class]]);

$hasResults = ! empty($results['rows']);
$keywords = (string) $search_model->keywords;
$researcher = Yii::$app->user->isGuest ? null : Researcher::findOne(['user_id' => Yii::$app->user->id]);
$pagerOptions = [
    'maxButtonCount' => 5,
    'firstPageLabel' => '<i class="fa-solid fa-backward-fast" aria-hidden="true"></i>',
    'lastPageLabel' => '<i class="fa-solid fa-forward-fast" aria-hidden="true"></i>',
    'options' => ['class' => 'pagination bip-link-pager'],
];
?>

<div class="site-index scholar-search-page">
    <?php $form = ActiveForm::begin(['id' => 'search-form', 'method' => 'GET', 'action' => Url::to(['scholar/search'])]); ?>

    <div id="finder" class="container-fluid finder-has-sidebar">
        <div class="finder-layout-row">
            <div class="finder-sidebar-col">
                <?= $this->render('/site/_sidebar_brand', [
                    'service' => 'Scholar',
                    'extraClass' => 'finder-vt-brand',
                    'url' => ['scholar/index'],
                ]) ?>

                <div class="finder-sidebar-filters sidebar">
                    <div class="scholar-search-side-panel">
                        <p class="scholar-search-side-text">
                            <?php if (isset($researcher->orcid)): ?>
                                Go to your own BIP! Scholar profile.
                            <?php else: ?>
                                Create your own profile from your ORCiD record.
                            <?php endif; ?>
                        </p>
                        <?= $this->render('_profile_cta', ['researcher' => $researcher, 'class' => 'scholar-search-profile-btn']) ?>
                    </div>
                </div>
            </div>

            <div class="finder-results-col">
                <div class="finder-results-search finder-vt-search">
                    <div class="search-input-wrapper bip-search-box">
                        <div class="has-search">
                            <?= $form->field($search_model, 'keywords', [
                                'template' => "{input}<span class='glyphicon glyphicon-search form-control-feedback' aria-hidden='true'></span>{error}",
                                'options' => ['class' => 'form-group has-feedback'],
                            ])->input('search', [
                                'autofocus' => ! $hasResults,
                                'aria-label' => 'Search',
                                'placeholder' => 'Search scholar profiles using name or ORCiD',
                                'class' => 'search-box form-control',
                                'autocomplete' => 'off',
                            ]) ?>
                            <!-- class sr-only instead of hidden because of Safari browser -->
                            <input type="submit" class="sr-only" hidefocus="true" tabindex="-1">
                        </div>
                    </div>
                </div>

                <div class="finder-results-meta">
                    <div id="loading_results">
                        <i class="fa fa-spinner fa-pulse fa-3x fa-fw" aria-hidden="true"></i> <br/><br/>
                        Loading results (it may take a couple of seconds)...
                    </div>

                    <?php if ($hasResults): ?>
                        <div class="works-list-header-wrap">
                            <div class="works-list-header has-pager">
                                <div class="works-list-header-count results-header">
                                    <span class="works-list-count">
                                        <?= Yii::$app->formatter->asDecimal($results['pagination']->totalCount, 0) ?> profiles
                                        <?php if ($results['pagination']->pageCount > 1): ?>
                                            <span class="works-list-pages">(<?= Yii::$app->formatter->asDecimal($results['pagination']->pageCount, 0) ?> pages)</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <nav class="works-list-header-pager" aria-label="Pages of results">
                                    <?= LinkPager::widget(['pagination' => $results['pagination']] + $pagerOptions) ?>
                                </nav>
                                <div class="works-list-header-sort">
                                    <label for="scholarsearchform-ordering" title="Order by">
                                        <i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i>
                                        <span class="sr-only">Order by</span>
                                    </label>
                                    <?= Html::activeDropDownList($search_model, 'ordering', ['name' => 'Name (alphabetically)'], [
                                        'onchange' => '$(this).closest(\'form\').submit()',
                                        'class' => 'form-control finder-ordering-select',
                                    ]) ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="finder-results-list-section">
                    <?php if ($hasResults): ?>
                        <div id="results_tbl" class="scholar-search-results">
                            <?php foreach ($results['rows'] as $result): ?>
                                <?= ResearcherResultItem::widget([
                                    'id' => $result->id,
                                    'orcid' => $result->orcid,
                                    'name' => $result->name,
                                ]) ?>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($results['pagination']->pageCount > 1): ?>
                            <div id="results_ftr" class="text-center">
                                <?= LinkPager::widget(['pagination' => $results['pagination']] + $pagerOptions) ?>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($keywords !== ''): ?>
                        <div class="scholar-search-empty">
                            <p><strong>No profiles found for “<?= Html::encode($keywords) ?>”.</strong></p>
                            <p class="grey-text">Check the spelling, or search by ORCiD (e.g. 0000-0002-1825-0097). Only public profiles can be found.</p>
                        </div>
                    <?php else: ?>
                        <div class="scholar-search-empty">
                            <p class="grey-text">Search the open BIP! Scholar profiles by name or ORCiD.</p>
                            <p class="grey-text"><small>More details about BIP! Scholar can be found in our publication:</small></p>
                            <div class="panel panel-default text-left">
                                <div class="panel-body">
                                    T. Vergoulis, S. Chatzopoulos, K. Vichos, I. Kanellos, A. Mannocci, N. Manola, P. Manghi: <b>BIP! Scholar: A Service to Facilitate Fair Researcher Assessment.</b> <i>Joint Conference on Digital Libraries (JCDL)</i>, 2022
                                </div>
                            </div>
                            <p class="grey-text"><small>We kindly ask that any published research that makes use of BIP! Scholar or its data cites the paper above.</small></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>
</div>
