<div class="modal fade" id="<?= $id ?>" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg ">
        <div class="modal-content article-info">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title"><span id="<?= $id ?>-title"></span></h4>
            </div>
            <div class="modal-body">
                <?= $this->render('//common/_bip_loading', [
                    'id' => $id . '-loading',
                    'embed' => true,
                    'hidden' => false,
                    'title' => $loadingMessage ?? 'Loading',
                    'subtitle' => false,
                ]) ?>
                <div id="<?= $id ?>-contents" style="display: none;"></div>
            </div>
            <?php if (! empty($enableCopy)): ?>
                <div id="<?= $id ?>-copy-wrapper" class="modal-footer" style="display: none;">
                    <a id="<?= $id ?>-copy-btn" class="btn btn-default btn-xs fs-inherit grey-link" role="button" data-toggle="tooltip">
                        <i class="fa-solid fa-copy" aria-hidden="true"></i> Copy to clipboard
                    </a>
                    <a id="<?= $id ?>-download-btn" class="btn btn-default btn-xs fs-inherit grey-link" role="button">
                        <i class="fa-solid fa-download" aria-hidden="true"></i> Download .bib
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
