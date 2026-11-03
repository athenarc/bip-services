<?php

use yii\helpers\Html;
use yii\helpers\Url;

/**
 * Partial view for "Save results in a list in BIP! Library" modal dialog.
 *
 * @var \yii\web\View $this
 * @var array $results
 * @var string $keywords
 */

$isGuest = Yii::$app->user->isGuest;
$totalCount = isset($results['pagination']) ? (int) $results['pagination']->totalCount : 0;
$defaultTitle = ! empty($keywords) ? 'Search: ' . mb_substr($keywords, 0, 85) : 'Search Results';
?>

<div class="modal fade" id="saveResultsToLibraryModal" tabindex="-1" role="dialog" aria-labelledby="saveResultsToLibraryModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="saveResultsToLibraryModalLabel">
                    <i class="fa-solid fa-floppy-disk text-success" aria-hidden="true"></i> Save Results to BIP! Library
                </h4>
            </div>
            <div class="modal-body">
                <?php if ($isGuest): ?>
                    <div class="alert alert-warning">
                        <p><i class="fa fa-lock" aria-hidden="true"></i> You must be logged in to save search results as a list in BIP! Library.</p>
                        <div style="margin-top: 12px;">
                            <a href="<?= Url::to(['/site/login']) ?>" class="btn btn-primary btn-sm">Log in</a>
                            <a href="<?= Url::to(['/site/signup']) ?>" class="btn btn-default btn-sm" style="margin-left: 6px;">Sign up</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div id="save-library-form-container">
                        <div class="alert alert-info" style="font-size: 13.5px; line-height: 1.5;">
                            <p style="margin-bottom: 8px;">
                                These <strong><span id="save-library-count"><?= number_format($totalCount) ?></span></strong> search results, together with the used search strategy (keywords, filters, etc.), will be used to create a new list of publications in <strong>BIP! Library</strong>.
                            </p>
                            <p style="margin-bottom: 0;">
                                <i class="fa-solid fa-bookmark text-primary" aria-hidden="true"></i> <strong>Note:</strong> All papers in the search results will also be included in your <strong>bookmarks</strong> set.
                            </p>
                        </div>

                        <div id="save-library-error-msg" class="alert alert-danger" style="display: none;"></div>

                        <div class="form-group">
                            <label for="save-library-list-title" class="control-label">List title <span class="text-danger">*</span></label>
                            <input type="text" id="save-library-list-title" class="form-control" maxlength="100" placeholder="e.g. <?= Html::encode($defaultTitle) ?>" value="<?= Html::encode($defaultTitle) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="save-library-list-description" class="control-label">Description <span class="text-muted">(optional)</span></label>
                            <textarea id="save-library-list-description" class="form-control" rows="2" placeholder="Optional description for your new reading list"></textarea>
                        </div>
                    </div>

                    <div id="save-library-loading" class="text-center" style="display: none; padding: 25px 0;">
                        <i class="fa fa-spinner fa-spin fa-2x text-primary" aria-hidden="true"></i>
                        <p style="margin-top: 12px; font-weight: 500; color: #4a5568;">
                            Creating reading list and adding publications to bookmarks...<br><small class="text-muted">This may take a few moments for large result sets.</small>
                        </p>
                    </div>

                    <div id="save-library-success" style="display: none;">
                        <div class="alert alert-success" style="margin-bottom: 0;">
                            <h4 style="margin-top: 0;"><i class="fa fa-check-circle" aria-hidden="true"></i> Reading list created!</h4>
                            <p>
                                Your list <strong id="save-library-success-title"></strong> has been created with <strong id="save-library-success-count"></strong> publications in BIP! Library.
                            </p>
                            <div style="margin-top: 14px;">
                                <a href="#" id="save-library-open-list-btn" class="btn btn-success">
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i> Open list in BIP! Library
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal" id="save-library-cancel-btn">
                    <?= $isGuest ? 'Close' : 'Cancel' ?>
                </button>
                <?php if (! $isGuest): ?>
                    <button type="button" class="btn btn-primary" id="save-library-submit-btn">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Create List
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

