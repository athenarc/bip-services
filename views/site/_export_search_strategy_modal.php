<?php

use yii\helpers\Html;

/**
 * Partial view for the "Export search strategy" modal dialog.
 */
?>

<div class="modal fade" id="exportSearchStrategyModal" tabindex="-1" role="dialog" aria-labelledby="exportSearchStrategyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="exportSearchStrategyModalLabel">
                    <i class="fa-solid fa-chess-knight text-success" aria-hidden="true"></i> Export Search Strategy
                </h4>
                <p class="modal-subtitle">
                    Document this search for systematic review methodology (PRISMA-S) or translate it for other bibliographic databases.
                </p>
            </div>
            <div class="modal-body">
                <!-- Nav tabs -->
                <ul class="nav nav-tabs" role="tablist">
                    <li role="presentation" class="active">
                        <a href="#export-tab-methods" aria-controls="export-tab-methods" role="tab" data-toggle="tab">
                            <i class="fa fa-file-text-o" aria-hidden="true"></i> Methods Record
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="#export-tab-pubmed" aria-controls="export-tab-pubmed" role="tab" data-toggle="tab">
                            PubMed
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="#export-tab-openalex" aria-controls="export-tab-openalex" role="tab" data-toggle="tab">
                            OpenAlex (OQL)
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="#export-tab-scopus" aria-controls="export-tab-scopus" role="tab" data-toggle="tab">
                            Scopus
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="#export-tab-wos" aria-controls="export-tab-wos" role="tab" data-toggle="tab">
                            Web of Science
                        </a>
                    </li>
                </ul>

                <!-- Tab panes -->
                <div class="tab-content">
                    <!-- Methods Record Tab -->
                    <div role="tabpanel" class="tab-pane active" id="export-tab-methods">
                        <div class="export-action-bar">
                            <div class="left-actions">
                                <button type="button" class="btn btn-default btn-sm export-copy-btn" data-target="#export-methods-pre">
                                    <i class="fa fa-clipboard" aria-hidden="true"></i> Copy for methods
                                </button>
                                <button type="button" id="export-download-json-btn" class="btn btn-default btn-sm">
                                    <i class="fa fa-download" aria-hidden="true"></i> Download JSON (Haddaway et al., 2022)
                                </button>
                            </div>
                        </div>
                        <pre id="export-methods-pre" class="export-preview-box"></pre>
                        <p class="text-muted" style="font-size: 0.85em; margin-top: 8px;">
                            <i class="fa fa-info-circle"></i> Following the reporting guideline: 
                            <em>Haddaway et al. (2022), "A suggested data structure for transparent and repeatable reporting of bibliographic searching", Campbell Systematic Reviews 18(4): e1288.</em>
                        </p>
                    </div>

                    <!-- PubMed Tab -->
                    <div role="tabpanel" class="tab-pane" id="export-tab-pubmed">
                        <div class="export-action-bar">
                            <div class="left-actions">
                                <button type="button" class="btn btn-default btn-sm export-copy-btn" data-target="#export-pubmed-pre">
                                    <i class="fa fa-clipboard" aria-hidden="true"></i> Copy PubMed query
                                </button>
                            </div>
                        </div>
                        <pre id="export-pubmed-pre" class="export-preview-box"></pre>
                        <div id="export-pubmed-diff"></div>
                    </div>

                    <!-- OpenAlex Tab -->
                    <div role="tabpanel" class="tab-pane" id="export-tab-openalex">
                        <div class="export-action-bar">
                            <div class="left-actions">
                                <button type="button" class="btn btn-default btn-sm export-copy-btn" data-target="#export-openalex-pre">
                                    <i class="fa fa-clipboard" aria-hidden="true"></i> Copy OpenAlex query
                                </button>
                            </div>
                        </div>
                        <pre id="export-openalex-pre" class="export-preview-box"></pre>
                        <div id="export-openalex-diff"></div>
                    </div>

                    <!-- Scopus Tab -->
                    <div role="tabpanel" class="tab-pane" id="export-tab-scopus">
                        <div class="export-action-bar">
                            <div class="left-actions">
                                <button type="button" class="btn btn-default btn-sm export-copy-btn" data-target="#export-scopus-pre">
                                    <i class="fa fa-clipboard" aria-hidden="true"></i> Copy Scopus query
                                </button>
                            </div>
                        </div>
                        <pre id="export-scopus-pre" class="export-preview-box"></pre>
                        <div id="export-scopus-diff"></div>
                    </div>

                    <!-- Web of Science Tab -->
                    <div role="tabpanel" class="tab-pane" id="export-tab-wos">
                        <div class="export-action-bar">
                            <div class="left-actions">
                                <button type="button" class="btn btn-default btn-sm export-copy-btn" data-target="#export-wos-pre">
                                    <i class="fa fa-clipboard" aria-hidden="true"></i> Copy Web of Science query
                                </button>
                            </div>
                        </div>
                        <pre id="export-wos-pre" class="export-preview-box"></pre>
                        <div id="export-wos-diff"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a id="export-search-again-btn" href="#" target="_blank" class="btn btn-primary btn-sm pull-left" style="display: none;">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search again in BIP! Finder
                </a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
