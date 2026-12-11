<?php

/**
 * Shared summarize options: top-N, mode, model, run button.
 *
 * Defaults are pre-filled; generation starts only when the user clicks Summarize.
 *
 * @var string|null $listId         Per-list id (Scholar), or null for Finder/global
 * @var array       $aiModelOptions id => label
 * @var string      $defaultModel
 * @var string      $defaultMode    concise|lit_review
 * @var int         $defaultCount
 * @var string      $layout         'inline' (collapse) or 'modal'
 */

use yii\helpers\Html;

$listId = $listId ?? null;
$aiModelOptions = $aiModelOptions ?? [];
$defaultModel = (string) ($defaultModel ?? '');
$defaultMode = (string) ($defaultMode ?? 'concise');
if (! in_array($defaultMode, ['concise', 'lit_review'], true)) {
    $defaultMode = 'concise';
}
$defaultCount = max(1, (int) ($defaultCount ?? 5));
$layout = ($layout ?? 'inline') === 'modal' ? 'modal' : 'inline';

$idSuffix = $listId !== null && $listId !== '' ? '-' . $listId : '';
$isPerList = $idSuffix !== '';

$countId = 'summary-count' . $idSuffix;
$modeId = 'summary-mode' . $idSuffix;
$modelId = 'summary-model' . $idSuffix;
$boxId = 'regenerate-summary-box' . $idSuffix;
$btnId = $isPerList ? null : 'regenerate-summary-btn';
$modeName = $isPerList ? 'summary-mode-' . $listId : 'summary-mode';

$selectedModel = $defaultModel !== '' && isset($aiModelOptions[$defaultModel])
    ? $defaultModel
    : (string) key($aiModelOptions);

$popoverContent = '<p>Pick how many papers to include and the summary style, then click Summarize.</p>
<ul>
    <li><b>Concise</b>: a short overview.</li>
    <li><b>Literature review</b>: a longer, more detailed synthesis.</li>
</ul>
<p>The model defaults to your account setting; you can override it for this run only.</p>';
?>
<div class="summary-setup">
    <p class="summary-options-intro">
        Generate an AI summary from the selected papers’ titles and abstracts, as a short narrative with citations.
        <span
            class="summary-options-help"
            role="button"
            tabindex="0"
            data-toggle="popover"
            data-placement="auto"
            data-html="true"
            title="AI Summary options"
            data-content="<?= Html::encode($popoverContent) ?>"
        >
            <i class="fa fa-info-circle light-grey-link" aria-hidden="true"></i>
            <span class="sr-only">About summary options</span>
        </span>
    </p>

    <div
        id="<?= Html::encode($boxId) ?>"
        class="regenerate-summary-box summary-options-box<?= $layout === 'modal' ? ' summary-options-box--modal' : '' ?>"
        <?php if ($isPerList): ?>data-list-id="<?= Html::encode($listId) ?>"<?php endif; ?>
    >
        <div class="summary-options-fields">
            <div class="summary-option-field">
                <label for="<?= Html::encode($countId) ?>" class="summary-option-label">Papers</label>
                <input
                    type="number"
                    id="<?= Html::encode($countId) ?>"
                    class="form-control summary-count-input regenerate-input"
                    value="<?= (int) $defaultCount ?>"
                    min="1"
                    max="20"
                    aria-label="Number of papers to summarize"
                    <?php if ($isPerList): ?>data-list-id="<?= Html::encode($listId) ?>"<?php endif; ?>
                />
            </div>

            <div class="summary-option-field summary-option-field--mode">
                <span class="summary-option-label" id="<?= Html::encode($modeId) ?>-label">Style</span>
                <div
                    id="<?= Html::encode($modeId) ?>"
                    class="btn-group summary-mode-toggle"
                    role="group"
                    aria-labelledby="<?= Html::encode($modeId) ?>-label"
                    data-toggle="buttons"
                >
                    <label class="btn btn-default btn-sm<?= $defaultMode === 'concise' ? ' active' : '' ?>">
                        <input
                            type="radio"
                            name="<?= Html::encode($modeName) ?>"
                            value="concise"
                            autocomplete="off"
                            <?= $defaultMode === 'concise' ? 'checked' : '' ?>
                        />
                        Concise
                    </label>
                    <label class="btn btn-default btn-sm<?= $defaultMode === 'lit_review' ? ' active' : '' ?>">
                        <input
                            type="radio"
                            name="<?= Html::encode($modeName) ?>"
                            value="lit_review"
                            autocomplete="off"
                            <?= $defaultMode === 'lit_review' ? 'checked' : '' ?>
                        />
                        Literature review
                    </label>
                </div>
            </div>

            <?php if (! empty($aiModelOptions)): ?>
                <div class="summary-option-field summary-option-field--model">
                    <label for="<?= Html::encode($modelId) ?>" class="summary-option-label">Model</label>
                    <?= Html::dropDownList(
                        $isPerList ? 'summary-model-' . $listId : 'summary-model',
                        $selectedModel,
                        $aiModelOptions,
                        [
                            'id' => $modelId,
                            'class' => 'form-control summary-model-select',
                            'aria-label' => 'AI model',
                        ] + ($isPerList ? ['data-list-id' => $listId] : [])
                    ) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="summary-options-run">
            <button
                type="button"
                <?= $btnId ? 'id="' . Html::encode($btnId) . '"' : '' ?>
                class="btn btn-custom-color regenerate-button regenerate-summary-btn"
                <?php if ($isPerList): ?>data-list-id="<?= Html::encode($listId) ?>"<?php endif; ?>
            >
                <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                Summarize
            </button>
        </div>
    </div>
</div>
