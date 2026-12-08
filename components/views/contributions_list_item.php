<?php

use app\components\CustomBootstrapModal;
use app\components\ResultItem;
use app\models\AdminOptions;
use app\models\Involvement;
use app\models\SummaryUsage;
use yii\bootstrap\Modal;
use yii\helpers\Html;
use yii\widgets\LinkPager;

// Register compact views CSS
$this->registerCssFile('@web/css/compact-views.css', ['depends' => [\yii\bootstrap\BootstrapAsset::className()]]);

$headingType = ! empty($element_config['heading_type']) ? $element_config['heading_type'] : Yii::$app->params['defaultElementHeadingType'];
$canShowSummaryButton = ! empty($element_config['enable_summary']) &&
    (int) $element_config['enable_summary'] === 1 &&
    ($works_num ?? 0) > 0 &&
    ! empty($papers) &&
    SummaryUsage::isAiAssistantEnabledForCurrentUser();

if ($canShowSummaryButton) {
    $threshold = AdminOptions::getValue('summarize_button_threshold') ?? 40;
    $aiModelLabel = SummaryUsage::currentAiModelLabel();
    // Use all_papers if available (for pagination support), otherwise fall back to current page papers
    $papersForSummary = ! empty($result['all_papers']) ? $result['all_papers'] : $papers;
    $paperIdsForSummary = json_encode(array_map(function ($paper) {
        return $paper['internal_id'];
    }, $papersForSummary));
}

?>

<?php if (! empty($element_config['show_header']) || ! empty($canShowSummaryButton)): ?>
    <div class="row works-list-title-row" style="display: flex; align-items: center;">
        <div class="<?= ! empty($canShowSummaryButton) ? 'col-md-8 col-xs-12' : 'col-xs-12' ?>">
            <?php if (! empty($element_config['show_header'])): ?>
                <<?= $headingType ?> style="display: inline-block;">
                    List of works
                </<?= $headingType ?>>
            <?php endif; ?>
        </div>
        <?php if (! empty($canShowSummaryButton)): ?>
            <div class="col-md-4 col-xs-12 text-right works-list-title-actions">
                <div class="bip-toolbar-actions">
                    <span class="finder-toolbar-btn-wrap bip-toolbar-btn-wrap">
                        <button
                            type="button"
                            class="btn btn-default export-search-strategy-btn finder-toolbar-expand-btn summarizeBtn"
                            aria-label="Summarize top contributions"
                            data-list-id="<?= Html::encode($list_id) ?>"
                            data-paper-ids='<?= $paperIdsForSummary ?>'
                            data-keywords=""
                            data-threshold="<?= (int) $threshold ?>"
                            data-summary-mode="modal"
                            data-profile-user-id="<?= (int) ($profile_owner_user_id ?? 0) ?>"
                            data-profile-name="<?= Html::encode((string) ($profile_owner_name ?? '')) ?>"
                            data-ai-model-label="<?= Html::encode($aiModelLabel) ?>"
                        >
                            <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                            <span class="finder-toolbar-btn-label">Summarize top contributions</span>
                        </button>
                    </span>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?= $this->render('//common/_bip_loading', [
    'id' => 'loading_results',
    'title' => 'Loading publications',
]) ?>

<div id="publications">
    <?php
    $showPager = ! empty($element_config['show_pagination']) &&
            ($works_num ?? 0) > 0 &&
            ! empty($result['pagination']);

    $hideMeta = ! empty($element_config['user_defined']) &&
        (int) $element_config['user_defined'] === 1 &&
        (int) ($result['selected_papers_num'] ?? 0) === 0;

    $rightShown = ! $hideMeta && empty($element_config['top_k']) && ($works_num ?? 0) > 0;

    ?>
    <?php
    // Header: result count | pager | sort. Layout: css/works-list-header.css (adapts to
    // the width the list gets, so the pager never breaks into two lines).
    // Sort chrome matches Finder (css/bip-search-box.css); Summarize sits by the title.
    $this->registerCssFile('@web/css/works-list-header.css');

    $showCount = ! $hideMeta && ($works_num ?? 0) > 0;

    if ($showCount) {
        $hasPager = ! empty($result['pagination']);
        $totalResults = $hasPager
            ? (int) $result['pagination']->totalCount
            : (isset($result['papers_num']) ? (int) $result['papers_num'] : count($result['papers'] ?? []));
        $pageCount = $hasPager ? (int) $result['pagination']->pageCount : 1;
        $topK = isset($element_config['top_k']) ? (int) $element_config['top_k'] : 0;
        $isUserDefined = ! empty($element_config['user_defined']) && (int) $element_config['user_defined'] === 1;
        $maxSelection = (isset($element_config['user_defined_max']) && $element_config['user_defined_max'] !== '')
            ? (int) $element_config['user_defined_max']
            : null;
    }
    ?>
    <div class="works-list-header-wrap">
        <div class="works-list-header<?= $showPager ? ' has-pager' : '' ?>">
            <div class="works-list-header-count results-header">
                <?php if (! empty($preHeaderHtml)): ?>
                    <?= $preHeaderHtml ?>
                <?php endif; ?>
                <?php if ($showCount): ?>
                    <?php if ($showPager && ! empty($element_config['top_k'])): ?>
                        <span class="works-list-count">
                            Top <?= Yii::$app->formatter->asDecimal(min($topK, $totalResults), 0) ?> results
                            sorted by <?= Html::tag('i', $orderings[$sort_field] ?? ucfirst($sort_field)) ?>
                        </span>
                    <?php else: ?>
                        <span class="works-list-count">
                            <?= Yii::$app->formatter->asDecimal($totalResults, 0) ?> results<?= ($isUserDefined && $maxSelection !== null) ? ' out of ' . Yii::$app->formatter->asDecimal($maxSelection, 0) . ' available' : '' ?>
                            <?php if ($showPager && $hasPager && $pageCount > 1): ?>
                                <span class="works-list-pages">(<?= Yii::$app->formatter->asDecimal($pageCount, 0) ?> pages)</span>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php if ($showPager): ?>
                <nav class="works-list-header-pager" aria-label="Pages of the list">
                    <?= LinkPager::widget([
                        'pagination' => $result['pagination'],
                        'maxButtonCount' => 5,
                        'options' => ['class' => 'pagination bip-link-pager'],
                    ]); ?>
                </nav>
            <?php endif; ?>

            <?php if ($rightShown): ?>
                <div class="works-list-header-sort">
                    <div class="finder-ordering-control">
                        <i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true" title="Order by"></i>
                        <?= Html::dropDownList('sort_' . $list_id, $sort_field, $orderings, [
                            'id' => 'sort-dropdown-' . $list_id,
                            'class' => 'form-control finder-ordering-select',
                            'form' => $formId,
                            'aria-label' => 'Order results by',
                            'onchange' => 'submit_scholar_form();',
                        ]) ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>


    <?php if (! empty($canShowSummaryButton)): ?>
        <?php Modal::begin([
            'id' => 'summary-modal-' . $list_id,
            'header' => '<h4 class="modal-title"><i class="fa-solid fa-wand-magic-sparkles"></i> Summary of top contributions</h4>',
            'size' => 'modal-lg',
        ]); ?>
            <div
                id="summary_panel_<?= $list_id ?>"
                class="summary_panel"
                data-list-id="<?= $list_id ?>"
            >
                <div class="grey-text">
                    <div class="summary-controls">
                        <div
                            class="regenerate-summary-box"
                            id="regenerate-summary-box-<?= $list_id ?>"
                            style="display: none;"
                            data-list-id="<?= $list_id ?>"
                        >
                            <label for="summary-count-<?= $list_id ?>" class="regenerate-label">Use top</label>
                            <input
                                type="number"
                                id="summary-count-<?= $list_id ?>"
                                class="regenerate-input summary-count-input"
                                data-list-id="<?= $list_id ?>"
                            />
                            <label for="summary-count-<?= $list_id ?>" class="regenerate-label">results.</label>
                            <span
                                role="button"
                                data-toggle="popover"
                                data-placement="auto"
                                title="AI Summary"
                                data-content="<p>The summary format will change based on the selected number of papers:</p>
                                <ul>
                                    <li>1-5 papers: Produces a concise overview.</li>
                                    <li>6-20 papers: Creates a more detailed, literature review-style summary.</li>
                                </ul>"
                                style="cursor: pointer;"
                            >
                                <small><i class="fa fa-info-circle light-grey-link" aria-hidden="true"></i></small>
                            </span>

                            <button
                                class="btn btn-sm btn-custom-color regenerate-button regenerate-summary-btn"
                                data-list-id="<?= $list_id ?>"
                            >
                                Summarize
                            </button>
                        </div>
                        <div
                            class="text-right copy-summary-wrapper"
                            id="copy-summary-wrapper-<?= $list_id ?>"
                            style="display: none;"
                            data-list-id="<?= $list_id ?>"
                        >
                            <a
                                class="btn btn-default btn-xs fs-inherit grey-link copy-summary-btn"
                                role="button"
                                data-toggle="tooltip"
                                data-list-id="<?= $list_id ?>"
                            >
                                <i class="fa fa-copy" aria-hidden="true"></i> Copy to clipboard
                            </a>
                        </div>
                    </div>

                    <?= $this->render('//common/_bip_loading', [
                        'id' => 'summaryLoading-' . $list_id,
                        'extraClass' => 'summary-loading-centered summaryLoading',
                        'title' => 'Generating summary',
                        'subtitle' => false,
                        'compact' => true,
                        'hidden' => true,
                    ]) ?>

                    <div
                        class="summaryText"
                        id="summaryText-<?= $list_id ?>"
                        style="text-align: justify; display: none;"
                        data-list-id="<?= $list_id ?>"
                    ></div>
                    <div
                        class="summary-usage-info summaryUsageInfo"
                        id="summary-usage-info-<?= $list_id ?>"
                        data-list-id="<?= $list_id ?>"
                    ></div>
                </div>
            </div>
        <?php Modal::end(); ?>
    <?php endif; ?>

        <?php if ($works_num > 0): ?>
            <div id='results_tbl' class='row'>
                <div class="col-xs-12">
                    <?php
                    try {
                        foreach ($papers as $paper) {
                            echo ResultItem::widget([
                                'impact_indicators' => $impact_indicators,
                                'internal_id' => $paper['internal_id'],
                                'contribution_list_id' => $list_id,
                                'edit_perm' => $edit_perm,
                                'doi' => $paper['doi'],
                                'dois_num' => $paper['dois_num'],
                                'openaire_id' => $paper['openaire_id'],
                                'title' => $paper['title'],
                                'authors' => $paper['authors'],
                                'journal' => $paper['journal'],
                                'year' => $paper['year'],
                                'concepts' => $paper['concepts'],
                                'relations' => $paper['relations'],
                                'has_dataset' => $paper['has_dataset'] ?? false,
                                'has_software' => $paper['has_software'] ?? false,
                                'tags' => $paper['tags'],
                                'involvements' => Involvement::getInvolvementFieldsByWorkType($paper['type']),
                                'involved' => $paper['involvement'],
                                'pop_score' => $paper['attrank'],
                                'inf_score' => $paper['pagerank'],
                                'imp_score' => $paper['3y_cc'],
                                'cc_score' => $paper['citation_count'],
                                'pop_class' => $paper['pop_class'],
                                'inf_class' => $paper['inf_class'],
                                'imp_class' => $paper['imp_class'],
                                'cc_class' => $paper['cc_class'],
                                'is_oa' => $paper['is_oa'],
                                'type' => $paper['type'],
                                'software_metadata' => $paper['software_metadata'] ?? null,
                                'apicuron_pr_count' => $paper['apicuron_pr_count'] ?? null,
                                'apicuron_prs' => $paper['apicuron_prs'] ?? null,
                                'apicuron_resource_id' => $paper['apicuron_resource_id'] ?? null,
                                'view_mode' => $element_config['compact_view'] ?? 'full',
                                'show' => [
                                    'concepts' => true,
                                    'relations' => true,
                                    'tags' => false,
                                    'involvement' => true,
                                ],
                                'profile_owner_user_id' => $profile_owner_user_id ?? null,
                            ]);
                        }
                    } catch (\Throwable $e) {
                        var_dump('Error inside ResultItem', $e->getMessage());
                        exit;
                    }
                    ?>
                </div>
            </div>
        <?php endif; ?>
</div>
<?= CustomBootstrapModal::widget(['id' => 'versions-modal']) ?>
<?= CustomBootstrapModal::widget(['id' => 'relations-modal']) ?>

<?php
$this->registerCssFile('@web/css/apicuron-prs-popover.css', ['depends' => [\yii\bootstrap\BootstrapAsset::className()]]);
?>
    
<?php if (! empty($noWorksMessage)): ?>
    <?= $noWorksMessage ?>
<?php elseif ($works_num === 0): ?>
    <div class="alert alert-warning text-center" role="alert">
        No research products of this type were found in the public works of the respective ORCID profile.
    </div>
<?php endif; ?>

<?php /* Missing works are now rendered once, at the bottom of the profile (see views/scholar/_missing_works.php). */ ?>
