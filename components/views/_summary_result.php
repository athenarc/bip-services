<?php

/**
 * Summary output card: header + copy, loading, text, usage.
 *
 * @var string|null $listId
 * @var string      $layout 'inline'|'modal'
 */

use yii\helpers\Html;

$listId = $listId ?? null;
$layout = ($layout ?? 'inline') === 'modal' ? 'modal' : 'inline';
$idSuffix = $listId !== null && $listId !== '' ? '-' . $listId : '';
$isPerList = $idSuffix !== '';

$textId = 'summaryText' . $idSuffix;
$loadingId = 'summaryLoading' . $idSuffix;
$usageId = 'summary-usage-info' . $idSuffix;
$copyWrapId = 'copy-summary-wrapper' . $idSuffix;
$copyBtnId = $isPerList ? null : 'copy-summary-btn';
$placeholderId = 'summary-placeholder' . $idSuffix;
?>
<section class="summary-result summary-result--<?= Html::encode($layout) ?>" aria-label="Generated summary">
    <div class="summary-result-header">
        <div class="summary-result-title">
            <i class="fa-solid fa-align-left" aria-hidden="true"></i>
            <span>Summary</span>
        </div>
        <div
            id="<?= Html::encode($copyWrapId) ?>"
            class="copy-summary-wrapper summary-result-copy"
            style="display: none;"
            <?php if ($isPerList): ?>data-list-id="<?= Html::encode($listId) ?>"<?php endif; ?>
        >
            <button
                type="button"
                <?= $copyBtnId ? 'id="' . Html::encode($copyBtnId) . '"' : '' ?>
                class="btn btn-default btn-sm summary-copy-btn<?= $isPerList ? ' copy-summary-btn' : '' ?>"
                data-toggle="tooltip"
                title="Copy to clipboard"
                <?php if ($isPerList): ?>data-list-id="<?= Html::encode($listId) ?>"<?php endif; ?>
            >
                <i class="fa fa-clipboard" aria-hidden="true"></i>
                Copy to clipboard
            </button>
        </div>
    </div>

    <div class="summary-result-body">
        <div
            id="<?= Html::encode($placeholderId) ?>"
            class="summary-result-placeholder"
        >
            Your summary will appear here after you click Summarize.
        </div>

        <?= $this->render('//common/_bip_loading', [
            'id' => $loadingId,
            'extraClass' => 'summary-loading-centered' . ($isPerList ? ' summaryLoading' : ''),
            'title' => 'Generating summary',
            'subtitle' => false,
            'compact' => true,
            'embed' => true,
            'hidden' => true,
        ]) ?>

        <div
            id="<?= Html::encode($textId) ?>"
            class="summary-text<?= $isPerList ? ' summaryText' : '' ?> summary-preview-box"
            style="display: none;"
            <?php if ($isPerList): ?>data-list-id="<?= Html::encode($listId) ?>"<?php endif; ?>
        ></div>
    </div>

    <div
        id="<?= Html::encode($usageId) ?>"
        class="summary-usage-info summary-result-footer<?= $isPerList ? ' summaryUsageInfo' : '' ?>"
        <?php if ($isPerList): ?>data-list-id="<?= Html::encode($listId) ?>"<?php endif; ?>
    ></div>
</section>
