<?php

/**
 * AI summary content. Rendered as an inline collapse panel or inside a Bootstrap modal.
 *
 * @var string $mode 'collapse' (default) or 'modal'
 */

$mode = $mode ?? 'collapse';
$isModal = $mode === 'modal';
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
                    <div id="summaryContent" class="grey-text">
                        <?= $this->render('//common/_bip_loading', [
                            'id' => 'summaryLoading',
                            'extraClass' => 'summary-loading-centered',
                            'title' => 'Generating summary',
                            'subtitle' => false,
                            'compact' => true,
                            'embed' => true,
                            'hidden' => false,
                        ]) ?>

                        <div id="summaryText" class="summary-preview-box" style="display: none;"></div>
                        <div id="summary-usage-info" class="summary-usage-info"></div>

                        <div class="summary-controls summary-controls--bottom">
                            <div id="copy-summary-wrapper" style="display: none;">
                                <button type="button" id="copy-summary-btn" class="btn btn-default btn-sm" data-toggle="tooltip">
                                    <i class="fa fa-clipboard" aria-hidden="true"></i> Copy to clipboard
                                </button>
                            </div>
                            <div id="regenerate-summary-box" class="regenerate-summary-box" style="display: none;">
                                <label for="summary-count" class="regenerate-label">Use top</label>
                                <input type="number" id="summary-count" class="regenerate-input form-control" />
                                <label for="summary-count" class="regenerate-label">results.</label>
                                <span
                                    role="button"
                                    data-toggle="popover"
                                    data-placement="auto"
                                    title="AI Summary"
                                    data-content="<p>The summary format will change based on the selected number of papers:</p>
                                    <ul>
                                        <li>1-5 papers: Produces a concise overview.</li>
                                        <li>6-20 papers: Creates a more detailed, literature review-style summary.</li>
                                    </ul>
                                    "
                                    style="cursor: pointer;"
                                >
                                    <i class="fa fa-info-circle light-grey-link" aria-hidden="true"></i>
                                </span>
                                <button type="button" id="regenerate-summary-btn" class="btn btn-sm btn-custom-color">Summarize</button>
                            </div>
                        </div>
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
                <div id="summaryContent" class="grey-text">
                    <div class="summary-controls">
                        <div id="regenerate-summary-box" class="regenerate-summary-box" style="display: none;">
                            <label for="summary-count" class="regenerate-label">Use top</label>
                            <input type="number" id="summary-count" class="regenerate-input" />
                            <label for="summary-count" class="regenerate-label">results.</label>
                            <span
                                role="button"
                                data-toggle="popover"
                                data-placement="auto"
                                title="AI Summary"
                                data-content="<p>The summary format will change based on the selected number of papers:</p>
                                <ul>
                                    <li>1-5 papers: Produces a concise overview.</li>
                                    <li>6-20 papers: Creates a more detailed, literature review-style summary.</li>
                                </ul>
                                "
                                style="cursor: pointer;"
                            >
                                <small><i class="fa fa-info-circle light-grey-link" aria-hidden="true"></i></small>
                            </span>
                            <button id="regenerate-summary-btn" class="btn btn-sm btn-custom-color regenerate-button">Summarize</button>
                        </div>
                        <div class="text-right" id="copy-summary-wrapper" style="display: none;">
                            <a id="copy-summary-btn" class="btn btn-default btn-xs fs-inherit grey-link" role="button" data-toggle="tooltip">
                                <i class="fa fa-copy" aria-hidden="true"></i> Copy to clipboard
                            </a>
                        </div>
                    </div>

                    <?= $this->render('//common/_bip_loading', [
                        'id' => 'summaryLoading',
                        'extraClass' => 'summary-loading-centered',
                        'title' => 'Generating summary',
                        'subtitle' => false,
                        'compact' => true,
                        'hidden' => true,
                    ]) ?>

                    <div id="summaryText" style="text-align: justify; display: none;"></div>
                    <div id="summary-usage-info" class="summary-usage-info"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
