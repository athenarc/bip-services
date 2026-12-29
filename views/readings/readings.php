<?php

use app\components\CustomBootstrapModal;
use app\components\ResultItem;
use app\components\SummaryFormatter;
use app\models\Involvement;
use yii\bootstrap\Modal;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;
use yii\widgets\LinkPager;

$this->title = 'BIP! Services - My Library';

// Atom feed (only for public reading lists): URL used by the feed icon and for browser/reader autodiscovery
$readingListFeedUrl = null;
if (isset($current_reading_list)) {
    $readingListFeedUrl = Url::to(['/library/feed/' . (int) $current_reading_list->id], true);
    if (! empty($current_reading_list->is_public)) {
        $this->registerLinkTag([
            'rel' => 'alternate',
            'type' => 'application/atom+xml',
            'title' => $current_reading_list->title . ' (Atom feed)',
            'href' => $readingListFeedUrl,
        ]);
    }
}

$this->registerJsFile('@web/js/third-party/chartjs/chart_v4.2.0.js', ['position' => View::POS_HEAD, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/third-party/chartjs/chart_labels_v2.2.0.js', ['position' => View::POS_HEAD, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/chartjs_radar.js', ['position' => View::POS_HEAD, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/third-party/bootstrap-tagsinput/bootstrap-tagsinput.min.js', ['position' => View::POS_END]);
$this->registerJsFile('@web/js/third-party/tinymce_8.5.1/tinymce.min.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/comparison.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/reading-status.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/favoriteTags.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/tinymceModal.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/scholar-readings.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('https://code.jquery.com/ui/1.12.1/jquery-ui.min.js', ['depends' => ['yii\web\JqueryAsset']]);
$this->registerJsFile('https://cdnjs.cloudflare.com/ajax/libs/jqueryui-touch-punch/0.2.3/jquery.ui.touch-punch.min.js', ['depends' => ['yii\web\JqueryAsset']]);
$this->registerJsFile('@web/js/third-party/sortablejs/Sortable.min.js', ['position' => View::POS_END]);
$this->registerJsFile('@web/js/fixed-sidebar.js', ['depends' => [\yii\web\JqueryAsset::class]]);
$this->registerJsFile('@web/js/readings.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/reading-list-papers.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/reading-list-sharing.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/scholarInvolvement.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJs('window.bipScholarFacetConfig = ' . json_encode(['softwareRoleIds' => array_map('strval', array_keys(\Yii::$app->params['involvement_fields']['software'] ?? []))]) . ';', View::POS_END);

$this->registerCssFile('@web/css/tags.css');
$this->registerCssFile('@web/css/reading-status.css');
$this->registerCssFile('@web/css/readings.css');
$this->registerCssFile('@web/css/sidebar-facets.css');
$this->registerCssFile('@web/css/scholar-profile.css');
$this->registerCssFile('@web/css/on-off-switch.css');
$this->registerCssFile('@web/css/fixed-sidebar.css');
$this->registerCssFile('@web/css/library-sidebar-toggle.css');
$this->registerCssFile('@web/css/search-strategy-export.css', ['depends' => [\app\assets\AppAsset::className()]]);
$this->registerJsFile('@web/js/searchStrategyExporter.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
// Collapsible side panels. Loaded in <head> so the saved collapsed/expanded state is applied before first paint.
$this->registerJsFile('@web/js/library-sidebar-toggle.js', [
    'position' => View::POS_HEAD,
    'data-lists' => (! Yii::$app->user->isGuest) ? '1' : '0',
    'data-filters' => ! empty($result['facets']) ? '1' : '0',
]);
$this->registerCssFile('@web/css/radarChart.css');

$papers_num = $result['papers_num'];
$papers = $result['papers'];
$summaryThreshold = \app\models\AdminOptions::getValue('summarize_button_threshold') ?? 40;
$paperIdsForSummary = json_encode(array_map(function ($p) { return $p['internal_id']; }, $papers));
$facetPreviewLimit = 10;
$readingListSaveDisabledTitle = '';
$canShowReadingListsSidebar = ! Yii::$app->user->isGuest;
$own_reading_lists = $own_reading_lists ?? [];
$paper_reading_list_ids = $paper_reading_list_ids ?? [];
$saved_reading_lists_others = $saved_reading_lists_others ?? [];
$reading_list_save_counts_by_others = $reading_list_save_counts_by_others ?? [];
$reading_list_owner_labels = $reading_list_owner_labels ?? [];
$current_reading_list_owner_label = $current_reading_list_owner_label ?? null;
$hasOwnReadingLists = ! empty($own_reading_lists);
$hasSavedOthersReadingLists = ! empty($saved_reading_lists_others);
$can_save_current_list = ! empty($can_save_current_list);
$is_reordering = ! empty($is_reordering);
$is_compact_reorder = ! empty($is_compact_reorder);
$editable_reading_lists = $editable_reading_lists ?? $own_reading_lists;
$reading_list_share_counts = $reading_list_share_counts ?? [];
$reading_list_member_roles = $reading_list_member_roles ?? [];
$pending_invitation_info = $pending_invitation_info ?? [];
$viewer_role = $viewer_role ?? null;
$is_list_owner = ! empty($is_list_owner);
$is_list_member = ! empty($is_list_member);
$can_edit_list = ! empty($can_edit_list);
$can_manage_sharing = ! empty($can_manage_sharing);
$can_delete_list = ! empty($can_delete_list);
$can_duplicate_list = ! empty($can_duplicate_list);
$can_edit_list_notes = ! empty($can_edit_list_notes);
$show_list_notes = ! empty($show_list_notes);
$list_notes = $list_notes ?? [];
$viewer_private_notes = $viewer_private_notes ?? [];
$pending_invitation = $pending_invitation ?? null;
$contents_locked = ! empty($contents_locked);
$libraryResultCount = (int) ($result['pagination']->totalCount ?? $papers_num);
$hasActiveLibraryFilters = ! empty($selected_topics) ||
    ! empty($selected_tags) ||
    ! empty($selected_rd_status) ||
    ! empty($selected_accesses) ||
    ! empty($selected_types);
$activeLibraryFilterCount = array_sum(array_map(
    function ($selected) { return is_array($selected) ? count($selected) : 0; },
    [$selected_topics ?? null, $selected_tags ?? null, $selected_rd_status ?? null, $selected_accesses ?? null, $selected_types ?? null]
));
$libraryListsContextLabel = isset($current_reading_list) ? (string) $current_reading_list->title : 'All bookmarks';
$showCreateListFromFiltersBtn = $edit_perm && ! isset($current_reading_list);
$canCreateListFromFilters = $showCreateListFromFiltersBtn &&
    $hasActiveLibraryFilters &&
    $libraryResultCount > 0;

if ($canCreateListFromFilters) {
    $createListFromFiltersTitle = 'Create a new list containing the '
        . Yii::$app->formatter->asDecimal($libraryResultCount, 0)
        . ' filtered paper' . ($libraryResultCount === 1 ? '' : 's');
} elseif (! $hasActiveLibraryFilters) {
    $createListFromFiltersTitle = 'Apply filters to enable creating a list from matching papers';
} else {
    $createListFromFiltersTitle = 'No papers match the current filters';
}
$renderFacetSection = static function (
    string $field,
    string $title,
    string $iconClass,
    array $facetData,
    array $selectedValues,
    ?string $popoverHtml = null,
    ?string $vizModalTarget = null,
    ?string $vizBtnId = null,
    int $previewLimit = 6
): string {
    $options = $facetData['options'] ?? [];
    $counts = $facetData['counts'] ?? [];
    $totalOptions = count($options);

    $prefixMap = [
        'topics' => 'topic',
        'tags' => 'tag',
        'rd_status' => 'rd_status',
        'accesses' => 'access',
        'types' => 'type',
    ];
    $prefix = $prefixMap[$field] ?? $field;

    $hasSelection = ! empty($selectedValues);
    $clearBtn = $hasSelection
        ? ' <button type="button" class="btn btn-xs facet-clear-btn" onclick="clearFacet(\'' . Html::encode($field) . '[]\')" title="Clear filter">clear <i role="button" class="fa-solid fa-xmark"></i></button>'
        : '';

    $vizBtn = '';
    if ($vizModalTarget !== null && ! empty($counts)) {
        $idAttr = $vizBtnId ? ' id="' . Html::encode($vizBtnId) . '"' : '';
        $vizBtn = ' <i' . $idAttr . ' class="fa-solid fa-chart-pie main-green viz-btn" role="button" tabindex="0" title="Show ' . Html::encode(strtolower($title)) . ' chart" aria-label="Show ' . Html::encode(strtolower($title)) . ' chart" data-toggle="modal" data-target="' . Html::encode($vizModalTarget) . '"></i>';
    }

    $popoverBtn = '';
    if ($popoverHtml !== null) {
        $popoverBtn = ' <span role="button" data-toggle="popover" data-placement="auto" title="<b>' . Html::encode($title) . '</b>" data-content="' . Html::encode($popoverHtml) . '"><i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i></span>';
    }

    $html = '<div class="facet-row facet-row-' . Html::encode($field) . '">';
    $html .= '<div class="facet-header">';
    $html .= '<span class="facet-header-title"><i class="' . Html::encode($iconClass) . ' main-icon" aria-hidden="true"></i> <strong>' . Html::encode($title) . '</strong>' . $popoverBtn . $vizBtn . '</span>';
    $html .= $clearBtn;
    $html .= '</div>';

    $containerId = $prefix . '-facet-items';
    $html .= '<div id="' . Html::encode($containerId) . '" class="facet-items-list">';

    if ($totalOptions === 0 || empty($counts)) {
        $html .= '<span class="empty-facet-msg text-muted">-</span>';
    } else {
        $index = 0;
        foreach ($options as $val => $opt) {
            $valueStr = (string) $val;
            $displayLabel = is_array($opt) ? ($opt['name'] ?? $valueStr) : (string) $opt;
            $count = (int) ($counts[$valueStr] ?? 0);
            $isChecked = in_array($valueStr, array_map('strval', $selectedValues), true);
            $disabledAttr = $isChecked ? '' : 'disabled="disabled"';
            $hiddenClass = ($index >= $previewLimit && ! $isChecked) ? ' facet-item-hidden' : '';

            $itemId = $prefix . '-' . Html::encode($valueStr);
            $inputId = $itemId . '-i';

            $btnClass = $isChecked ? 'btn-success is-checked' : 'btn-default';
            $checkedAttr = $isChecked ? 'checked="checked"' : '';

            $html .= '<div id="' . $itemId . '" class="facet-item ' . $btnClass . $hiddenClass . '" role="button" tabindex="0" data-facet="' . Html::encode($field) . '" aria-pressed="' . ($isChecked ? 'true' : 'false') . '">';
            $html .= '<div class="facet-checkbox-col">';
            $html .= '<input type="checkbox" class="facet-checkbox" ' . $checkedAttr . ' tabindex="-1" aria-hidden="true" />';
            $html .= '<input id="' . $inputId . '" name="' . Html::encode($field) . '[]" value="' . Html::encode($valueStr) . '" type="hidden" ' . $disabledAttr . ' />';
            $html .= '</div>';
            $html .= '<div class="facet-item-content">';
            $html .= '<span class="facet-item-label">' . Html::encode($displayLabel) . '</span>';
            $html .= '<span class="facet-item-count">' . $count . '</span>';
            $html .= '</div>';
            $html .= '</div>';

            $index++;
        }
    }
    $html .= '</div>';

    if ($totalOptions > $previewLimit) {
        $html .= '<div class="facet-toggle-row">';
        $html .= '<button type="button" class="btn btn-link btn-xs js-facet-see-more facet-see-more-link green-bip" aria-expanded="false" data-facet-name="' . Html::encode(strtolower($title)) . '">Show all ' . Html::encode(strtolower($title)) . '</button>';
        $html .= '</div>';
    }

    $html .= '</div>';

    return $html;
};

?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.8.1/css/bootstrap-select.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.8.1/js/bootstrap-select.js"></script>

<!-- Latest compiled and minified CSS -->
<!-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css"> -->

<!-- Latest compiled and minified JavaScript -->
<!-- <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script> -->

<!-- Comparison bar -->
<span class="jumbotron">
    <a href='<?=Url::to(['site/comparison'])?>' target='_blank' id='comparison' class='btn btn-warning'></a>
    <div id='clear-comparison'  onclick="clearSelected();">
        Clear all
        <i class="fa fa-times" aria-hidden="true"></i>
    </div>
</span>

<div id="readings" class="container-fluid">
    <?php if ($flashError = Yii::$app->session->getFlash('error')): ?>
        <div class="alert alert-danger"><?= Html::encode($flashError) ?></div>
    <?php endif; ?>
    <div class="row readings-layout-row">
        <?php if ($canShowReadingListsSidebar || ! empty($result['facets'])): ?>
            <div class="col-md-3 readings-sidebar-col sidebar">
                <?= $this->render('/site/_sidebar_brand', ['service' => 'Library']) ?>
                <?php if ($canShowReadingListsSidebar): ?>
                    <div id="toc-panel" class="library-panel">
                        <div class="library-panel-header">
                            <button type="button"
                                    class="library-panel-toggle"
                                    data-library-panel="lists"
                                    data-library-label="bookmarks and lists"
                                    aria-controls="toc-panel-body"
                                    aria-expanded="true">
                                <i class="fa-solid fa-bookmark library-panel-icon" aria-hidden="true"></i>
                                <span class="library-panel-title">Bookmarks &amp; lists</span>
                                <span class="library-panel-context" title="<?= Html::encode($libraryListsContextLabel) ?>"><?= Html::encode($libraryListsContextLabel) ?></span>
                                <i class="fa-solid fa-chevron-down library-panel-chevron" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="sidebar-body" id="toc-panel-body">
                            <?php $isAllBookmarksActive = ! isset($current_reading_list); ?>
                            <h5 class="toc-heading reading-lists-main-heading <?= $isAllBookmarksActive ? 'is-active' : '' ?>">
                                <a class="toc-link <?= $isAllBookmarksActive ? 'green-bip' : '' ?>" href="<?= Url::to(['/library/list']) ?>"><strong>All bookmarks</strong></a>
                                <span role="button" data-toggle="popover" data-placement="auto" title="<b>All bookmarks</b>" data-content="<div><span class='green-bip'></span> Your complete bookmark collection — filter and organise from here.</div>">
                                    <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                                </span>
                            </h5>
                            <h5 class="toc-heading reading-lists-toc-heading-row">
                                <span class="green-bip">
                                    My lists
                                    <span role="button" data-toggle="popover" data-placement="auto" title="<b>My lists</b>" data-content="<div><span class='green-bip'></span> Your personal reading lists.</div>">
                                        <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                                    </span>
                                </span>
                                <span role="button"
                                      class="grey-link reading-lists-new-list-btn"
                                      data-toggle="modal"
                                      data-target="#new-reading-list-modal"
                                      data-mode="create"
                                      title="Create new reading list">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                    New list
                                </span>
                            </h5>

                            <?php if ($hasOwnReadingLists): ?>
                                <ul class="reading-lists-nav-ul js-reading-lists-sortable" data-order-scope="own">
                                    <?= $this->render('_reading_list_nav_items', [
                                        'reading_lists' => $own_reading_lists,
                                        'saved_reading_list_ids' => $saved_reading_list_ids,
                                        'reading_list_save_counts_by_others' => $reading_list_save_counts_by_others,
                                        'reading_list_share_counts' => $reading_list_share_counts,
                                        'reading_list_owner_labels' => $reading_list_owner_labels ?? [],
                                        'current_reading_list' => $current_reading_list ?? null,
                                        'show_drag_handle' => true,
                                    ]) ?>
                                </ul>
                            <?php else: ?>
                                <ul class="reading-lists-nav-ul">
                                    <li class="toc-item empty-reading-lists">
                                        <em>No lists yet.</em>
                                    </li>
                                </ul>
                            <?php endif; ?>

                            <h5 class="toc-heading reading-lists-toc-heading-row reading-lists-public-section-heading">
                                <span class="green-bip">
                                    Saved lists
                                    <span role="button" data-toggle="popover" data-placement="auto" title="<b>Saved lists</b>" data-content="<div><span class='green-bip'></span> Public lists from other researchers that you've saved, and lists shared with you. Invitations to shared lists appear here highlighted until you accept or reject them.</div>">
                                        <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                                    </span>
                                </span>
                            </h5>

                            <?php if ($hasSavedOthersReadingLists): ?>
                                <ul class="reading-lists-nav-ul js-reading-lists-sortable" data-order-scope="linked">
                                    <?= $this->render('_reading_list_nav_items', [
                                        'reading_lists' => $saved_reading_lists_others,
                                        'saved_reading_list_ids' => $saved_reading_list_ids,
                                        'reading_list_member_roles' => $reading_list_member_roles,
                                        'pending_invitation_info' => $pending_invitation_info,
                                        'reading_list_owner_labels' => $reading_list_owner_labels ?? [],
                                        'current_reading_list' => $current_reading_list ?? null,
                                        'show_drag_handle' => true,
                                    ]) ?>
                                </ul>
                            <?php else: ?>
                                <ul class="reading-lists-nav-ul">
                                    <li class="toc-item empty-reading-lists">
                                        <em>No saved lists yet.</em>
                                    </li>
                                </ul>
                            <?php endif; ?>

                            <?php if ($can_save_current_list && isset($current_reading_list)): ?>
                                <?= $this->render('_reading_list_nav_pending_add', [
                                    'current_reading_list' => $current_reading_list,
                                    'current_reading_list_owner_label' => $current_reading_list_owner_label,
                                    'renderFacetSection' => $renderFacetSection,
                                ]) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (! empty($result['facets'])): ?>
                    <div id="readings-facets-panel" class="readings-facets-panel library-panel">
                        <div class="facets-panel-header library-panel-header">
                            <h5 class="facets-panel-title">
                                <button type="button"
                                        class="library-panel-toggle"
                                        data-library-panel="filters"
                                        data-library-label="filters"
                                        aria-controls="readings-facets-panel-body"
                                        aria-expanded="true">
                                    <i class="fa-solid fa-filter main-icon library-panel-icon" aria-hidden="true"></i>
                                    <span class="library-panel-title">Filters</span>
                                    <?php if ($activeLibraryFilterCount > 0): ?>
                                        <span class="library-panel-badge" title="<?= (int) $activeLibraryFilterCount ?> active filter(s)"><?= (int) $activeLibraryFilterCount ?></span>
                                    <?php endif; ?>
                                    <i class="fa-solid fa-chevron-down library-panel-chevron" aria-hidden="true"></i>
                                </button>
                            </h5>
                            <?php if ($hasActiveLibraryFilters): ?>
                                <button type="button"
                                        id="clear-all-facets-btn"
                                        class="btn btn-xs facets-clear-all-btn"
                                        onclick="clearAllReadingsFacets();"
                                        title="Clear all active filters">
                                    Clear all <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="library-panel-body" id="readings-facets-panel-body">
                        <?php ActiveForm::begin([
                            'id' => 'scholar-form',
                            'method' => 'get',
                            'action' => isset($current_reading_list)
                                ? Url::to(['/library/list/' . $current_reading_list->id])
                                : Url::to(['/library/list']),
                            'options' => ['data-selected_list_id' => isset($current_reading_list) ? $current_reading_list->id : '']
                        ]); ?>
                            <input id='fct_field' name='fct_field' value='' type='hidden'/>
                            <input type="hidden" name="sort" id="scholar-form-sort-input" value="<?= Html::encode($sort_field) ?>"/>

                            <?= $renderFacetSection(
                                'topics',
                                'Topics',
                                'fa-solid fa-atom',
                                $result['facets']['topics'] ?? [],
                                $selected_topics ?? [],
                                "<div><span class='green-bip'></span> Topics are the research themes that works are about. In particular, we use OpenAlex Topics, i.e., the fourth and most specific level of the OpenAlex topic hierarchy (domain, field, subfield, topic). <a target='_blank' class='green-bip' href='https://docs.openalex.org/api-entities/topics'><br/>see more <i class='fa fa-external-link-square' aria-hidden='true'></i></a></div>",
                                '#topics-stats-modal',
                                'viz-topics',
                                $facetPreviewLimit
                            ) ?>

                            <?= $renderFacetSection(
                                'tags',
                                'User-defined tags',
                                'fa fa-tags',
                                $result['facets']['tags'] ?? [],
                                $selected_tags ?? [],
                                "<div><span class='green-bip'></span> User-defined tags are labels assigned to papers by the end-user.</div>",
                                '#tags-stats-modal',
                                'viz-tags',
                                $facetPreviewLimit
                            ) ?>

                            <?php if ($edit_perm): ?>
                                <?= $renderFacetSection(
                                    'rd_status',
                                    'Reading status',
                                    'fas fa-glasses',
                                    $result['facets']['rd_status'] ?? [],
                                    $selected_rd_status ?? [],
                                    null,
                                    '#rd-status-stats-modal',
                                    'viz-rd-status',
                                    $facetPreviewLimit
                                ) ?>
                            <?php endif; ?>

                            <?= $renderFacetSection(
                                'accesses',
                                'Availability',
                                'fas fa-lock-open',
                                $result['facets']['accesses'] ?? [],
                                $selected_accesses ?? [],
                                null,
                                null,
                                null,
                                $facetPreviewLimit
                            ) ?>

                            <?= $renderFacetSection(
                                'types',
                                'Work type',
                                'fas fa-cube',
                                $result['facets']['types'] ?? [],
                                $selected_types ?? [],
                                null,
                                null,
                                null,
                                $facetPreviewLimit
                            ) ?>
                        <?php ActiveForm::end(); ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="readings-main-col main-content">
            <?php if (isset($current_reading_list)): ?>
                <div class="row readings-page-heading reading-list-has-cover">
                    <div class="col-xs-12">
                        <div class="reading-list-cover-banner" style="background-image: url('<?= Url::to('@web/img/covers/' . Html::encode($current_reading_list->getCoverImage())) ?>');"></div>
                        <div class="reading-list-header-card">
                            <h1 class="readings-title-row">
                                <span class="readings-title-main">
                                    <span class="readings-title-text">
                                        <?= Html::encode($current_reading_list->title) ?>
                                    </span>
                                    <?php if (! $edit_perm && $current_reading_list_owner_label !== null): ?>
                                        <small class="readings-title-action readings-title-byline grey-text">
                                            by <?= Html::encode($current_reading_list_owner_label) ?>
                                        </small>
                                    <?php endif; ?>
                                </span>
                                <?php if ($pending_invitation !== null): ?>
                                    <div class="readings-title-right">
                                        <small class="readings-title-action reading-list-invite-actions">
                                            <?= $this->render('_reading_list_invite_forms', [
                                                'reading_list_id' => (int) $current_reading_list->id,
                                                'show_labels' => true,
                                            ]) ?>
                                        </small>
                                    </div>
                                <?php endif; ?>
                                <input id='current_reading_list_id' name='current_reading_list_id' value='<?= $current_reading_list->id ?>' type='hidden'/>
                            </h1>
                            <?php if ($contents_locked): ?>
                                <div class="alert alert-info reading-list-invite-alert" role="status">
                                    <i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i>
                                    <strong><?= Html::encode($reading_list_owner_labels[(int) $pending_invitation->invited_by_user_id] ?? '') ?></strong>
                                    invited you to this list as
                                    <strong><?= Html::encode(\app\models\ReadingListShare::roleLabel($pending_invitation->role)) ?></strong>.
                                    Accept the invitation to see its contents.
                                </div>
                            <?php else: ?>
                            <div class="bip-toolbar-actions reading-list-header-actions">
                            <?php
                                // Shared by Edit / Duplicate modal openers
                                $readingListModalDataAttrs = Html::renderTagAttributes([
                                    'data-reading-list-title' => $current_reading_list->title ?? '',
                                    'data-reading-list-description' => $current_reading_list->description ?? '',
                                    'data-reading-list-slug' => $current_reading_list->slug ?? '',
                                    'data-reading-list-cover' => $current_reading_list->getCoverImage(),
                                    'data-reading-list-default-sort' => $current_reading_list->default_sort ?: 'year',
                                    'data-reading-list-page-size' => (int) $current_reading_list->getEffectivePageSize(),
                                ]);
                            ?>
                            <?php if ($viewer_role !== null): ?>
                                <?php
                                    $roleBadgeLabel = \app\models\ReadingListShare::roleLabel($viewer_role);
                                    $roleBadgeTitle = \app\models\ReadingListShare::roleDescription($viewer_role);
                                ?>
                                <span class="bip-toolbar-btn-wrap reading-list-toolbar-role-wrap">
                                    <span class="reading-list-toolbar-role"
                                          title="<?= Html::encode($roleBadgeTitle) ?>"
                                          aria-label="<?= Html::encode($roleBadgeLabel . ': ' . $roleBadgeTitle) ?>">
                                        <i class="fa-solid <?= \app\models\ReadingListShare::roleIcon($viewer_role) ?>" aria-hidden="true"></i>
                                        <span class="reading-list-toolbar-role-label"><?= Html::encode($roleBadgeLabel) ?></span>
                                    </span>
                                </span>
                            <?php endif; ?>
                            <?php if ($can_edit_list) : ?>
                                <?php
                                    $isListPublic = ! empty($current_reading_list->is_public);
                                    $lockIconClass = $isListPublic ? 'fa-lock-open' : 'fa-lock';
                                    $lockTitle = $isListPublic
                                        ? 'This reading list is publicly visible (Click to make private)'
                                        : 'This reading list is private: only you and the members it is shared with can see it (Click to make public)';
                                    $lockLabel = $isListPublic ? 'Make private' : 'Make public';
                                    $lockStateClass = $isListPublic ? 'is-public' : 'is-private';
                                    $reorderActive = ! empty($is_reordering);
                                    $reorderLabel = $reorderActive ? 'Cancel reordering' : 'Reorder papers';
                                ?>
                                <span class="bip-toolbar-btn-wrap">
                                    <button type="button"
                                            id="reading-list-visibility-toggle"
                                            class="btn btn-default export-search-strategy-btn finder-toolbar-expand-btn reading-list-visibility-btn <?= $lockStateClass ?>"
                                            title="<?= Html::encode($lockTitle) ?>"
                                            aria-label="<?= Html::encode($lockTitle) ?>"
                                            data-is-public="<?= $isListPublic ? '1' : '0' ?>"
                                            data-reading-list-id="<?= (int) $current_reading_list->id ?>">
                                        <i class="fa-solid <?= $lockIconClass ?>" aria-hidden="true"></i>
                                        <span class="finder-toolbar-btn-label"><?= Html::encode($lockLabel) ?></span>
                                    </button>
                                </span>
                                <span class="bip-toolbar-btn-wrap">
                                    <button type="button"
                                            class="btn btn-default export-search-strategy-btn finder-toolbar-expand-btn"
                                            data-toggle="modal"
                                            data-target="#new-reading-list-modal"
                                            data-mode="edit"
                                            data-reading-list-id="<?= $current_reading_list->id ?>"
                                            <?= $readingListModalDataAttrs ?>
                                            data-can-manage-sharing="<?= $can_manage_sharing ? '1' : '0' ?>"
                                            title="List settings"
                                            aria-label="List settings">
                                        <i class="fa-solid fa-gear" aria-hidden="true"></i>
                                        <span class="finder-toolbar-btn-label">Settings</span>
                                    </button>
                                </span>
                                <?php if ($papers_num > 1): ?>
                                    <span class="bip-toolbar-btn-wrap">
                                        <a href="<?= $reorderActive ? Url::to(['/library/list/' . $current_reading_list->id, 'sort' => 'position']) : Url::to(['/library/list/' . $current_reading_list->id, 'sort' => 'position', 'reorder' => 1]) ?>"
                                           id="reading-list-reorder-btn"
                                           class="btn btn-default export-search-strategy-btn finder-toolbar-expand-btn reading-list-reorder-btn <?= $reorderActive ? 'is-active' : '' ?>"
                                           title="<?= Html::encode($reorderLabel) ?>"
                                           aria-label="<?= Html::encode($reorderLabel) ?>">
                                            <i class="fa-solid fa-arrow-down-up-across-line" aria-hidden="true"></i>
                                            <span class="finder-toolbar-btn-label"><?= Html::encode($reorderLabel) ?></span>
                                        </a>
                                    </span>
                                <?php endif; ?>
                                <?php if (! empty($current_reading_list->search_strategy)): ?>
                                    <span class="bip-toolbar-btn-wrap">
                                        <button type="button"
                                                class="btn btn-default export-search-strategy-btn finder-toolbar-expand-btn reading-list-strategy-trigger"
                                                id="reading-list-search-strategy-btn"
                                                data-strategy="<?= Html::encode($current_reading_list->search_strategy) ?>"
                                                title="View search strategy"
                                                aria-label="View search strategy">
                                            <i class="fa-solid fa-chess-knight" aria-hidden="true"></i>
                                            <span class="finder-toolbar-btn-label">Search strategy</span>
                                        </button>
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if (! empty($can_save_current_list)): ?>
                                <span class="bip-toolbar-btn-wrap">
                                    <form method="POST" action="<?= Url::to(['/library/save-shared-reading-list']) ?>" class="reading-list-toolbar-form">
                                        <input type="hidden" name="reading_list_id" value="<?= (int) $current_reading_list->id ?>">
                                        <button type="submit"
                                                id="reading-list-add-to-saved-btn"
                                                class="btn btn-default export-search-strategy-btn finder-toolbar-expand-btn"
                                                title="Add this list to your saved lists"
                                                aria-label="Add this list to your saved lists">
                                            <i class="fa-solid fa-bookmark" aria-hidden="true"></i>
                                            <span class="finder-toolbar-btn-label">Add to saved</span>
                                        </button>
                                    </form>
                                </span>
                            <?php endif; ?>
                            <?php
                                $bibtexFilename = (! empty($current_reading_list->slug) ? $current_reading_list->slug : 'reading-list-' . (int) $current_reading_list->id) . '.bib';
                                $bibtexTooLarge = $papers_num > 300;
                                $bibtexDisabledReason = $bibtexTooLarge
                                    ? 'BibTeX export is only available for lists with 300 papers or fewer.'
                                    : '';
                                $bibtexTitle = $bibtexTooLarge
                                    ? $bibtexDisabledReason
                                    : 'Export list papers to BibTeX format';
                                $showMoreExport = $papers_num > 0 || $readingListFeedUrl !== null;
                                $showMoreSave = ! empty($is_current_list_saved);
                                $showMoreList = $showMoreSave || ! empty($can_duplicate_list) || ! empty($can_delete_list);
                                $showMoreMenu = $showMoreExport || $showMoreList;
                            ?>
                            <?php if ($showMoreMenu): ?>
                                <span class="bip-toolbar-btn-wrap dropdown reading-list-more-wrap">
                                    <button type="button"
                                            class="btn btn-default export-search-strategy-btn finder-toolbar-expand-btn dropdown-toggle"
                                            id="reading-list-more-btn"
                                            data-toggle="dropdown"
                                            aria-haspopup="true"
                                            aria-expanded="false"
                                            title="More actions"
                                            aria-label="More actions">
                                        <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                                        <span class="finder-toolbar-btn-label">More</span>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-right reading-list-more-menu" aria-labelledby="reading-list-more-btn">
                                        <?php if ($showMoreExport): ?>
                                            <li class="dropdown-header">Export &amp; share</li>
                                            <?php if ($papers_num > 0): ?>
                                                <?php if ($bibtexTooLarge): ?>
                                                    <li class="disabled" title="<?= Html::encode($bibtexDisabledReason) ?>">
                                                        <a href="#" tabindex="-1" aria-disabled="true" onclick="return false;">
                                                            <i class="fa-solid fa-file-export" aria-hidden="true"></i>
                                                            Export BibTeX
                                                        </a>
                                                    </li>
                                                <?php else: ?>
                                                    <li>
                                                        <a href="<?= Url::to(['/library/download-bibtex', 'reading_list_id' => (int) $current_reading_list->id]) ?>"
                                                           id="reading-list-bibtex-btn"
                                                           class="reading-list-bibtex-btn"
                                                           modal-title="<i class=&quot;fa-solid fa-file-export&quot; aria-hidden=&quot;true&quot;></i> Export to BibTex"
                                                           data-bibtex-filename="<?= Html::encode($bibtexFilename) ?>"
                                                           data-remote="false"
                                                           data-toggle="modal"
                                                           data-target="#bibtex-modal"
                                                           title="<?= Html::encode($bibtexTitle) ?>"
                                                           aria-label="<?= Html::encode($bibtexTitle) ?>">
                                                            <i class="fa-solid fa-file-export" aria-hidden="true"></i>
                                                            Export BibTeX
                                                        </a>
                                                    </li>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <?php if ($readingListFeedUrl !== null): ?>
                                                <li id="reading-list-feed-btn-wrap"<?= empty($current_reading_list->is_public) ? ' style="display: none;"' : '' ?>>
                                                    <a href="#"
                                                       id="reading-list-feed-btn"
                                                       class="reading-list-feed-btn"
                                                       data-feed-url="<?= Html::encode($readingListFeedUrl) ?>"
                                                       title="Copy the RSS/Atom feed URL of this list"
                                                       aria-label="Copy the RSS/Atom feed URL of this list">
                                                        <i class="fa-solid fa-rss" aria-hidden="true"></i>
                                                        Copy feed URL
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if ($showMoreExport && $showMoreList): ?>
                                            <li role="separator" class="divider"></li>
                                        <?php endif; ?>
                                        <?php if ($showMoreList): ?>
                                            <li class="dropdown-header">List</li>
                                            <?php if (! empty($is_current_list_saved)): ?>
                                                <li>
                                                    <form method="POST" action="<?= Url::to(['/library/remove-saved-reading-list']) ?>" class="reading-list-more-form">
                                                        <input type="hidden" name="reading_list_id" value="<?= (int) $current_reading_list->id ?>">
                                                        <button type="submit"
                                                                title="Remove this list from your saved lists"
                                                                aria-label="Remove this list from your saved lists"
                                                                <?php if ($is_list_member): ?>onclick="return confirm('Remove this shared list from your saved lists? You will lose access to it and need a new invitation to get it back.');"<?php endif; ?>>
                                                            <i class="fa-solid fa-bookmark" aria-hidden="true"></i>
                                                            Remove from saved
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php endif; ?>
                                            <?php if (! empty($can_duplicate_list)): ?>
                                                <li>
                                                    <a href="#"
                                                       data-toggle="modal"
                                                       data-target="#new-reading-list-modal"
                                                       data-mode="duplicate"
                                                       data-source-reading-list-id="<?= (int) $current_reading_list->id ?>"
                                                       <?= $readingListModalDataAttrs ?>
                                                       title="Duplicate list"
                                                       aria-label="Duplicate list">
                                                        <i class="fa-solid fa-copy" aria-hidden="true"></i>
                                                        Duplicate list
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            <?php if (! empty($can_delete_list)): ?>
                                                <li>
                                                    <a href="<?= Url::to(['/library/delete-reading-list', 'selected_list_id' => $current_reading_list->id]) ?>"
                                                       class="reading-list-more-danger"
                                                       title="Delete current list"
                                                       aria-label="Delete current list"
                                                       onclick="return confirm('Are you sure you want to delete this reading list?');">
                                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                        Delete list
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </ul>
                                </span>
                            <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <?php if (! $contents_locked): ?>
                            <div class="reading-list-header-card-desc">
                                <?php
                                    $fullDescription = (empty($current_reading_list->description))
                                        ? 'No description is provided for this reading list.'
                                        : $current_reading_list->description;

                                    [$descriptionBody, $referenceMap] = SummaryFormatter::prepareDescriptionForDisplay($fullDescription);

                                    $maxDescriptionChars = 440;
                                    $isDescriptionTruncated = mb_strlen($descriptionBody) > $maxDescriptionChars;
                                    $shortDescription = $isDescriptionTruncated
                                        ? mb_substr($descriptionBody, 0, $maxDescriptionChars) . '...'
                                        : $descriptionBody;

                                    $fullDescriptionHtml = SummaryFormatter::renderCitationHtml($descriptionBody, $referenceMap);
                                    $shortDescriptionHtml = SummaryFormatter::renderCitationHtml($shortDescription, $referenceMap);
                                ?>
                                <p class="grey-text reading-list-description reading-list-description-inline">
                                    <span id="reading-list-description"
                                          data-short-html="<?= Html::encode($shortDescriptionHtml) ?>"
                                          data-full-html="<?= Html::encode($fullDescriptionHtml) ?>"
                                          data-expanded="0"><?= $shortDescriptionHtml ?></span>
                                    <?php if ($isDescriptionTruncated): ?>
                                        <button id="reading-list-description-toggle" type="button" class="btn btn-link btn-xs grey-link">See more</button>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="row readings-page-heading">
                    <div class="col-xs-12">
                        <h1 class="readings-title-row">
                            <span class="readings-title-main">
                                All bookmarks
                            </span>
                            <?php if ($showCreateListFromFiltersBtn): ?>
                                <div class="readings-title-right">
                                    <small class="readings-title-action">
                                        <?php if ($canCreateListFromFilters): ?>
                                            <span role="button"
                                                  class="grey-link"
                                                  data-toggle="modal"
                                                  data-target="#new-reading-list-modal"
                                                  data-mode="create-from-filters"
                                                  title="<?= Html::encode($createListFromFiltersTitle) ?>">
                                                <i class="fa-solid fa-filter" aria-hidden="true"></i>
                                                Create list from filtered papers
                                            </span>
                                        <?php else: ?>
                                            <span class="grey-link create-list-from-filters-disabled"
                                                  title="<?= Html::encode($createListFromFiltersTitle) ?>"
                                                  aria-disabled="true">
                                                <i class="fa-solid fa-filter" aria-hidden="true"></i>
                                                Create list from filtered papers
                                            </span>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            <?php endif; ?>
                        </h1>
                    </div>
                </div>
            <?php endif; ?>

    <?= $this->render('//common/_bip_loading', [
        'id' => 'loading_results',
        'title' => 'Loading publications',
    ]) ?>
    <?php if ($papers_num > 0): ?>
        <?php if (!empty($is_reordering)): ?>
            <div id="reading-list-reorder-banner" class="reading-list-reorder-banner">
                <div class="reading-list-reorder-banner-content">
                    <div class="reading-list-reorder-banner-main">
                        <i class="fa-solid fa-arrow-down-up-across-line reading-list-reorder-icon" aria-hidden="true"></i>
                        <div class="reading-list-reorder-banner-text">
                            <?php if (!empty($is_compact_reorder)): ?>
                                <strong>Compact reordering mode (<?= Yii::$app->formatter->asDecimal($papers_num, 0) ?> papers):</strong>
                                Drag rows or use the <strong>Top</strong>, <strong>Bottom</strong>, and <strong>Move to...</strong> buttons to rearrange papers quickly.
                            <?php else: ?>
                                <strong>Reorder papers:</strong>
                                Drag cards or use the <strong>Top</strong>, <strong>Bottom</strong>, and <strong>Move to...</strong> buttons to rearrange papers, then click <strong>Save order</strong>.
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="reading-list-reorder-banner-actions">
                        <button type="button" id="reading-list-save-order-btn" class="btn btn-sm btn-success">
                            <i class="fa-solid fa-check" aria-hidden="true"></i> Save order
                        </button>
                        <a href="<?= Url::to(['/library/list/' . $current_reading_list->id, 'sort' => 'position']) ?>" class="btn btn-sm btn-default" id="reading-list-cancel-order-btn">
                            Cancel
                        </a>
                    </div>
                </div>
                <div class="reading-list-reorder-search-box">
                    <div class="input-group input-group-sm">
                        <span class="input-group-addon"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                        <input type="text" id="reading-list-reorder-search" class="form-control" placeholder="Quick find paper in list by title or author...">
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <div id="publications">
            <div class='row readings-results-toolbar'>
                <div class='col-md-4 col-sm-12 text-left results-header readings-results-left'
                     id="readings-results-count"
                     data-total-count="<?= (int) $result['pagination']->totalCount ?>"
                     data-page-size="<?= (int) $result['pagination']->pageSize ?>"
                     data-page-param="<?= Html::encode($result['pagination']->pageParam) ?>">
                    <span class="js-readings-results-label">
                        <?= Yii::$app->formatter->asDecimal($result['pagination']->totalCount, 0) ?> results
                        <?php if (empty($is_reordering) && $result['pagination']->pageCount > 1): ?>
                            (<?= Yii::$app->formatter->asDecimal($result['pagination']->pageCount, 0) ?> pages)
                        <?php endif; ?>
                    </span>
                </div>
                <div class='col-md-4 col-sm-12 text-center readings-results-center' id="readings-results-pager"><?php if (empty($is_reordering)): ?><?= LinkPager::widget([
                    'pagination' => $result['pagination'],
                    'maxButtonCount' => 5,
                    'options' => ['class' => 'pagination bip-link-pager']
                ]); ?><?php endif; ?></div>
                <div class='col-md-4 col-sm-12 text-right readings-results-right finder-ordering-wrap grey-text'>
                    <div class="finder-ordering-control">
                        <i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true" title="Order by"></i>
                        <?php if (! empty($is_reordering)): ?>
                            <span class="readings-reorder-sort-label">List order</span>
                        <?php else: ?>
                            <?= Html::dropDownList('sort', $sort_field, $orderings, [
                                'id' => 'sort-dropdown',
                                'class' => 'form-control finder-ordering-select',
                                'aria-label' => 'Order results by',
                            ]) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if (!empty($is_compact_reorder)): ?>
                <div id='results_tbl' class='reading-list-reorder-mode reading-list-compact-reorder-list'>
                    <?php foreach ($papers as $idx => $paper): ?>
                        <div id="res_<?= $paper['internal_id'] ?>" class="panel panel-default reading-list-compact-row" data-paper-id="<?= $paper['internal_id'] ?>">
                            <div class="reading-list-compact-handle" title="Drag to reorder">
                                <i class="fa-solid fa-grip-vertical" aria-hidden="true"></i>
                                <span class="reorder-card-pos-badge">#<span class="js-reorder-pos-num"><?= $idx + 1 ?></span></span>
                            </div>
                            <div class="reading-list-compact-body">
                                <span class="reading-list-compact-title" title="<?= Html::encode($paper['title'] ?: 'Untitled publication') ?>">
                                    <?= Html::encode($paper['title'] ?: 'Untitled publication') ?>
                                </span>
                                <span class="reading-list-compact-meta text-muted">
                                    <?= Html::encode($paper['authors'] ?? '') ?>
                                    <?= !empty($paper['year']) ? ' (' . Html::encode($paper['year']) . ')' : '' ?>
                                </span>
                            </div>
                            <div class="reading-list-compact-actions">
                                <button type="button" class="btn btn-default btn-xs js-reorder-move-top" title="Move to top">
                                    <i class="fa-solid fa-angles-up" aria-hidden="true"></i> Top
                                </button>
                                <button type="button" class="btn btn-default btn-xs js-reorder-move-bottom" title="Move to bottom">
                                    <i class="fa-solid fa-angles-down" aria-hidden="true"></i> Bottom
                                </button>
                                <button type="button" class="btn btn-default btn-xs js-reorder-move-to-pos-btn" title="Move to specific position">
                                    <i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i> Move to...
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div id='results_tbl' class='row <?= !empty($is_reordering) ? 'reading-list-reorder-mode' : '' ?>'>
                    <?php foreach ($papers as $paper) {
                            $pid = (int) $paper['internal_id'];
                            // private notes: always the current user's own (owner, or a member who bookmarked the paper)
                            $privateNotes = $is_list_member ? ($viewer_private_notes[$pid] ?? null) : $paper['notes'];
                            echo ResultItem::widget([
                            'impact_indicators' => $impact_indicators,
                            'internal_id' => $paper['internal_id'],
                            'edit_perm' => $edit_perm,
                            'doi' => $paper['doi'],
                            'dois_num' => $paper['dois_num'] ?? null,
                            'openaire_id' => $paper['openaire_id'] ?? null,
                            'title' => $paper['title'],
                            'authors' => $paper['authors'],
                            'journal' => $paper['journal'],
                            'year' => $paper['year'],
                            'user_id' => isset($current_reading_list)
                                ? ($paper['liked_by_user_id'] ?? null)
                                : true,
                            'concepts' => $paper['concepts'],
                            'reading_status' => $paper['reading_status'],
                            'reading_status_choices' => Yii::$app->params['reading_fields'],
                            'tags' => $paper['tags'],
                            'notes' => $privateNotes,
                            'can_private_note' => $edit_perm || ($is_list_member && array_key_exists($pid, $viewer_private_notes)),
                            'show_list_note' => $show_list_notes,
                            'list_note' => $list_notes[$pid] ?? null,
                            'can_edit_list_note' => $can_edit_list_notes,
                            'can_remove_from_list' => $can_edit_list && ! $is_list_owner,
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
                            'own_reading_lists' => $edit_perm ? $editable_reading_lists : [],
                            'paper_reading_list_ids' => $paper_reading_list_ids[$pid] ?? [],
                            'current_reading_list_id' => isset($current_reading_list) ? (int) $current_reading_list->id : null,
                            'bookmark_with_menu' => (bool) $edit_perm,
                            'show' => [
                                'concepts' => true,
                                'tags' => true,
                                'reading_status' => true,
                                'notes' => true,
                                'bookmark' => true,
                            ]
                        ]);
                        } ?>
                </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
            <p class="text-center grey-text reading-list-empty-message"><?php if ($contents_locked): ?>
                The contents of this list will be available once you accept the invitation.
            <?php elseif (isset($current_reading_list) && ! $can_edit_list): ?>
                This reading list has no papers yet.
            <?php elseif (isset($current_reading_list)): ?>
                This reading list has no papers yet.
                Get started by opening a paper's
                <i class="fa-regular fa-bookmark" aria-hidden="true"></i> bookmark menu
                in <a href="<?= Url::to(['/library/list']) ?>" class="main-green">All bookmarks</a>
                or <a href="<?= Url::to(['/site/index']) ?>" class="main-green">Finder</a>
                and organising it into this list.
            <?php else: ?>
                You do not have any papers in My Library yet.
                Get started by using the
                <i class="fa-regular fa-bookmark" aria-hidden="true"></i> bookmark menu
                in <a href="<?= Url::to(['/site/index']) ?>" class="main-green">Finder</a>
                to save publications.
            <?php endif; ?></p>
        <?php endif; ?>
        </div>
    </div>
</div>

<?php
    Modal::begin(['options' => ['class' => 'modal fade', 'id' => 'text-editor-modal'],
                    'size' => 'modal-lg',
                    'closeButton' => false,
                    'clientOptions' => ['backdrop' => 'static', 'keyboard' => false]
                ]);

    echo $this->render('//common/_bip_loading', [
        'id' => 'loading-notes-message',
        'embed' => true,
        'hidden' => true,
        'title' => 'Loading notes',
        'subtitle' => false,
    ]);
    Modal::end();
?>

<div id="new-reading-list-modal" class="modal fade" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
        <h4 id="reading-list-modal-title" class="modal-title">
            Create new reading list
        </h4>
      </div>
      <form id="save-reading-list-form" autocomplete="off" method="POST" action="<?= Url::to(['/library/save-reading-list'])?>">
        <div class="modal-body">
            <input id="reading_list_id" name="reading_list_id" type="hidden" value="" />
            <input id="source_reading_list_id" name="source_reading_list_id" type="hidden" value="" />
            <?php if ($canCreateListFromFilters): ?>
                <div id="seed-from-library-fields" style="display:none;">
                    <input type="hidden" name="seed_from_library" id="seed_from_library" value="1" disabled />
                    <?php foreach ((array) ($selected_topics ?? []) as $topicId): ?>
                        <input type="hidden" name="topics[]" value="<?= Html::encode($topicId) ?>" disabled />
                    <?php endforeach; ?>
                    <?php foreach ((array) ($selected_tags ?? []) as $tagId): ?>
                        <input type="hidden" name="tags[]" value="<?= Html::encode($tagId) ?>" disabled />
                    <?php endforeach; ?>
                    <?php foreach ((array) ($selected_rd_status ?? []) as $status): ?>
                        <input type="hidden" name="rd_status[]" value="<?= Html::encode($status) ?>" disabled />
                    <?php endforeach; ?>
                    <?php foreach ((array) ($selected_accesses ?? []) as $access): ?>
                        <input type="hidden" name="accesses[]" value="<?= Html::encode($access === null ? '' : $access) ?>" disabled />
                    <?php endforeach; ?>
                    <?php foreach ((array) ($selected_types ?? []) as $type): ?>
                        <input type="hidden" name="types[]" value="<?= Html::encode($type) ?>" disabled />
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="form-group bip-focus">
                <label for="new_reading_list_title">Name:</label>
                <input id="new_reading_list_title" name="new_reading_list_title" class="form-control" required="true" maxlength="100"/>
                <p class="help-block">Maximum 100 characters.</p>
            </div>
            <div class="form-group bip-focus">
                <label for="new_reading_list_description" style="display:flex;align-items:center;justify-content:space-between;">
                    <span>Description:</span>
                    <?php if (\app\models\SummaryUsage::isAiAssistantEnabledForCurrentUser()): ?>
                        <button id="reading-list-summarize-btn"
                                type="button"
                                class="btn btn-default btn-xs reading-list-summarize-btn"
                                title="Use AI to summarize top results and fill the description automatically.">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Autogenerate with AI
                        </button>
                    <?php endif; ?>
                </label>
                <textarea id="new_reading_list_description" name="new_reading_list_description" class = "form-control" style = "resize: vertical; min-height: 180px;"></textarea>
            </div>
            <div class="form-group bip-focus">
                <label for="new_reading_list_slug">URL suffix:</label>
                <input id="new_reading_list_slug" name="new_reading_list_slug" class="form-control" maxlength="100"/>
                <p class="help-block reading-list-slug-note">
                    Want a memorable link? Add an optional URL name here. We convert it automatically
                    (e.g. <code>My Favorite Articles</code> → <code>my-favorite-articles</code>).
                    Choose carefully — it cannot be changed once saved.
                </p>
            </div>
            <div class="form-group bip-focus reading-list-cover-form-group">
                <label>Cover image:</label>
                <input type="hidden" id="new_reading_list_cover" name="new_reading_list_cover" value="<?= Html::encode(\app\models\ReadingList::getDefaultCover()) ?>" />
                <div class="reading-list-cover-picker-grid">
                    <?php foreach (\app\models\ReadingList::getAvailableCovers() as $coverFile): ?>
                        <?php
                            $coverTitle = ucwords(str_replace(['bip-cover-', '-', '.svg'], ['', ' ', ''], $coverFile));
                            $isDefault = ($coverFile === \app\models\ReadingList::getDefaultCover());
                        ?>
                        <div class="reading-list-cover-tile <?= $isDefault ? 'selected' : '' ?>"
                             data-cover-name="<?= Html::encode($coverFile) ?>"
                             role="button"
                             tabindex="0"
                             aria-label="<?= Html::encode($coverTitle) ?>"
                             title="<?= Html::encode($coverTitle) ?>">
                            <div class="reading-list-cover-tile-img" style="background-image: url('<?= Url::to('@web/img/covers/' . $coverFile) ?>');"></div>
                            <div class="reading-list-cover-tile-label">
                                <span class="reading-list-cover-tile-text"><?= Html::encode($coverTitle) ?></span>
                                <i class="fa-solid fa-circle-check reading-list-cover-tile-check" aria-hidden="true"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ($canCreateListFromFilters): ?>
                <div id="seed-from-library-note" class="alert alert-warning" role="alert" style="margin-bottom:0; display:none;">
                    All <strong><?= Yii::$app->formatter->asDecimal($libraryResultCount, 0) ?></strong>
                    filtered paper<?= $libraryResultCount === 1 ? '' : 's' ?>
                    currently matching your filters will be added to this list.
                </div>
            <?php endif; ?>
            <?php
                $modalSortOptions = Yii::$app->params['readings_orderings'];
                unset($modalSortOptions['bookmarked']);
            ?>
            <div class="form-group bip-focus">
                <label for="new_reading_list_default_sort">Default sorting:</label>
                <?= Html::dropDownList('new_reading_list_default_sort', 'year', $modalSortOptions, [
                    'id' => 'new_reading_list_default_sort',
                    'class' => 'form-control',
                ]) ?>
                <p class="help-block">Choose how papers are sorted by default when opening this list.</p>
            </div>
            <div class="form-group bip-focus">
                <label for="new_reading_list_page_size">Papers per page:</label>
                <?= Html::dropDownList('new_reading_list_page_size', 20, [
                    20 => '20 papers per page',
                    50 => '50 papers per page',
                    100 => '100 papers per page',
                    200 => '200 papers per page',
                ], [
                    'id' => 'new_reading_list_page_size',
                    'class' => 'form-control',
                ]) ?>
                <p class="help-block">Select pagination size for this list (20 to 200 papers per page).</p>
            </div>
            <?php if (isset($current_reading_list) && $can_manage_sharing): ?>
                <div id="reading-list-sharing-section"
                     class="form-group bip-focus reading-list-sharing-section"
                     data-reading-list-id="<?= (int) $current_reading_list->id ?>"
                     style="display:none;">
                    <label for="reading-list-share-username">
                        <i class="fa-solid fa-user-group" aria-hidden="true"></i> Sharing:
                    </label>
                    <div class="reading-list-share-invite-row">
                        <input id="reading-list-share-username"
                               type="text"
                               class="form-control"
                               maxlength="30"
                               autocomplete="off"
                               placeholder="BIP! Services username (exact)" />
                        <?= Html::dropDownList('', \app\models\ReadingListShare::ROLE_VIEWER, array_intersect_key(
                            \app\models\ReadingListShare::roleLabels(),
                            array_flip(\app\models\ReadingListShare::assignableRoles())
                        ), [
                            'id' => 'reading-list-share-role',
                            'class' => 'form-control reading-list-share-role-select',
                            'aria-label' => 'Role of the invited user',
                        ]) ?>
                        <button type="button" id="reading-list-share-invite-btn" class="btn btn-default">
                            <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Invite
                        </button>
                    </div>
                    <p id="reading-list-share-feedback" class="help-block reading-list-share-feedback" role="status"></p>
                    <ul id="reading-list-share-members" class="reading-list-share-members" aria-live="polite">
                        <li class="grey-text"><i class="fa fa-spinner fa-pulse" aria-hidden="true"></i> Loading members...</li>
                    </ul>
                    <p class="help-block">
                        <strong>Admins</strong> can edit the list and manage sharing (but not delete it);
                        <strong>curators</strong> can view the list and edit its list notes;
                        <strong>viewers</strong> can only view it. Invited users see the list in their
                        <em>Saved lists</em> once they accept. Changes here are applied immediately.
                    </p>
                </div>
            <?php endif; ?>
            <input id="reading-list-summarize-paper-ids" type="hidden" value='<?= Html::encode($paperIdsForSummary) ?>' />
            <input id="reading-list-summarize-threshold" type="hidden" value="<?= (int) $summaryThreshold ?>" />
        </div>
        <div class="modal-footer">
            <button id="reading-list-modal-submit" class="btn btn-success" type="submit" name="submit" value="Submit">Save</button>
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if (! empty($result['facets']['topics']['counts'])): ?>
    <?php
        Modal::begin([
            'options' => ['class' => 'modal fade', 'id' => 'topics-stats-modal'],
            'header' => '<h4>Topics Radar Chart</h4>',
            'size' => 'modal-md',
        ]);
        $topic_counts_map = $result['facets']['topics']['counts'];
        $topic_options_map = $result['facets']['topics']['options'];
        $topic_keys = array_keys($topic_counts_map);
        $topic_counts = array_values($topic_counts_map);
        $topic_labels = array_map(function($key) use ($topic_options_map) {
            return $topic_options_map[$key] ?? $key;
        }, $topic_keys);
    ?>
        <div>
            <div class="radar-container" style="height: 380px; position: relative;">
                <canvas id="chart-topics"></canvas>
            </div>
            <script>
                (function() {
                    var chartTopics = null;
                    $('#topics-stats-modal').on('shown.bs.modal', function () {
                        if (!chartTopics) {
                            var topic_counts = <?= json_encode($topic_counts) ?>;
                            var topic_labels = <?= json_encode($topic_labels) ?>;
                            topic_labels = topic_labels.slice(0, 10).map(function(item) {
                                return String(item).split(' ');
                            });
                            chartTopics = render_radar_chart('chart-topics', topic_counts.slice(0, 10), topic_labels);
                        } else {
                            chartTopics.resize();
                        }
                    });
                })();
            </script>
        </div>
    <?php Modal::end(); ?>
<?php endif; ?>

<?php if (! empty($result['facets']['tags']['counts'])): ?>
    <?php
        Modal::begin([
            'options' => ['class' => 'modal fade', 'id' => 'tags-stats-modal'],
            'header' => '<h4>User-defined Tags Chart</h4>',
            'size' => 'modal-md',
        ]);
        $tag_counts_map = $result['facets']['tags']['counts'];
        $tag_options_map = $result['facets']['tags']['options'];
        $tag_keys = array_keys($tag_counts_map);
        $tag_counts = array_values($tag_counts_map);
        $tag_labels = array_map(function($key) use ($tag_options_map) {
            return $tag_options_map[$key] ?? $key;
        }, $tag_keys);
    ?>
        <div>
            <div class="radar-container" style="height: 380px; position: relative;">
                <canvas id="chart-tags"></canvas>
            </div>
            <script>
                (function() {
                    var chartTags = null;
                    $('#tags-stats-modal').on('shown.bs.modal', function () {
                        if (!chartTags) {
                            var tag_counts = <?= json_encode($tag_counts) ?>;
                            var tag_labels = <?= json_encode($tag_labels) ?>;
                            if (tag_counts.length >= 3) {
                                var formatted_labels = tag_labels.slice(0, 10).map(function(item) {
                                    return String(item).split(' ');
                                });
                                chartTags = render_radar_chart('chart-tags', tag_counts.slice(0, 10), formatted_labels);
                            } else {
                                chartTags = render_doughnut_chart('chart-tags', tag_counts, tag_labels);
                            }
                        } else {
                            chartTags.resize();
                        }
                    });
                })();
            </script>
        </div>
    <?php Modal::end(); ?>
<?php endif; ?>

<?php if ($edit_perm && ! empty($result['facets']['rd_status']['counts'])): ?>
    <?php
        Modal::begin([
            'options' => ['class' => 'modal fade', 'id' => 'rd-status-stats-modal'],
            'header' => '<h4>Reading Status Chart</h4>',
            'size' => 'modal-md',
        ]);
        $statusColorsMap = [
            '0' => '#94a3b8',
            '1' => '#eab308',
            '2' => '#16a34a',
            '3' => '#2563eb',
        ];
        $rd_counts_map = $result['facets']['rd_status']['counts'];
        $rd_options_map = $result['facets']['rd_status']['options'];
        $status_keys = array_keys($rd_counts_map);
        $status_counts = array_values($rd_counts_map);
        $status_labels = array_map(function($key) use ($rd_options_map) {
            return $rd_options_map[$key] ?? $key;
        }, $status_keys);
        $status_colors = array_map(function($key) use ($statusColorsMap) {
            return $statusColorsMap[(string)$key] ?? '#64748b';
        }, $status_keys);
    ?>
        <div>
            <div class="radar-container" style="height: 380px; position: relative;">
                <canvas id="chart-rd-status"></canvas>
            </div>
            <script>
                (function() {
                    var chartRdStatus = null;
                    $('#rd-status-stats-modal').on('shown.bs.modal', function () {
                        if (!chartRdStatus) {
                            var status_counts = <?= json_encode($status_counts) ?>;
                            var status_labels = <?= json_encode($status_labels) ?>;
                            var status_colors = <?= json_encode($status_colors) ?>;
                            chartRdStatus = render_doughnut_chart('chart-rd-status', status_counts, status_labels, status_colors);
                        } else {
                            chartRdStatus.resize();
                        }
                    });
                })();
            </script>
        </div>
    <?php Modal::end(); ?>
<?php endif; ?>

<?php if (isset($current_reading_list)): ?>
    <?= CustomBootstrapModal::widget([
        'id' => 'bibtex-modal',
        'enableCopy' => true,
        'loadingMessage' => 'Loading (it may take some time)...',
    ]); ?>
<?php endif; ?>

<?= $this->render('@app/views/site/_export_search_strategy_modal') ?>
