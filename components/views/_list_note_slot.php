<?php

/*
 * List-shared note slot of a result item (shared reading lists).
 * Mirrors the private-notes slot (note-btn / comic bubble); re-rendered client-side by tinymceModal.js.
 */

use app\components\HtmlContentSanitizer;
use app\models\Notes;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var int $paper_id */
/** @var int $reading_list_id */
/** @var array|null $list_note */
/** @var bool $can_edit */
$hasNote = ! empty($list_note) && Notes::hasContent($list_note['notes'] ?? '');
$loadUrl = Url::to(['/library/load-list-note', 'reading_list_id' => $reading_list_id, 'paper_id' => $paper_id]);
$actionHint = $can_edit ? 'Click to edit' : 'Click to view';
$meta = '';

if ($hasNote && ! empty($list_note['updated_by'])) {
    $meta = 'Last edited by ' . $list_note['updated_by']
        . (! empty($list_note['updated_at']) ? ' · ' . Yii::$app->formatter->asDate(strtotime($list_note['updated_at']), 'medium') : '');
}
$linkAttrs = [
    'id' => 'list-notes-' . $paper_id,
    'href' => $loadUrl,
    'data-paper-id' => $paper_id,
    'data-reading-list-id' => $reading_list_id,
    'data-can-edit' => $can_edit ? '1' : '0',
    'data-toggle' => 'modal',
    'data-target' => '#text-editor-modal',
];
?>
<div class="flex-b-18 no-white-space text-center notes-slot list-notes-slot" id="list-notes-slot-<?= $paper_id ?>">
    <?php if ($hasNote): ?>
        <div class="dialog-balloon-wrapper note-bubble-wrapper">
            <?= Html::a('<i class="fa-solid fa-comments"></i>', $loadUrl, array_merge($linkAttrs, [
                'class' => 'show-list-notes note-symbol-btn',
                'title' => 'List note (shared with list members) - ' . $actionHint,
                'aria-label' => 'View list note',
            ])) ?>
            <div class="dialog-balloon dialog-balloon--comic dialog-balloon--top comic-note-bubble" role="tooltip" aria-hidden="true">
                <div class="dialog-balloon-bridge comic-note-bubble-bridge"></div>
                <div class="dialog-balloon-header comic-bubble-header">
                    <span class="dialog-balloon-title comic-bubble-title"><i class="fa-solid fa-comments"></i> List note</span>
                    <span class="dialog-balloon-hint comic-bubble-hint"><?= Html::encode($actionHint) ?></span>
                </div>
                <div class="dialog-balloon-body comic-bubble-body"><?= HtmlContentSanitizer::purify($list_note['notes']) ?></div>
                <?php if ($meta !== ''): ?>
                    <div class="list-note-bubble-meta grey-text"><?= Html::encode($meta) ?></div>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($can_edit): ?>
        <?= Html::a('<i class="fa-solid fa-plus note-add-icon"></i> List note', $loadUrl, array_merge($linkAttrs, [
            'class' => 'show-list-notes note-btn note-btn-add btn btn-default btn-xs fs-inherit',
            'title' => 'Add a note shared with the list members',
        ])) ?>
    <?php endif; ?>
</div>
