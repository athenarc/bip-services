<?php

use app\components\ArticleHelper;
use app\components\HtmlContentSanitizer;
use app\components\ConceptPopover;
use app\components\ImpactIcons;
use app\models\Article;
use app\models\Involvement;
use app\models\Notes;
use yii\helpers\Html;
use yii\helpers\Url;

$item = $this->context;

?>

<div id="res_<?= $item->internal_id ?>" class="panel">
    <div class="panel-heading">

        <!-- title -->
        <div id="res_<?= $item->internal_id ?>_t" class="<?= (! empty($item->retracted)) ? 'retraction-alert' : ''?>"

            <?php if (strlen($item->title) > 90) { ?> title="<?= $item->title ?>" <?php } ?>>
            <?php
                $params = ['id' => ArticleHelper::detailsId($item->doi, $item->openaire_id)];

                if (isset($item) && isset($item->space_url_suffix)) {
                    $params['space_url_suffix'] = $item->space_url_suffix;
                }
                $url = Url::to(array_merge(['site/details'], $params));
            ?>
            <?= Html::a(
                Yii::$app->bipstring->lowerize(Yii::$app->bipstring->shortenString($item->title, 180)),
                $url,
                ['class' => 'main-green', 'title' => 'Show details', 'target' => '_blank']
            ); ?>
            <?php if (! empty($item->retracted)): ?>
                <i class="retraction-alert fa fa-exclamation-triangle" title="This article has been retracted"></i>
            <?php endif; ?>
        </div>

        <div>
            <?php if (! empty($item->dois_num) && $item->dois_num > 1): ?>
                    <a href="<?= Url::to(['site/get-versions', 'openaire_id' => $item->openaire_id]) ?>" modal-title="<i class=&quot;fas fa-clone&quot; aria-hidden=&quot;true&quot;></i> Other versions" data-remote="false" data-toggle="modal" data-target="#versions-modal" class="grey-link" style="font-size:75%">
                        <i class="fas fa-clone" aria-hidden="true"></i> <?= $item->dois_num ?></a>
            <?php endif; ?>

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
                                'for_print' => true
                                ]);?>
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
        <?php
            $pdfVisibleConcepts = array_values(array_filter($item->concepts ?? [], static function ($concept) {
                return empty($concept['reported_irrelevant']);
            }));
        ?>
        <?php if (isset($item->show['concepts']) && $item->show['concepts'] && ! empty($pdfVisibleConcepts)): ?>
        <!-- concepts -->
            <div id="res_<?= $item->internal_id ?>_conc" class="tag-region grey-text">
                <div class="bootstrap-tagsinput">
                    <i class="fa-solid fa-atom fa-fw" aria-hidden="true" title="Topics"></i>
                    <?php
                    foreach ($pdfVisibleConcepts as $concept) { ?>
                            <span class="tag label">
                                <?php $data_content = ConceptPopover::widget(['concept' => $concept]);?>
                                <span role="button" data-toggle="popover" data-placement="auto" title="<b><?= $concept['display_name'] ?> </b>" data-content="<?= $data_content ?>"><?= $concept['display_name'] ?></span>
                                <?php
                                    $concept_score = round($concept['concept_score'], 2) * 100; // Convert score to percentage
                                ?>
                                <span class="concept-confidence-container">
                                    <span class="concept-confidence-fill" style="width: <?= $concept_score ?>%;"></span>
                                </span>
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
                                ]);?>
                            </span>
                        <?php } ?>
                </div>
            </div>
        <?php endif; ?>
        <?php if (isset($item->show['relations']) && $item->show['relations']): ?>
            <!-- relations -->
            <?php if (! empty($item->relations)): ?>
                <div id="res_<?= $item->internal_id ?>_rel" class="tag-region grey-text">
                    <i class="fa-solid fa-paperclip fa-fw" aria-hidden="true" title="Relations"></i>

                    <?php foreach ($item->relations as $relation) { ?>
                        <span class="tag">
                            <span role="button" href="<?= Url::to(['site/get-relations-data', 'target_dois' => $relation['target_dois'], 'source_internal_id' => $item->internal_id]) ?>" data-toggle="modal" data-remote="false" modal-title="Related works" data-target="#relations-modal"><?= $relation['type'] ?> <span class="badge badge-primary" style ="top: -1px;padding: 1px 5px; position: relative;"><?= count($relation['target_dois'])?></span></span>
                            
                        </span>
                    <?php } ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (isset($item->show['annotations']) && $item->show['annotations']): ?>
        <!-- annotations -->
            <?php if (! empty($item->annotations)): ?>
                <div id="res_<?= $item->internal_id ?>_annot" class="tag-region grey-text">
                    <i class="fa-solid fa-circle-nodes fa-fw" aria-hidden="true" title="Annotations"></i>

                    <?php foreach ($item->annotations as $annotation) { ?>
                        <span class="tag label">
                            <?= $annotation['label'] ?>
                            <?php if (! empty($annotation['annotation_color'])):?>
                                <span><i class="fa-solid fa-circle" style = "background-color:transparent;color:<?= $annotation['annotation_color'] ?>"></i></span>
                            <?php endif; ?>
                        </span>
                    <?php } ?>
                </div>
            <?php endif; ?>


        <?php endif; ?>

        <?php if (! empty($item->software_metadata['code_repo']) && ! empty($item->apicuron_pr_count)): ?>
            <div class="tag-region grey-text apicuron-pr-count">
                <i class="fa-solid fa-code-pull-request fa-fw" aria-hidden="true" title="Pull requests"></i>
                <?= (int) $item->apicuron_pr_count ?>
                Pull request<?= ((int) $item->apicuron_pr_count === 1) ? '' : 's' ?>
            </div>
        <?php endif; ?>

        <!-- tags -->
        <?php if (isset($item->show['tags']) && $item->show['tags']): ?>

            <div class="tag-region grey-text">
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

        <?php if (isset($item->show['involvement']) && $item->show['involvement']): ?>
                <div class="tag-region grey-text">
                    <i class="fa fa-briefcase fa-fw" aria-hidden="true" title="<?= Involvement::getContributionHoverText($item->type) ?>"></i>
                    <?php if (empty($item->involved)) : ?>
                        <span style= "margin-left:5px;">-</span>
                    <?php else : ?>
                        <?php foreach ($item->involved as $inv) { ?>
                            <span class="tag label"><?= $item->involvements[$inv] ?></span>
                        <?php } ?>
                    <?php endif; ?>
                </div>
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

            <?php if (isset($item->show['notes']) && $item->show['notes'] && $item->edit_perm): ?>
                <!-- notes -->
                <div class="notes-slot" id="notes-slot-<?= $item->internal_id ?>">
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

            <?php if (isset($item->show['comparison']) && $item->show['comparison']): ?>
                <!-- comparison -->
                <div>
                    <span id="res_<?= $item->internal_id ?>_comp" class="selected-after-click" style="cursor: pointer;" title="Select for comparison"><i class="fa-solid fa-down-left-and-up-right-to-center"></i> Compare</span>
                </div>
            <?php endif; ?>

            <?php if (isset($item->show['copy_link']) && $item->show['copy_link']): ?>
                <!-- copy_link -->
                <div>
                    <!-- <a class="copy-link btn btn-default btn-xs fs-inherit grey-link" role = "button" target="_blank" href="<?=Url::to(['site/details', 'id' => $item->doi], true)?>" data-toggle="tooltip"> -->
                    <a class="copy-link btn btn-default btn-xs fs-inherit grey-link" role = "button" target="_blank" href="<?=Url::to(array_merge(['site/details'], $params), true)?>" data-toggle="tooltip">
                        <i class="fa-solid fa-copy" aria-hidden="true"></i> Copy Link
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>