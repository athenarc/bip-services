<?php
/**
 * Modal for annotation facet visualizations (top labels chart → evolution).
 */
?>
<div id="top-annotations-modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <span class="modal-title main-green" id="annotationModalLabel" style="font-size: 1.2em;">Annotation visualization</span>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <?= $this->render('//common/_bip_loading', [
                    'id' => 'top-annotations-loading',
                    'embed' => true,
                    'hidden' => true,
                    'title' => 'Loading visualization data',
                    'subtitle' => false,
                ]) ?>
                <div id="top-annotations-contents"></div>
            </div>
        </div>
    </div>
</div>
