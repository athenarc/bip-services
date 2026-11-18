<?php

/**
 * Notes under an Indicators element, shared by the verbose and the compact view:
 * one small grey line ("+N missing works · About these indicators · Narrative works only");
 * the full texts open in a popover on click (js/popover.js). Styles: css/profile-indicators.css.
 *
 * @var yii\web\View $this
 * @var int $missing_papers_num
 * @var bool $show_missing_works
 * @var mixed $current_cv_narrative
 */

use yii\helpers\Html;
use yii\helpers\Url;

$this->registerCssFile('@web/css/profile-indicators.css');

$showMissing = $missing_papers_num > 0 && ! isset($current_cv_narrative) && $show_missing_works;
?>
<div class="ic-notes">
    <?php if ($showMissing): ?>
        <button type="button" class="ic-note"
                data-toggle="popover" data-placement="auto top"
                data-content="<?= Html::encode('Works from ORCiD that BIP software was not able to retrieve.') ?>">
            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            +<?= (int) $missing_papers_num ?> missing work<?= ($missing_papers_num > 1) ? 's' : '' ?>
        </button>
    <?php endif; ?>
    <button type="button" class="ic-note"
            data-toggle="popover" data-placement="auto top"
            data-content="<?= Html::encode('All BIP! Scholar profile indicators are calculated based on data and processes elaborated in the <a href=\'' . Url::to(['site/indicators']) . '\' target=\'_blank\' class=\'green-bip\'>Indicators page</a>. Please read the respective descriptions carefully to learn about the proper interpretation and limitations of each indicator before using it for any purpose.') ?>">
        <?php if (! $showMissing): ?><i class="fa-solid fa-circle-info" aria-hidden="true"></i><?php endif; ?>
        About these indicators
    </button>
    <?php if (isset($current_cv_narrative)): ?>
        <button type="button" class="ic-note"
                data-toggle="popover" data-placement="auto top"
                data-content="<?= Html::encode("Please note that the indicator values displayed are calculated considering only the research works related to the selected narrative. For the respective values calculated considering the whole researcher CV, please click on the 'Overview' tab.") ?>">
            Narrative works only
        </button>
    <?php endif; ?>
</div>
