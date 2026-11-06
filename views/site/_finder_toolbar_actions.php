<?php

use yii\helpers\Html;

/**
 * Center toolbar: summarize (optional) + export strategy + save to library
 * + expand/collapse all annotations (spaces only).
 *
 * @var int $totalCount
 * @var array $rows Result rows for summarize paper ids (may be empty)
 * @var string $keywords
 * @var int|null $threshold
 * @var string|null $aiModelLabel
 * @var bool $showSummarize
 * @var bool $showExpandAnnotations
 */

$totalCount = (int) ($totalCount ?? 0);
$rows = $rows ?? [];
$keywords = $keywords ?? '';
$showSummarize = ! empty($showSummarize);
$showExpandAnnotations = ! empty($showExpandAnnotations);
$hasResults = $totalCount > 0;

$summarizeLabel = 'Summarize top results';
$exportLabel = 'Export search strategy';
$saveLabel = 'Save results to list';
$expandAnnotationsLabel = 'Expand all annotations';

$summarizeDisabledReason = $hasResults ? '' : 'No search results available to summarize.';
$exportDisabledReason = $hasResults ? '' : 'No search results available to export.';
$expandAnnotationsDisabledReason = $hasResults ? '' : 'No search results available to expand annotations.';
if (! $hasResults) {
    $saveDisabledReason = 'No search results available to save.';
} elseif ($totalCount >= 3000) {
    $saveDisabledReason = 'You can only save searches with fewer than 3,000 results.';
} else {
    $saveDisabledReason = '';
}
?>
<div class="finder-results-hdr-actions bip-toolbar-actions">
    <?php if ($showSummarize): ?>
        <span class="finder-toolbar-btn-wrap bip-toolbar-btn-wrap"<?= $summarizeDisabledReason !== '' ? ' title="' . Html::encode($summarizeDisabledReason) . '"' : '' ?>>
            <button id="summarizeBtn"
                    type="button"
                    class="btn btn-default export-search-strategy-btn finder-toolbar-expand-btn"
                    aria-label="<?= Html::encode($summarizeLabel) ?>"
                    data-summary-mode="modal"
                    data-paper-ids="<?= Html::encode(json_encode(array_map(static function ($result) {
                        return $result['internal_id'];
                    }, $rows))) ?>"
                    data-keywords="<?= Html::encode($keywords) ?>"
                    data-threshold="<?= (int) ($threshold ?? 40) ?>"
                    data-ai-model-label="<?= Html::encode($aiModelLabel ?? '') ?>"
                    <?= $summarizeDisabledReason !== '' ? 'disabled aria-disabled="true"' : '' ?>
                >
                <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                <span class="finder-toolbar-btn-label"><?= Html::encode($summarizeLabel) ?></span>
            </button>
        </span>
    <?php endif; ?>

    <span class="finder-toolbar-btn-wrap bip-toolbar-btn-wrap"<?= $exportDisabledReason !== '' ? ' title="' . Html::encode($exportDisabledReason) . '"' : '' ?>>
        <button type="button"
                class="btn btn-default export-search-strategy-btn export-search-strategy-trigger finder-toolbar-expand-btn"
                aria-label="<?= Html::encode($exportLabel) ?>"
                <?= $exportDisabledReason !== '' ? 'disabled aria-disabled="true"' : '' ?>>
            <i class="fa-solid fa-chess-knight" aria-hidden="true"></i>
            <span class="finder-toolbar-btn-label"><?= Html::encode($exportLabel) ?></span>
        </button>
    </span>

    <span class="finder-toolbar-btn-wrap bip-toolbar-btn-wrap"<?= $saveDisabledReason !== '' ? ' title="' . Html::encode($saveDisabledReason) . '"' : '' ?>>
        <button type="button"
                class="btn btn-default export-search-strategy-btn save-results-library-trigger finder-toolbar-expand-btn"
                aria-label="<?= Html::encode($saveLabel) ?>"
                <?= $saveDisabledReason !== '' ? 'disabled aria-disabled="true"' : '' ?>>
            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
            <span class="finder-toolbar-btn-label"><?= Html::encode($saveLabel) ?></span>
        </button>
    </span>

    <?php if ($showExpandAnnotations): ?>
        <span class="finder-toolbar-btn-wrap bip-toolbar-btn-wrap"<?= $expandAnnotationsDisabledReason !== '' ? ' title="' . Html::encode($expandAnnotationsDisabledReason) . '"' : '' ?>>
            <button type="button"
                    id="expand-collapse-all-annotations"
                    class="btn export-search-strategy-btn finder-toolbar-expand-btn expand-all-annotations-btn"
                    aria-label="<?= Html::encode($expandAnnotationsLabel) ?>"
                    onclick="toggleAllAnnotations(); return false;"
                    <?= $expandAnnotationsDisabledReason !== '' ? 'disabled aria-disabled="true"' : '' ?>>
                <i class="fa-solid fa-chevron-down" aria-hidden="true" id="expand-collapse-all-icon"></i>
                <span class="finder-toolbar-btn-label" id="expand-collapse-all-text"><?= Html::encode($expandAnnotationsLabel) ?></span>
            </button>
        </span>
    <?php endif; ?>
</div>
