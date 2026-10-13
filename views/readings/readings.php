<?php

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
$this->registerJsFile('https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js', ['position' => View::POS_END]);
$this->registerJsFile('@web/js/readings.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/reading-list-papers.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/scholarInvolvement.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJs('window.bipScholarFacetConfig = ' . json_encode(['softwareRoleIds' => array_map('strval', array_keys(\Yii::$app->params['involvement_fields']['software'] ?? []))]) . ';', View::POS_END);

$this->registerCssFile('@web/css/tags.css');
$this->registerCssFile('@web/css/reading-status.css');
$this->registerCssFile('@web/css/readings.css');
$this->registerCssFile('@web/css/scholar-profile.css');
$this->registerCssFile('@web/css/on-off-switch.css');
$this->registerCssFile('@web/css/profile-toc.css');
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
$libraryResultCount = (int) ($result['pagination']->totalCount ?? $papers_num);
$hasActiveLibraryFilters = ! empty($selected_topics) ||
    ! empty($selected_tags) ||
    ! empty($selected_rd_status) ||
    ! empty($selected_accesses) ||
    ! empty($selected_types);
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
$renderFacetToggle = static function (int $itemsCount): string {
    if ($itemsCount <= 10) {
        return '';
    }

    return '<button type="button" class="btn btn-xs js-facet-see-more facet-see-more-btn grey-link fs-inherit" aria-expanded="false">Show more</button>';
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
    <?php /* Title row outside TOC wrap */ ?>
    <div class="row readings-page-heading">
        <div class="col-xs-12">
            <h1 class="readings-title-row">
                <span class="readings-title-main">
                <?php if (isset($current_reading_list)): ?>
                    <?= Html::encode($current_reading_list->title) ?>
                    <?php if (! $edit_perm && $current_reading_list_owner_label !== null): ?>
                        <?php
                            $readings_title_owner_hover = 'List owner: ' . $current_reading_list_owner_label;
                        ?>
                        <span class="grey-link small readings-title-owner-icon"
                              title="<?= Html::encode($readings_title_owner_hover) ?>"
                              aria-label="<?= Html::encode($readings_title_owner_hover) ?>">
                            <i class="fa-solid fa-user fa-2xs" aria-hidden="true"></i>
                        </span>
                    <?php endif; ?>
                    <?php if ($edit_perm) : ?>
                        <span role="button"
                              data-toggle="modal"
                              data-target="#new-reading-list-modal"
                              data-mode="edit"
                              data-reading-list-id="<?= $current_reading_list->id ?>"
                              data-reading-list-title="<?= Html::encode($current_reading_list->title) ?>"
                              data-reading-list-description="<?= Html::encode($current_reading_list->description ?? '') ?>"
                              data-reading-list-slug="<?= Html::encode($current_reading_list->slug ?? '') ?>"
                              class="grey-link small"
                              title="Edit current list">
                            <i class="fa-solid fa-pen-to-square fa-2xs"></i>
                        </span>
                        <a href="<?= Url::to(['/library/delete-reading-list', 'selected_list_id' => $current_reading_list->id]) ?>" class="grey-link small" title="Delete current list" onclick="return confirm('Are you sure you want to delete this reading list?');"><i class="fa-solid fa-trash fa-2xs"></i></a>
                        <span role="button"
                              data-toggle="modal"
                              data-target="#new-reading-list-modal"
                              data-mode="duplicate"
                              data-source-reading-list-id="<?= (int) $current_reading_list->id ?>"
                              data-reading-list-title="<?= Html::encode($current_reading_list->title ?? '') ?>"
                              data-reading-list-description="<?= Html::encode($current_reading_list->description ?? '') ?>"
                              data-reading-list-slug="<?= Html::encode($current_reading_list->slug ?? '') ?>"
                              class="grey-link small"
                              title="Copy list to new">
                            <i class="fa-solid fa-copy fa-2xs"></i>
                        </span>
                    <?php endif; ?>
                    <small class="grey-text reading-powered-by">Powered-by <a href="<?= Url::to(['/library']) ?>" class="green-bip"><?= Html::img('@web/img/bip-minimal.png', ['alt' => 'BIP! Library', 'style' => 'height:14px; width:auto;']) ?></a></small>
                <?php else: ?>
                    All bookmarks
                <?php endif; ?>
                </span>
                <?php if ($showCreateListFromFiltersBtn): ?>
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
                <?php elseif (! empty($can_save_current_list)): ?>
                    <small class="readings-title-action">
                        <form method="POST" action="<?= Url::to(['/library/save-shared-reading-list']) ?>" class="reading-inline-form">
                            <input type="hidden" name="reading_list_id" value="<?= (int) $current_reading_list->id ?>">
                            <button type="submit" class="grey-link reading-inline-action-btn">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                Add to saved
                            </button>
                        </form>
                    </small>
                <?php elseif (! empty($is_current_list_saved)): ?>
                    <small class="readings-title-action">
                        <form method="POST" action="<?= Url::to(['/library/remove-saved-reading-list']) ?>" class="reading-inline-form">
                            <input type="hidden" name="reading_list_id" value="<?= (int) $current_reading_list->id ?>">
                            <button type="submit" class="grey-link reading-inline-action-btn">
                                <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                Remove from saved
                            </button>
                        </form>
                    </small>
                <?php endif; ?>
                <?php if (isset($current_reading_list)): ?>
                    <input id='current_reading_list_id' name='current_reading_list_id' value='<?= $current_reading_list->id ?>' type='hidden'/>
                    <?php if ($edit_perm): ?>
                        <span class="readings-title-toggle">
                            <div id="reading-list-public-btn" class="reading-list-public-btn-adjusted">
                                <div class="onoffswitch2">
                                    <input type="checkbox" class="onoffswitch2-checkbox" id="reading-list-public-switch" <?= ($current_reading_list->is_public) ? 'checked' : '' ?>>
                                    <label class="onoffswitch2-label" for="reading-list-public-switch">
                                        <span class="onoffswitch2-inner"></span>
                                        <span class="onoffswitch2-switch"></span>
                                    </label>
                                </div>
                            </div>
                        </span>
                    <?php endif; ?>
                <?php endif; ?>
            </h1>
        </div>
        <?php if (isset($current_reading_list)): ?>
            <div class="col-xs-12">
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
        <?php if ($canShowReadingListsSidebar): ?>
            <div class="col-xs-12 reading-lists-nav-compact">
                <button type="button"
                        class="btn btn-default btn-sm reading-lists-nav-compact-toggle"
                        data-toggle="collapse"
                        data-target="#reading-lists-nav-collapse"
                        aria-expanded="false"
                        aria-controls="reading-lists-nav-collapse">
                    <i class="fa fa-list-ul" aria-hidden="true"></i>
                    Readings Menu
                </button>
                <div id="reading-lists-nav-collapse" class="collapse reading-lists-nav-compact-panel">
                    <div class="well well-sm reading-lists-nav-compact-well">
                        <h5 class="toc-heading reading-lists-main-heading">
                            <a class="green-bip" href="<?= Url::to(['/library/list']) ?>"><strong>All bookmarks</strong></a>
                            <span role="button" data-toggle="popover" data-placement="auto" title="<b>All bookmarks</b>" data-content="<div><span class='green-bip'></span> Your complete bookmark collection — filter and organise from here.</div>">
                                <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                            </span>
                        </h5>
                        <h5 class="toc-heading reading-lists-toc-heading-row clearfix">
                            <span class="green-bip pull-left">
                                My lists
                                <span role="button" data-toggle="popover" data-placement="auto" title="<b>My lists</b>" data-content="<div><span class='green-bip'></span> Your personal reading lists.</div>">
                                    <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                                </span>
                            </span>
                            <span role="button"
                                  class="grey-link pull-right reading-lists-new-list-btn"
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
                            <h5 class="toc-heading reading-lists-toc-heading-row reading-lists-public-section-heading clearfix">
                                <span class="green-bip pull-left">
                                    Saved lists
                                    <span role="button" data-toggle="popover" data-placement="auto" title="<b>Saved lists</b>" data-content="<div><span class='green-bip'></span> Public lists from other researchers that you've saved.</div>">
                                        <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                                    </span>
                                </span>
                            </h5>
                        <?php if ($hasSavedOthersReadingLists): ?>
                                <ul class="reading-lists-nav-ul js-reading-lists-sortable" data-order-scope="linked">
                                    <?= $this->render('_reading_list_nav_items', [
                                        'reading_lists' => $saved_reading_lists_others,
                                        'saved_reading_list_ids' => $saved_reading_list_ids,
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
                            ]) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

<?php if ($canShowReadingListsSidebar): ?>
<div id="reading-lists-toc-wrap">
    <div class="sidebar">
        <div id="toc-panel" class="sidebar-body">
            <h5 class="toc-heading reading-lists-main-heading">
                <a class="green-bip" href="<?= Url::to(['/library/list']) ?>"><strong>All bookmarks</strong></a>
                <span role="button" data-toggle="popover" data-placement="auto" title="<b>All bookmarks</b>" data-content="<div><span class='green-bip'></span> Your complete bookmark collection — filter and organize from here.</div>">
                    <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                </span>
            </h5>
            <h5 class="toc-heading reading-lists-toc-heading-row clearfix">
                <span class="green-bip pull-left">
                    My lists
                    <span role="button" data-toggle="popover" data-placement="auto" title="<b>My lists</b>" data-content="<div><span class='green-bip'></span> Your personal reading lists.</div>">
                        <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                    </span>
                </span>
                <span role="button"
                      class="grey-link pull-right reading-lists-new-list-btn"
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
            <h5 class="toc-heading reading-lists-toc-heading-row reading-lists-public-section-heading clearfix">
                <span class="green-bip pull-left">
                    Saved lists
                    <span role="button" data-toggle="popover" data-placement="auto" title="<b>Saved lists</b>" data-content="<div><span class='green-bip'></span> Public lists from other researchers that you've saved.</div>">
                        <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i>
                    </span>
                </span>
            </h5>
            <?php if ($hasSavedOthersReadingLists): ?>
                    <ul class="reading-lists-nav-ul js-reading-lists-sortable" data-order-scope="linked">
                        <?= $this->render('_reading_list_nav_items', [
                            'reading_lists' => $saved_reading_lists_others,
                            'saved_reading_list_ids' => $saved_reading_list_ids,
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
                ]) ?>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
    <div class="<?= $edit_perm ? 'main-content' : '' ?>">
    <div class="row">
        <div class="col-xs-12">
        <div class="well profile">

            <div class="col-sm-12 col-xs-12">

                <?php ActiveForm::begin([
                    'id' => 'scholar-form',
                    'method' => 'get',
                    'action' => isset($current_reading_list)
                        ? Url::to(['/library/list/' . $current_reading_list->id])
                        : Url::to(['/library/list']),
                    'options' => ['data-selected_list_id' => isset($current_reading_list) ? $current_reading_list->id : '']
                ]); ?>

                <div class="facet-row">
                    <div class="facet-header grey-text">
                        <i class="fa-solid fa-atom" aria-hidden="true" title="Topics"></i> <strong>
                            <span role="button" data-toggle="popover" data-placement="auto" title="<b>Topics</b>" data-content="<div><span class='green-bip'></span> Topics are abstract concepts that works are about. In particular, we use the (L2) topics from OpenAlex. <a target='_blank' class='green-bip' href='https://docs.openalex.org/api-entities/concepts'><br/>see more <i class='fa fa-external-link-square' aria-hidden='true'></i></a></div>"> Topics <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i></span>
                        </strong>
                        <?php if (! empty($result['facets']['topics']['counts'])): ?>
                            <i id="viz-topics" class="fa-solid fa-chart-pie main-green" role="button" tabindex="0" title="Show topics chart" aria-label="Show topics chart" data-toggle="modal" data-target="#topics-stats-modal" style="cursor: pointer; margin-left: 5px;"></i>
                        <?php endif; ?>
                        <?= (! empty($selected_topics)) ? ' <button type="button" class="btn btn-xs" onclick="clearFacet(\'topics[]\')">clear <i role="button" class="fa-solid fa-xmark"></i></button>' : ''?><br/>
                    </div>
                    <input id='fct_field' name='fct_field' value='' type='hidden'/>

                    <?php if (count($result['facets']['topics']['counts']) == 0) { ?>
                            <span id="topic-facet-items">-</span>
                    <?php } else {
                    $counts = $result['facets']['topics']['counts'];

                    echo Html::checkboxList('topics', $selected_topics, $result['facets']['topics']['options'], [
                                'id' => 'topic-facet-items',
                                'style' => ['display' => 'inline'],
                                'item' => function ($index, $label, $name, $checked, $value) use ($counts, $edit_perm, $facetPreviewLimit) {
                                    $btn_class = ($checked) ? 'btn-success' : 'btn-default';
                                    $disabled = ($checked) ? '' : 'disabled=disabled';
                                    $btn_disabled = '';
                                    $hidden_class = ($index >= $facetPreviewLimit && ! $checked) ? ' facet-item-hidden' : '';

                                    return "<button id='topic-${value}' type='button' class='btn btn-xs ${btn_class} facet-item${hidden_class}' ${btn_disabled}>
                                        <input id='topic-${value}-i' name='topics[]' value='${value}' type='hidden' ${disabled}/>
                                        ${label} <span class='badge badge-primary'>{$counts[$value]}</span>
                                    </button>";
                                }
                            ]);
                    echo $renderFacetToggle(count($result['facets']['topics']['options']));
                }
                    ?>
                </div>

                <?php // tags facet (also on list views — filters within membership)?>
                    <div class="facet-row">
                        <div class="facet-header grey-text">
                            <i class="fa fa-tags" aria-hidden="true" title="User-defined tags"></i> <strong>
                                <span role="button" data-toggle="popover" data-placement="auto" title="<b>User-defined tags</b>" data-content="<div><span class='green-bip'></span> User-defined tags are labels assigned to papers by the end-user.</div>"> User-defined tags <i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i></span>
                            </strong>
                            <?php if (! empty($result['facets']['tags']['counts'])): ?>
                                <i id="viz-tags" class="fa-solid fa-chart-pie main-green" role="button" tabindex="0" title="Show user-defined tags chart" aria-label="Show user-defined tags chart" data-toggle="modal" data-target="#tags-stats-modal" style="cursor: pointer; margin-left: 5px;"></i>
                            <?php endif; ?>
                            <?= (! empty($selected_tags)) ? ' <button type="button" class="btn btn-xs" onclick="clearFacet(\'tags[]\')">clear <i role="button" class="fa-solid fa-xmark"></i></button>' : ''?><br/>
                        </div>

                        <?php if (count($result['facets']['tags']['counts']) == 0) { ?>
                                <span id="tag-facet-items">-</span>
                        <?php } else {
                        $counts = $result['facets']['tags']['counts'];

                        echo Html::checkboxList('tags', $selected_tags, $result['facets']['tags']['options'], [
                                    'id' => 'tag-facet-items',
                                    'style' => ['display' => 'inline'],
                                    'item' => function ($index, $label, $name, $checked, $value) use ($counts, $edit_perm, $facetPreviewLimit) {
                                        $btn_class = ($checked) ? 'btn-success' : 'btn-default';
                                        $disabled = ($checked) ? '' : 'disabled=disabled';
                                        $btn_disabled = '';
                                        $hidden_class = ($index >= $facetPreviewLimit && ! $checked) ? ' facet-item-hidden' : '';

                                        return "<button id='tag-${value}' type='button' class='btn btn-xs ${btn_class} facet-item${hidden_class}' ${btn_disabled}>
                                            <input id='tag-${value}-i' name='tags[]' value='${value}' type='hidden' ${disabled}/>
                                            ${label} <span class='badge badge-primary'>{$counts[$value]}</span>
                                        </button>";
                                    }
                                ]);
                        echo $renderFacetToggle(count($result['facets']['tags']['options']));
                    }
                        ?>
                    </div>
                <?php if ($edit_perm): ?>
                    <div class="facet-row">
                        <div class="facet-header grey-text">
                            <i class="fas fa-glasses"></i> <strong>Reading status</strong>
                            <?php if (! empty($result['facets']['rd_status']['counts'])): ?>
                                <i id="viz-rd-status" class="fa-solid fa-chart-pie main-green" role="button" tabindex="0" title="Show reading status chart" aria-label="Show reading status chart" data-toggle="modal" data-target="#rd-status-stats-modal" style="cursor: pointer; margin-left: 5px;"></i>
                            <?php endif; ?>
                            <?= (! empty($selected_rd_status)) ? ' <button type="button" class="btn btn-xs" onclick="clearFacet(\'rd_status[]\')">clear <i role="button" class="fa-solid fa-xmark"></i></button>' : ''?><br/>
                        </div>
                        <?php if (count($result['facets']['rd_status']['counts']) == 0) { ?>
                            <span id="rd_status-facet-items">-</span>
                        <?php } else {
                            $counts = $result['facets']['rd_status']['counts'];

                            echo Html::checkboxList('roles', $selected_rd_status, $result['facets']['rd_status']['options'], [
                                    'id' => 'rd_status-facet-items',
                                    'style' => ['display' => 'inline'],
                                    'item' => function ($index, $label, $name, $checked, $value) use ($counts, $edit_perm, $facetPreviewLimit) {
                                        $btn_class = ($checked) ? 'btn-success' : 'btn-default';
                                        $disabled = ($checked) ? '' : 'disabled=disabled';
                                        $btn_disabled = '';
                                        $hidden_class = ($index >= $facetPreviewLimit && ! $checked) ? ' facet-item-hidden' : '';

                                        return "<button id='rd_status-${value}' type='button' class='btn btn-xs ${btn_class} facet-item${hidden_class}' ${btn_disabled}>
                                            <input id='rd_status-${value}-i' name='rd_status[]' value='${value}' type='hidden' ${disabled}/>
                                            ${label} <span class='badge badge-primary'>{$counts[$value]}</span>
                                        </button>";
                                    }
                                ]);
                            echo $renderFacetToggle(count($result['facets']['rd_status']['options']));
                        }
                        ?>
                    </div>
                <?php endif; ?>
                <div class="facet-row">
                        <div class="facet-header grey-text">
                            <i class="fas fa-lock-open" aria-hidden="true" title="Open access data"></i> <strong>Availability</strong><?= (! empty($selected_accesses)) ? ' <button type="button" class="btn btn-xs" onclick="clearFacet(\'accesses[]\')">clear <i role="button" class="fa-solid fa-xmark"></i></button>' : ''?><br/>
                        </div>
                        <?php if (count($result['facets']['accesses']['counts']) == 0) { ?>
                            <span id="access-facet-items">-</span>
                        <?php } else {
                            $counts = $result['facets']['accesses']['counts'];

                            echo Html::checkboxList('accesses', $selected_accesses, $result['facets']['accesses']['options'], [
                                    'id' => 'access-facet-items',
                                    'style' => ['display' => 'inline'],
                                    'item' => function ($index, $label, $name, $checked, $value) use ($counts, $edit_perm, $facetPreviewLimit) {
                                        $btn_class = ($checked) ? 'btn-success' : 'btn-default';
                                        $disabled = ($checked) ? '' : 'disabled=disabled';
                                        $btn_disabled = '';
                                        $label = $label['name'];
                                        $hidden_class = ($index >= $facetPreviewLimit && ! $checked) ? ' facet-item-hidden' : '';

                                        return "<button id='access-${value}' type='button' class='btn btn-xs ${btn_class} facet-item${hidden_class}' ${btn_disabled}>
                                            <input id='access-${value}-i' name='accesses[]' value='${value}' type='hidden' ${disabled}/>
                                            ${label} <span class='badge badge-primary'>{$counts[$value]}</span>
                                        </button>";
                                    }
                                ]);
                            echo $renderFacetToggle(count($result['facets']['accesses']['options']));
                        }
                        ?>
                </div>
                <div class="facet-row">
                            <div class="facet-header grey-text">
                                <i class="fas fa-cube" aria-hidden="true" title="Work types"></i> <strong>Work type</strong><?= (! empty($selected_types)) ? ' <button type="button" class="btn btn-xs" onclick="clearFacet(\'types[]\')">clear <i role="button" class="fa-solid fa-xmark"></i></button>' : ''?><br/>
                            </div>
                            <?php if (count($result['facets']['types']['counts']) == 0) { ?>
                                <span id="types-facet-items">-</span>
                            <?php } else {
                            $counts = $result['facets']['types']['counts'];

                            echo Html::checkboxList('types', $selected_types, $result['facets']['types']['options'], [
                                        'id' => 'type-facet-items',
                                        'style' => ['display' => 'inline'],
                                        'item' => function ($index, $label, $name, $checked, $value) use ($counts, $edit_perm, $facetPreviewLimit) {
                                            $btn_class = ($checked) ? 'btn-success' : 'btn-default';
                                            $disabled = ($checked) ? '' : 'disabled=disabled';
                                            $btn_disabled = '';
                                            $label = $label['name'];
                                            $hidden_class = ($index >= $facetPreviewLimit && ! $checked) ? ' facet-item-hidden' : '';

                                            return "<button id='type-${value}' type='button' class='btn btn-xs ${btn_class} facet-item${hidden_class}' ${btn_disabled}>
                                                <input id='type-${value}-i' name='types[]' value='${value}' type='hidden' ${disabled}/>
                                                ${label} <span class='badge badge-primary'>{$counts[$value]}</span>
                                            </button>";
                                        }
                                    ]);
                            echo $renderFacetToggle(count($result['facets']['types']['options']));
                        }
                            ?>
                        </div>
            </div>
        </div>
        </div>
    </div>
    </div>

    <div class="<?= $edit_perm ? 'main-content' : '' ?>">
    <?php ActiveForm::end(); ?>

    <div class='row'>
        <div id="loading_results" class="col-md-offset-4 col-md-4 text-center">
            <i class="fa fa-spinner fa-pulse fa-3x fa-fw"></i> <br/><br/>
            Loading publications (it may take a couple of seconds)...
        </div>
    </div>
    <?php if ($papers_num > 0): ?>
        <div id="publications">
            <div class='row readings-results-toolbar'>
                <div class='col-md-4 col-sm-12 text-left results-header readings-results-left'
                     id="readings-results-count"
                     data-total-count="<?= (int) $result['pagination']->totalCount ?>"
                     data-page-size="<?= (int) $result['pagination']->pageSize ?>"
                     data-page-param="<?= Html::encode($result['pagination']->pageParam) ?>">
                    <span class="js-readings-results-label">
                        <?= Yii::$app->formatter->asDecimal($result['pagination']->totalCount, 0) ?> results
                        <?php if ($result['pagination']->pageCount > 1): ?>
                            (<?= Yii::$app->formatter->asDecimal($result['pagination']->pageCount, 0) ?> pages)
                        <?php endif; ?>
                    </span>
                </div>
                <div class='col-md-4 col-sm-12 text-center readings-results-center' id="readings-results-pager"><?= LinkPager::widget([
                    'pagination' => $result['pagination'],
                    'maxButtonCount' => 5,
                    'options' => ['class' => 'pagination bip-link-pager']
                ]); ?></div>
                <div class='col-md-4 col-sm-12 text-right readings-results-right'>
                    <i class="fa-solid fa-arrow-down-wide-short"></i>
                    <?= Html::dropDownList('sort', $sort_field, $orderings, [
                        'id' => 'sort-dropdown',
                        'form' => 'scholar-form',
                    ]) ?>
                </div>
            </div>
            <div id='results_tbl' class='row'>
                <?php foreach ($papers as $paper) {
                        $pid = (int) $paper['internal_id'];
                        echo ResultItem::widget([
                        'impact_indicators' => $impact_indicators,
                        'internal_id' => $paper['internal_id'],
                        'edit_perm' => $edit_perm,
                        'doi' => $paper['doi'],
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
                        'notes' => $paper['notes'],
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
                        'own_reading_lists' => $edit_perm ? $own_reading_lists : [],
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
        </div>
        <?php else: ?>
            <p class="text-center grey-text reading-list-empty-message"><?php if (isset($current_reading_list)): ?>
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
<?php if ($canShowReadingListsSidebar): ?>
</div>
<?php endif; ?>
</div>

<?php
    Modal::begin(['options' => ['class' => 'modal fade', 'id' => 'text-editor-modal'],
                    'size' => 'modal-lg',
                    'closeButton' => false,
                    'clientOptions' => ['backdrop' => 'static', 'keyboard' => false]
                ]);

    echo '
        <span id="loading-notes-message" style = "display:none;">
            <center><i class="fa fa-spinner fa-pulse fa-3x fa-fw"></i><br/><br/>
            Loading (it may take a couple of seconds)...</center>
        </span> ';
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
            <?php if ($canCreateListFromFilters): ?>
                <div id="seed-from-library-note" class="alert alert-warning" role="alert" style="margin-bottom:0; display:none;">
                    All <strong><?= Yii::$app->formatter->asDecimal($libraryResultCount, 0) ?></strong>
                    filtered paper<?= $libraryResultCount === 1 ? '' : 's' ?>
                    currently matching your filters will be added to this list.
                </div>
            <?php endif; ?>
            <input id="new_reading_list_default_sort" name="new_reading_list_default_sort" type="hidden" value="<?= Html::encode($sort_field) ?>" />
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
