<?php

/**
 * AI summary content. Rendered as an inline collapse panel or inside a Bootstrap modal.
 *
 * @var string $mode 'collapse' (default) or 'modal'
 * @var array  $aiModelOptions
 * @var string $defaultModel
 */

$mode = $mode ?? 'collapse';
$isModal = $mode === 'modal';
$aiModelOptions = $aiModelOptions ?? [];
$defaultModel = $defaultModel ?? '';
$layout = $isModal ? 'modal' : 'inline';
?>
<?php if ($isModal): ?>
<div class="modal fade" id="summary-modal" tabindex="-1" role="dialog" aria-labelledby="summary-modal-label" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="summary-modal-label">
                    <i class="fa-solid fa-wand-magic-sparkles main-green" aria-hidden="true"></i> Summarize top results
                </h4>
            </div>
            <div class="modal-body">
                <div id="summary_panel" class="summary_panel summary-panel--modal">
                    <div id="summaryContent" class="summary-workspace grey-text">
                        <?= $this->render('_summary_controls', [
                            'listId' => null,
                            'aiModelOptions' => $aiModelOptions,
                            'defaultModel' => $defaultModel,
                            'defaultMode' => 'concise',
                            'defaultCount' => 5,
                            'layout' => $layout,
                        ]) ?>

                        <?= $this->render('_summary_result', [
                            'listId' => null,
                            'layout' => $layout,
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div id="summary_panel" class="collapse row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading panel-heading-unset">
                <h4 class="panel-title" style="margin: 0;">
                    <i class="fa-solid fa-wand-magic-sparkles main-green" aria-hidden="true"></i> Summarize top results
                </h4>
            </div>
            <div class="panel-body">
                <div id="summaryContent" class="summary-workspace grey-text">
                    <?= $this->render('_summary_controls', [
                        'listId' => null,
                        'aiModelOptions' => $aiModelOptions,
                        'defaultModel' => $defaultModel,
                        'defaultMode' => 'concise',
                        'defaultCount' => 5,
                        'layout' => $layout,
                    ]) ?>

                    <?= $this->render('_summary_result', [
                        'listId' => null,
                        'layout' => $layout,
                    ]) ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
