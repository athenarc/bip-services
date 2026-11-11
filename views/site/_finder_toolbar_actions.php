<?php

use yii\helpers\Html;

/**
 * Center toolbar: summarize (optional) + export strategy + save to library
 * + expand/collapse all annotations (spaces only).
 *
 * Buttons that require an account stay visible when logged out, but are disabled
 * with a hover tip asking the user to log in.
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
$isGuest = Yii::$app->user->isGuest;
$canUseAi = \app\models\SummaryUsage::isAiAssistantEnabledForCurrentUser();
$loginRequiredMsg = 'Log in to use this function.';

$summarizeLabel = 'Summarize top results';
$exportLabel = 'Export search strategy';
$saveLabel = 'Save results to list';
$expandAnnotationsLabel = 'Expand all annotations';

if ($isGuest) {
    $summarizeDisabledReason = $loginRequiredMsg;
} elseif (! $canUseAi) {
    $summarizeDisabledReason = 'AI features are not enabled for your account.';
} elseif (! $hasResults) {
    $summarizeDisabledReason = 'No search results available to summarize.';
} else {
    $summarizeDisabledReason = '';
}

$exportDisabledReason = $hasResults ? '' : 'No search results available to export.';

if ($isGuest) {
    $saveDisabledReason = $loginRequiredMsg;
} elseif (! $hasResults) {
    $saveDisabledReason = 'No search results available to save.';
} elseif ($totalCount >= 3000) {
    $saveDisabledReason = 'You can only save searches with fewer than 3,000 results.';
} else {
    $saveDisabledReason = '';
}

$expandAnnotationsDisabledReason = $hasResults ? '' : 'No search results available to expand annotations.';

$wrapAttrs = static function (string $reason): string {
    return $reason !== '' ? ' title="' . Html::encode($reason) . '"' : '';
};
$disabledAttrs = static function (string $reason): string {
    return $reason !== '' ? 'disabled aria-disabled="true"' : '';
};
?>
<div class="finder-results-hdr-actions bip-toolbar-actions">
    <?php if ($showSummarize): ?>
        <span class="finder-toolbar-btn-wrap bip-toolbar-btn-wrap"<?= $wrapAttrs($summarizeDisabledReason) ?>>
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
                    <?= $disabledAttrs($summarizeDisabledReason) ?>
                >
                <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                <span class="finder-toolbar-btn-label"><?= Html::encode($summarizeLabel) ?></span>
            </button>
        </span>
    <?php endif; ?>

    <span class="finder-toolbar-btn-wrap bip-toolbar-btn-wrap"<?= $wrapAttrs($exportDisabledReason) ?>>
        <button type="button"
                class="btn btn-default export-search-strategy-btn export-search-strategy-trigger finder-toolbar-expand-btn"
                aria-label="<?= Html::encode($exportLabel) ?>"
                <?= $disabledAttrs($exportDisabledReason) ?>>
            <i class="fa-solid fa-chess-knight" aria-hidden="true"></i>
            <span class="finder-toolbar-btn-label"><?= Html::encode($exportLabel) ?></span>
        </button>
    </span>

    <span class="finder-toolbar-btn-wrap bip-toolbar-btn-wrap"<?= $wrapAttrs($saveDisabledReason) ?>>
        <button type="button"
                class="btn btn-default export-search-strategy-btn save-results-library-trigger finder-toolbar-expand-btn"
                aria-label="<?= Html::encode($saveLabel) ?>"
                <?= $disabledAttrs($saveDisabledReason) ?>>
            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
            <span class="finder-toolbar-btn-label"><?= Html::encode($saveLabel) ?></span>
        </button>
    </span>

    <?php if ($showExpandAnnotations): ?>
        <span class="finder-toolbar-btn-wrap bip-toolbar-btn-wrap"<?= $wrapAttrs($expandAnnotationsDisabledReason) ?>>
            <button type="button"
                    id="expand-collapse-all-annotations"
                    class="btn export-search-strategy-btn finder-toolbar-expand-btn expand-all-annotations-btn"
                    aria-label="<?= Html::encode($expandAnnotationsLabel) ?>"
                    onclick="toggleAllAnnotations(); return false;"
                    <?= $disabledAttrs($expandAnnotationsDisabledReason) ?>>
                <i class="fa-solid fa-chevron-down" aria-hidden="true" id="expand-collapse-all-icon"></i>
                <span class="finder-toolbar-btn-label" id="expand-collapse-all-text"><?= Html::encode($expandAnnotationsLabel) ?></span>
            </button>
        </span>
    <?php endif; ?>
</div>
