<?php

use yii\helpers\Html;

$note_scope = $note_scope ?? 'private';
$is_list_note = $note_scope === 'list';
$is_readonly = ! empty($is_readonly);
$can_edit = $can_edit ?? true;
?>
<div class="modal-content">
    <div class="modal-header">
        <div style ="display:flex; justify-content:space-between">
            <div>
                <!-- title -->
                <div>
                    <?= ($paper['title'] == '') ? 'N/A' : $paper['title'] ?>
                </div>
                <!-- venue-year -->
                <div class="year-venue-bookmarks">
                    <!-- venue -->
                    <?= ($paper['journal'] == '') ? 'N/A' : $paper['journal'] ?>
                    &middot;
                    <!-- year -->
                    <?= ($paper['year'] == '') ? 'N/A' : $paper['year'] ?>
                </div>
                <?php if ($is_list_note): ?>
                    <div class="list-note-modal-label main-green">
                        <i class="fa-solid fa-comments" aria-hidden="true"></i>
                        List note <span class="grey-text">&middot; shared with all list members</span>
                    </div>
                <?php endif; ?>
                <!-- tags -->
                <div class="tag-region">
                    <div class="bootstrap-tagsinput">
                        <?php if ($tags !== '') : ?>
                            <i class="fa fa-tags" aria-hidden="true"></i>
                            <?php foreach (explode(',', $tags) as $tag) { ?>
                                <span class="tag label"><?= $tag ?></span>
                            <?php } ?>
                        <?php endif ?>
                    </div>
                </div>
            </div>
            <?php if (isset($reading_status)): ?>
                <div style="flex: 0 0 15%; text-align: right; margin-left: 5px;">
                    <div class="reading-status-notes-div reading-status-color" data-color = "<?= $reading_status?>" >
                        <?php
                        $reading_fields = Yii::$app->params['reading_fields'];
                        echo $reading_fields[$reading_status]
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="text-right">
            <?php /*
            <span id="insights-loading" style="display:none; margin-left:10px;">
                <i class="fa fa-spinner fa-pulse"></i> Generating insights... this may take a few minutes
            </span>
            <button
            type="button"
            class="btn btn-default btn-xs"
            id="generate-insights"
            data-pdf-url=""
            title=""
            disabled
            >
            <i class="fa-solid fa-wand-magic-sparkles"></i> Generate AI Insights
            </button>
            */ ?>
        </div>



    </div>

    <div class="modal-body">
        <!-- temporary message during tinymce initiation -->
        <?= $this->render('//common/_bip_loading', [
            'id' => 'loading-notes-message',
            'embed' => true,
            'hidden' => false,
            'title' => 'Loading notes',
            'subtitle' => false,
        ]) ?>
        <?php if ($is_list_note && ! empty($lock_holder)): ?>
            <div class="alert alert-warning list-note-lock-alert" role="status">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                This list note is being edited by <strong><?= Html::encode($lock_holder) ?></strong>
                <?php if (! empty($lock_since)): ?>
                    (since <?= Html::encode(Yii::$app->formatter->asTime(strtotime($lock_since), 'short')) ?>)
                <?php endif; ?>.
                You can read it, but editing is unavailable until they close it.
                <button type="button" class="btn btn-default btn-xs js-list-note-retry">Try again</button>
            </div>
        <?php elseif ($is_list_note && ! $can_edit): ?>
            <div class="alert alert-info list-note-lock-alert" role="status">
                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                As a viewer of this list, you can read the list note but not edit it.
            </div>
        <?php endif; ?>
        <?php if ($is_list_note && ! empty($last_edited_by)): ?>
            <p class="grey-text small list-note-modal-meta">
                Last edited by <?= Html::encode($last_edited_by) ?>
                <?php if (! empty($last_edited_at)): ?>
                    on <?= Html::encode(Yii::$app->formatter->asDatetime(strtotime($last_edited_at), 'medium')) ?>
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <div id="list-note-lock-lost-alert" class="alert alert-danger list-note-lock-alert" role="alert" style="display:none;"></div>
        <textarea id='notes-area'
                  style = 'visibility: hidden; height: 1px;'
                  data-note-scope="<?= Html::encode($note_scope) ?>"
                  data-readonly="<?= $is_readonly ? '1' : '0' ?>"
                  <?php if ($is_list_note): ?>
                  data-reading-list-id="<?= (int) $reading_list_id ?>"
                  data-paper-id="<?= (int) $paper_id ?>"
                  data-heartbeat-seconds="<?= (int) ($heartbeat_seconds ?? 30) ?>"
                  <?php endif; ?>
        ><?= $is_list_note ? Html::encode($editor_content) : $editor_content ?></textarea>

    </div>
    <div class="modal-footer">

        <button type="button" class="btn btn-default" data-dismiss="modal"><?= $is_readonly ? 'Close' : 'Cancel' ?></button>
        <?php if (! $is_readonly): ?>
            <button type="button" id="save-notes" class="btn btn-success ">Save</button>
        <?php endif; ?>

    </div>
</div>


