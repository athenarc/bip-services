<?php

use app\components\Annotations;
use app\components\ArticleHelper;
use app\components\HtmlContentSanitizer;
use app\components\BookmarkIcon;
use app\components\ConceptPopover;
use app\components\ImpactIcons;
use app\components\ReproducibilityBadges;
use app\models\Article;
use app\models\Involvement;
use app\models\Notes;
use yii\helpers\Html;
use yii\helpers\Url;

$item = $this->context;

?>

<div id="res_<?= $item->internal_id ?>" class="panel panel-default text-left">
    <div class="panel-heading">
        <div class="row">
            <!-- title -->
            <div id="res_<?= $item->internal_id ?>_t" class="col-md-8 col-lg-9 <?= (! empty($item->retracted)) ? 'retraction-alert' : ''?>"

                <?php if (strlen($item->title) > 90) { ?> title="<?= $item->title ?>" <?php } ?>>

                <?php
                    $showBookmark = isset($item->show['bookmark']) && $item->show['bookmark'] &&
                        (! isset($item->edit_perm) || (isset($item->edit_perm) && $item->edit_perm));
                    $bookmarkWithMenu = $showBookmark && ! empty($item->bookmark_with_menu) && ! Yii::$app->user->isGuest;
                    $showListMenu = ! Yii::$app->user->isGuest && ! empty($item->own_reading_lists) && ! $bookmarkWithMenu;
                ?>
                <?php if ($showBookmark): ?>
                    <!-- bookmark (+ combined reading-lists menu on Finder) -->
                    <span class="bookmark-item" style="cursor: pointer;">
                    <?= BookmarkIcon::widget([
                            'user_liked' => $item->user_id,
                            'user_logged' => Yii::$app->user->id,
                            'id_bookmark' => $item->internal_id,
                            'with_menu' => $bookmarkWithMenu,
                            'own_reading_lists' => $item->own_reading_lists ?: [],
                            'paper_reading_list_ids' => $item->paper_reading_list_ids ?: [],
                            'current_reading_list_id' => $item->current_reading_list_id ?? null,
                            'show_add_new_list' => ! empty($item->show_add_new_list),
                        ]);
                    ?>
                    </span>
                <?php endif; ?>
                <?php if ($showListMenu): ?>
                    <span class="dropdown reading-list-paper-dropdown">
                        <a href="#" class="grey-link dropdown-toggle" data-toggle="dropdown" title="Add to reading list" aria-haspopup="true" aria-expanded="false">
                            <i class="fa-solid fa-list"></i>
                        </a>
                        <ul class="dropdown-menu reading-list-paper-menu grey-text" data-paper-id="<?= (int) $item->internal_id ?>">
                            <li class="dropdown-header reading-list-paper-menu-header main-green">Organise in lists</li>
                            <?php foreach ($item->own_reading_lists as $rl): ?>
                                <?php
                                    $checked = in_array((int) $rl->id, array_map('intval', $item->paper_reading_list_ids ?: []), true);
                                    $isCurrent = ! empty($item->current_reading_list_id) && (int) $rl->id === (int) $item->current_reading_list_id;
                                ?>
                                <li>
                                    <label class="reading-list-paper-option grey-text">
                                        <input type="checkbox"
                                               class="js-reading-list-paper-toggle"
                                               data-reading-list-id="<?= (int) $rl->id ?>"
                                               data-paper-id="<?= (int) $item->internal_id ?>"
                                               <?= $checked ? 'checked' : '' ?> />
                                        <span class="reading-list-paper-option-text">
                                            <?php if ($isCurrent): ?><span class="reading-list-paper-current-label">(THIS LIST)</span> <?php endif; ?><?= Html::encode($rl->title) ?>
                                        </span>
                                    </label>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </span>
                <?php endif; ?>
                <?php if (! empty($item->can_remove_from_list) && ! empty($item->current_reading_list_id)): ?>
                    <a href="#"
                       class="grey-link js-bookmark-remove-from-list reading-list-remove-from-list-btn"
                       data-reading-list-id="<?= (int) $item->current_reading_list_id ?>"
                       data-paper-id="<?= (int) $item->internal_id ?>"
                       title="Remove from this list"
                       aria-label="Remove from this list"><i class="fa-solid fa-square-minus" aria-hidden="true"></i></a>
                <?php endif; ?>
                <?php
                    $params = ['id' => ArticleHelper::detailsId($item->doi, $item->openaire_id)];

                    if (isset($item) && isset($item->space_url_suffix)) {
                        $params['space_url_suffix'] = $item->space_url_suffix;
                    }
                    $url = Url::to(array_merge(['site/details'], $params));
                ?>
                <?= Html::a(
                    Yii::$app->bipstring->lowerize(Yii::$app->bipstring->shortenString($item->title, 180)) . ' <small><i class="fa fa-info-circle" aria-hidden="true"></i></small>',
                    $url,
                    ['class' => 'main-green', 'title' => 'Show details', 'target' => '_blank']
                ); ?>
                <?php if (! empty($item->retracted)): ?>
                    <i class="retraction-alert fa fa-exclamation-triangle" title="This article has been retracted"></i>
                <?php endif; ?>
            </div>

            <div class="col-md-4 col-lg-3 text-right">
                <div class="version-impact-icons-wrapper">
                    <?php if ($item->has_dataset || $item->has_software): ?>
                        <span class="indicator-group repro-group">
                            <?= ReproducibilityBadges::widget([
                                'has_dataset' => $item->has_dataset ?? false,
                                'has_software' => $item->has_software ?? false,
                            ]); ?>
                        </span>
                    <?php endif; ?>
                    
                    <span class="indicator-group impact-group">
                        <?= ImpactIcons::widget(['popularity_class' => $item->pop_class,
                                            'influence_class' => $item->inf_class,
                                            'impulse_class' => $item->imp_class,
                                            'cc_class' => $item->cc_class,
                                            'popularity_score' => $item->pop_score,
                                            'influence_score' => $item->inf_score,
                                            'impulse_score' => $item->imp_score,
                                            'cc_score' => $item->cc_score,
                                            'impact_indicators' => $item->impact_indicators,
                                            'indirect_cc_score' => Article::resolveIndirectCcScore(
                                                $item->type ?? null,
                                                $item->software_metadata ?? null
                                            ),
                                            ]);?>
                    </span>
                </div>
            </div>
        </div>
    </div>


    <div class="panel-body">

        <!-- authors -->
        <div id="res_<?= $item->internal_id ?>_a" class="grey-text" <?php if (strlen($item->authors) > 100) { ?> title="<?= $item->authors ?>" <?php } ?>>
            <i class="fa-solid fa-user-group fa-fw" title="Authors"></i> <?= (trim($item->authors) == '') ? 'N/A' : Yii::$app->bipstring->shortenString($item->authors, 100) ?>
        </div>
        <div>
            <!-- venue -->
            <span id="res_<?= $item->internal_id ?>_j" class="grey-text" <?php if (strlen($item->journal) > 100) { ?> title="<?= $item->journal ?>" <?php } ?>>
            <i class="fa-solid fa-book fa-fw" title="Venue"></i> <?= (trim($item->journal) == '') ? 'N/A' : Yii::$app->bipstring->shortenString($item->journal, 100) ?>
            </span>&middot;

            <!-- year -->
            <span id="res_<?= $item->internal_id ?>_y" class="grey-text">
                <?= empty($item->year) ? 'N/A' : $item->year ?>
            </span>
        </div>
        <?php if (isset($item->show['concepts']) && $item->show['concepts'] && ! empty($item->concepts)): ?>
        <!-- concepts -->
            <div id="res_<?= $item->internal_id ?>_conc" class="tag-region grey-text">
                <div class="bootstrap-tagsinput">
                    <i class="fa-solid fa-atom fa-fw" aria-hidden="true" title="Topics"></i>
                    <?php
                    foreach ($item->concepts as $concept) {
                        $topic_id = (string) ($concept['id'] ?? '');
                        $data_content = ConceptPopover::widget([
                            'concept' => $concept,
                            'paper_id' => $item->internal_id,
                            'list_id' => $item->contribution_list_id ?? null,
                            'can_report_topic' => ! empty($item->edit_perm),
                            'profile_owner_user_id' => $item->profile_owner_user_id ?? null,
                        ]);
                        $concept_display_name = (string) ($concept['display_name'] ?? ''); ?>
                            <span class="tag label scholar-topic-tag<?= ! empty($concept['reported_irrelevant']) ? ' topic-reported' : '' ?>" data-paper-id="<?= (int) $item->internal_id ?>" data-topic-id="<?= Html::encode($topic_id) ?>">
                                <span class="scholar-topic-label" style="<?= ! empty($concept['reported_irrelevant']) ? 'text-decoration: line-through; opacity: 0.6;' : '' ?>" role="button" data-toggle="popover" data-placement="auto" title="<b><?= Html::encode($concept_display_name) ?> </b>" data-content="<?= Html::encode($data_content) ?>"><?= Html::encode($concept_display_name) ?></span>
                                <span class= "concept-confidence" title = "Confidence: <?= round($concept['concept_score'], 2) ?>" ><i class="fa-concept-confidence fa-solid fa-circle" style = "background-image: linear-gradient(to right, var(--main-color) <?= 100 * round($concept['concept_score'], 2) ?>%, #ddd 0%);"></i></span>
                                <span class="concept-divider"> | </span>
                                <?= ImpactIcons::widget([
                                    'popularity_class' => $concept['pop_class'],
                                    'influence_class' => $concept['inf_class'],
                                    'impulse_class' => $concept['imp_class'],
                                    'cc_class' => $concept['cc_class'],
                                    'popularity_score' => $item->pop_score,
                                    'influence_score' => $item->inf_score,
                                    'impulse_score' => $item->imp_score,
                                    'cc_score' => $item->cc_score,
                                    'impact_indicators' => $item->impact_indicators,
                                ]); ?>
                            </span>
                        <?php
                    } ?>
                </div>
            </div>
        <?php endif; ?>
        <?php if (isset($item->show['pubmed_types']) && $item->show['pubmed_types'] && ! empty($item->pubmed_types)): ?>
            <!-- pubmed_types -->
                <div id="res_<?= $item->internal_id ?>_pub" class="tag-region grey-text">
                    <div class="bootstrap-tagsinput">
                    <i class="fa-solid fa-book-medical fa-fw" aria-hidden="true" title="NLM types"></i>

                        <?php foreach ($item->pubmed_types as $pubmed_type) { ?>
                                <span class="tag label">
                                    <span ><?= $pubmed_type['name'] ?> </span>
                                </span>
                            <?php } ?>

                    </div>
                </div>
        <?php endif; ?>
        <?php
            // Software metadata row: code repo, version, license, workflow class, PR count
            // PR counts only when a code_repo URL is available (matching requires it).
            $software_segments = [];
            $codeRepos = Article::softwareCodeRepos($item->software_metadata);
            $hasCodeRepo = ! empty($codeRepos);

            if ($hasCodeRepo) {
                $repoLinks = [];

                foreach ($codeRepos as $codeRepo) {
                    $repoLinks[] = Html::a(
                        Html::encode($codeRepo),
                        $codeRepo,
                        ['target' => '_blank', 'class' => 'grey-link version-code-repo']
                    );
                }

                $software_segments[] =
                    '<i class="fa fa-code-branch fa-fw" aria-hidden="true" title="Code Repository"></i> '
                    . implode(', ', $repoLinks);

                if (! empty($item->software_metadata['version'])) {
                    $software_segments[] = '<span>'
                        . '<i class="fa fa-tag fa-fw" aria-hidden="true" title="Version"></i> '
                        . Html::encode($item->software_metadata['version'])
                        . '</span>';
                }

                if (! empty($item->software_metadata['license'])) {
                    $software_segments[] = '<span>'
                        . '<i class="fa fa-file-contract fa-fw" aria-hidden="true" title="License"></i> '
                        . Html::encode($item->software_metadata['license'])
                        . '</span>';
                }
            }

            if (! empty($item->workflow_class)) {
                $software_segments[] = '<span id="res_' . $item->internal_id . '_wfc" title="Workflow type (WorkflowHub)">'
                    . '<i class="fa fa-diagram-project fa-fw" aria-hidden="true"></i> '
                    . Html::encode($item->workflow_class) . ' workflow'
                    . '</span>';
            }

            if ($hasCodeRepo && ! empty($item->apicuron_pr_count) && ! empty($item->apicuron_prs)) {
                $prCount = (int) $item->apicuron_pr_count;
                $prLabel = $prCount . ' Pull request' . ($prCount === 1 ? '' : 's');
                $prPopover = \app\components\ApicuronPrsPopover::widget([
                    'prs' => $item->apicuron_prs,
                    'resource_id' => $item->apicuron_resource_id,
                ]);
                $software_segments[] =
                    '<span class="grey-link apicuron-prs-trigger" role="button"'
                    . ' data-toggle="popover" data-placement="auto" data-html="true"'
                    . ' title="<b>' . Html::encode($prLabel) . '</b>"'
                    . ' data-content="' . Html::encode($prPopover) . '">'
                    . '<i class="fa-solid fa-code-pull-request fa-fw" aria-hidden="true"></i> '
                    . Html::encode($prLabel)
                    . '</span>';
            }
        ?>
        <?php if (! empty($software_segments)): ?>
            <div class="tag-region grey-text">
                <div class="bootstrap-tagsinput">
                    <?= implode('&nbsp;&middot;&nbsp;', $software_segments) ?>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (isset($item->show['relations']) && $item->show['relations']): ?>
            <!-- relations -->
            <?php if (! empty($item->relations)): ?>
                <div id="res_<?= $item->internal_id ?>_rel" class="tag-region grey-text">
                    <div class="bootstrap-tagsinput">
                    <i class="fa-solid fa-paperclip fa-fw" aria-hidden="true" title="Relations"></i>

                    <?php foreach ($item->relations as $relation) { ?>
                        <span class="tag label">
                            <span role="button" href="<?= Url::to(['site/get-relations-data', 'target_dois' => $relation['target_dois'], 'source_internal_id' => $item->internal_id]) ?>" data-toggle="modal" data-remote="false" modal-title="Related works" data-target="#relations-modal"><?= $relation['type'] ?> <span class="badge badge-primary" style ="top: -1px;padding: 1px 5px; position: relative;"><?= count($relation['target_dois'])?></span></span>
                        </span>
                    <?php } ?>

                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <!-- annotations -->
        <?php if (isset($item->show['annotations']) && $item->show['annotations']): ?>
            <?= Annotations::widget([
                'annotations' => $item->annotations ?? [],
                'internal_id' => $item->internal_id,
                'space_annotation_db' => $item->space_annotation_db,
                'space_url_suffix' => $item->space_url_suffix,
                'enable_like_dislike_annotations' => $item->enable_like_dislike_annotations ?? false,
            ]) ?>
        <?php endif; ?>

        <!-- tags -->
        <?php if (isset($item->show['tags']) && $item->show['tags']): ?>

            <div class="tag-region grey-text">
                <?php if ($item->edit_perm): ?>
                    <input name="res_<?= $item->internal_id ?>_tags" class="tag-options" value="<?= $item->tags ?>" type="text" data-role="tagsinput" placeholder="+" autocomplete="off">
                <?php else: ?>
                    <div class="bootstrap-tagsinput">
                        <i class="fa fa-tags fa-fw" aria-hidden="true" title="User-provided tags"></i>
                        <?php
                        if (empty($item->tags)) {
                            echo '-';
                        } else {
                            foreach (explode(',', $item->tags) as $tag) { ?>
                                <span class="tag label"><?= $tag ?></span>
                            <?php }
                        } ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($item->show['involvement']) && $item->show['involvement']): ?>

            <?php if ($item->edit_perm): ?>
                <div class="involvement-region grey-text"<?= isset($item->contribution_list_id) ? ' data-contribution-list-id="' . (int) $item->contribution_list_id . '"' : '' ?>>
                    <i class="fa fa-briefcase fa-fw" aria-hidden="true" title="<?= Involvement::getContributionHoverText($item->type) ?>"></i>
                    <?php
                        foreach ($item->involvements as $value => $field) {
                            $options_inv[$value] = ['data-content' => "<span class='label involvement'>${field}</span>"];
                        }

                        echo Html::dropDownList('res_' . $item->internal_id . '_inv', $item->involved, $item->involvements, [
                            'class' => 'selectpicker involvement-dropdown',
                            'multiple' => '',
                            'data-live-search' => 'false',
                            'title' => '',
                            'data-style' => 'btn-sm',
                            'data-size' => '7',
                            'data-multiple-separator' => ' ',
                            'data-dropup-auto' => 'false',
                            'data-container' => 'body',
                            'data-width' => 'fit',
                            'style' => 'display:none',
                            'options' => $options_inv
                        ]);
                    ?>
                </div>
            <?php else: ?>
                <div class="tag-region grey-text">
                    <div class="bootstrap-tagsinput">
                        <i class="fa fa-briefcase fa-fw" aria-hidden="true" title="<?= Involvement::getContributionHoverText($item->type) ?>"></i>
                        <?php if (empty($item->involved)) : ?>
                            <span style= "margin-left:5px;">-</span>
                        <?php else : ?>
                            <?php foreach ($item->involved as $inv) { ?>
                                <span class="tag label"><?= $item->involvements[$inv] ?></span>
                            <?php } ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- reading-status -->
        <?php if (isset($item->show['reading_status']) && $item->show['reading_status'] && $item->edit_perm): ?>
            <div class="rd_status-region grey-text">
                <i class="fas fa-glasses fa-fw" aria-hidden="true" title="Reading status"></i>
                <?php
                    echo Html::dropDownList('res_' . $item->internal_id . '_reading-status', $item->reading_status, $item->reading_status_choices, [
                        'class' => 'reading-status reading-status-color',
                        'data-color' => $item->reading_status,
                    ]);
                ?>
            </div>
        <?php endif; ?>

    </div>
    <div class="panel-footer">
        <div class="result-footer grey-text">

            <!-- openess -->
            <div class="flex-b-18 no-white-space text-center">
                <span>
                    <i class="fa-solid <?= Yii::$app->params['openness'][$item->is_oa]['icon_class'] ?>" aria-hidden="true" title = "<?= Yii::$app->params['openness'][$item->is_oa]['name'] ?>"></i> <?= Yii::$app->params['openness'][$item->is_oa]['name'] ?>
                </span>
            </div>

            <!-- work type -->
            <div class="flex-b-18 no-white-space text-center">
                <span>
                    <i class="fa-solid <?= Yii::$app->params['work_types'][$item->type]['icon_class'] ?>" aria-hidden="true" title = "<?= Yii::$app->params['work_types'][$item->type]['title'] ?>"></i> <?= Yii::$app->params['work_types'][$item->type]['name']?>
                </span>
            </div>


            <?php if (isset($item->show['search_context']) && $item->show['search_context']): ?>
                <!-- search context -->
                <div class="flex-b-18 no-white-space text-center">
                    <a class="context-popup-link btn btn-default btn-xs fs-inherit grey-link"  data-target="#context-modal" data-toggle="modal" href="#modal" title="Show keyword matches">
                        <i class="fa fa-eye" aria-hidden="true"></i> Keyword matches
                    </a>

                    <!-- this is displayed in the content of the context modal -->
                    <div id="res_<?= $item->internal_id ?>_context" class="kwd-context title">
                        <?php if (! empty($item->search_context['author'])) { ?>
                            <span class="context-list-title">Author:</span>
                            <ul>
                            <?php foreach ($item->search_context['author'] as $context) {
                    echo '<li>' . $context . '</li>';
                } ?>
                            </ul>
                        <?php }

                        if (! empty($item->search_context['title'])) { ?>
                            <span class="context-list-title">Title:</span>
                            <ul>
                            <?php foreach ($item->search_context['title'] as $context) {
                            echo '<li>' . $context . '</li>';
                        } ?>
                            </ul>
                        <?php }

                        if (! empty($item->search_context['abstract'])) { ?>
                            <span class="context-list-title">Abstract:</span>
                            <ul>
                            <?php foreach ($item->search_context['abstract'] as $context) {
                            echo '<li>' . $context . '</li>';
                        } ?>
                            </ul>
                        <?php  }
                        ?>
                    </div>
                </div>
            <?php endif; ?>


            <?php $canPrivateNote = $item->can_private_note ?? $item->edit_perm; ?>
            <?php if (isset($item->show['notes']) && $item->show['notes'] && $canPrivateNote): ?>
                <!-- notes -->
                <div class="flex-b-18 no-white-space text-center notes-slot" id="notes-slot-<?= $item->internal_id ?>">
                    <?php
                        $hasNotes = Notes::hasContent($item->notes);
                        $notesUrl = Url::to(['/library/load-notes', 'paper_id' => $item->internal_id]);
                    ?>
                    <?php if ($hasNotes): ?>
                        <div class="dialog-balloon-wrapper note-bubble-wrapper">
                            <a class="show-notes note-symbol-btn" id="notes-<?= $item->internal_id ?>" href="<?= $notesUrl ?>" title="Click to edit note" aria-label="View and edit note" data-toggle="modal" data-target="#text-editor-modal">
                                <i class="fa-solid fa-note-sticky"></i>
                            </a>
                            <div class="dialog-balloon dialog-balloon--comic dialog-balloon--top comic-note-bubble" role="tooltip" aria-hidden="true">
                                <div class="dialog-balloon-bridge comic-note-bubble-bridge"></div>
                                <div class="dialog-balloon-header comic-bubble-header">
                                    <span class="dialog-balloon-title comic-bubble-title"><i class="fa-solid fa-note-sticky"></i> Note</span>
                                    <span class="dialog-balloon-hint comic-bubble-hint">Click to edit</span>
                                </div>
                                <div class="dialog-balloon-body comic-bubble-body"><?= HtmlContentSanitizer::purify($item->notes) ?></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a class="show-notes note-btn note-btn-add btn btn-default btn-xs fs-inherit" id="notes-<?= $item->internal_id ?>" href="<?= $notesUrl ?>" title="Add note" data-toggle="modal" data-target="#text-editor-modal">
                            <i class="fa-solid fa-plus note-add-icon"></i> Note
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (! empty($item->show_list_note) && ! empty($item->current_reading_list_id)): ?>
                <?= $this->render('_list_note_slot', [
                    'paper_id' => (int) $item->internal_id,
                    'reading_list_id' => (int) $item->current_reading_list_id,
                    'list_note' => $item->list_note,
                    'can_edit' => ! empty($item->can_edit_list_note),
                ]) ?>
            <?php endif; ?>

            <?php if (isset($item->show['comparison']) && $item->show['comparison']): ?>
                <!-- comparison -->
                <div class="flex-b-18 no-white-space text-center">
                    <span id="res_<?= $item->internal_id ?>_comp" class="selected-after-click" style="cursor: pointer;" title="Select for comparison"><i class="fa-solid fa-down-left-and-up-right-to-center"></i> Compare</span>
                </div>
            <?php endif; ?>

            <?php
                // Finder (search context): always reserve a 4th col for versions (empty if none).
                // Library / other views: keep 3 footer cols; only add versions when present.
                $hasVersions = ! empty($item->dois_num) && $item->dois_num > 1;
                $reserveVersionsSlot = ! empty($item->show['search_context']);
            ?>
            <?php if ($reserveVersionsSlot || $hasVersions): ?>
                <div class="flex-b-18 no-white-space text-center">
                    <?php if ($hasVersions): ?>
                        <?php
                            $versionsCount = (int) $item->dois_num;
                            $versionsLabel = $versionsCount . ' ' . ($versionsCount === 1 ? 'version' : 'versions');
                        ?>
                        <a href="<?= Url::to(['site/get-versions', 'openaire_id' => $item->openaire_id]) ?>"
                           modal-title="<i class=&quot;fas fa-clone&quot; aria-hidden=&quot;true&quot;></i> Other versions"
                           data-remote="false"
                           data-toggle="modal"
                           data-target="#versions-modal"
                           class="btn btn-default btn-xs fs-inherit grey-link version-link"
                           title="<?= Html::encode($versionsLabel) ?>"
                           aria-label="<?= Html::encode($versionsLabel) ?>">
                            <i class="fas fa-clone" aria-hidden="true"></i> <?= Html::encode($versionsLabel) ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php
            // Show like/dislike buttons if:
            // 1. User is logged in
            // 2. Feature is enabled for the space
            $show_like_dislike = ! Yii::$app->user->isGuest &&
                ($item->enable_like_dislike_records ?? false);
            ?>
            <?php if ($show_like_dislike): ?>
                <!-- like/dislike (relevant/irrelevant) buttons -->
                <div class="flex-b-18 no-white-space text-center">
                    <div class="like-dislike-buttons" data-paper-id="<?= $item->internal_id ?>" data-paper-rank="<?= $item->paper_rank ?? '' ?>">
                        <?php
                        // Determine button states based on user_vote_record
                        $base_btn_class = 'btn btn-default btn-xs fs-inherit grey-link';
                        $active_btn_class = 'btn btn-default btn-xs fs-inherit grey-link';
                        $active_style = 'style="background-color: var(--main-color); color: white;"';

                        $like_class = $base_btn_class;
                        $dislike_class = $base_btn_class;
                        $like_style = '';
                        $dislike_style = '';

                        if (isset($item->user_vote_record)) {
                            if ($item->user_vote_record === 'like') {
                                $like_class = $active_btn_class . ' active-like';
                                $like_style = $active_style;
                            } elseif ($item->user_vote_record === 'dislike') {
                                $dislike_class = $active_btn_class . ' active-dislike';
                                $dislike_style = $active_style;
                            }
                        }
                        ?>
                        <button class="btn-like <?= $like_class ?>" type="button" title="This result is relevant to my search" <?= $like_style ?>>
                            <i class="fa-solid fa-check"></i>
                        </button>
                        <button class="btn-dislike <?= $dislike_class ?>" type="button" title="This result is irrelevant to my search" <?= $dislike_style ?>>
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>