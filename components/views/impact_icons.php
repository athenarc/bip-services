<?php

/*
 *  Impact icons view!
 *
 * (First Version: July 2021)
 *
 */

use yii\helpers\Html;

$showScoreLabel = ! empty($options['show_score_label']);
$expandWrapClass = 'impact-icon-expand-wrap' . ($showScoreLabel ? ' is-expanded' : '');

$formatExpandLabel = static function ($name, $score, $classPerc, $integerScore = false) {
    $scoreStr = $integerScore
        ? Yii::$app->formatter->asInteger((int) $score)
        : sprintf('%.2e', $score);

    return '<b>' . Html::encode($name) . ':</b> '
        . Html::encode($scoreStr . ' (' . $classPerc . ')');
};

?>

<?php if ($has_scores_classes): ?>

    <span class="space-nowrap impact-icons-row">

        <?php if ($indirect_cc_score !== null && $indirect_cc_class !== null): ?>
            <span class="<?= $expandWrapClass ?>" role="button" tabindex="0"
                data-toggle="popover" data-placement="auto"
                data-hover-title="<?= Html::encode((string) $indirect_cc_class_message_short) ?>"
                title="<b>Indirect Citation Count (<?= Html::encode((string) $indirect_cc_class_perc) ?>)</b>"
                data-content="<?= (string) $indirect_cc_popover_content ?>">
                <span class="impact-icon indirect-cc-icon impact-icon-<?= Html::encode($indirect_cc_class) ?>">
                    <i class="fa-solid fa-share" aria-hidden="true"></i>
                    <i class="fa-solid fa-quote-left indirect-cc-icon-mark" aria-hidden="true"></i>
                </span>
                <span class="impact-icon-expand-label"><?= $formatExpandLabel('Indirect Citation Count', $indirect_cc_score, $indirect_cc_class_perc, true) ?></span>
            </span>
        <?php endif; ?>

        <span class="<?= $expandWrapClass ?>" role="button" tabindex="0"
            data-toggle="popover" data-placement="auto"
            data-hover-title="<?= $popularity_class_message_short ?>"
            title="<b>Popularity (<?= $popularity_class_perc ?>)</b>"
            data-content="<?= $popularity_popover_content ?>">
            <span class="impact-icon popularity-icon impact-icon-<?= $popularity_class ?>">
                <i class="fa fa-fire" aria-hidden="true"></i>
            </span>
            <span class="impact-icon-expand-label"><?= $formatExpandLabel('Popularity', $popularity_score, $popularity_class_perc) ?></span>
        </span>

        <span class="<?= $expandWrapClass ?>" role="button" tabindex="0"
            data-toggle="popover" data-placement="auto"
            data-hover-title="<?= $influence_class_message_short ?>"
            title="<b>Influence (<?= $influence_class_perc ?>)</b>"
            data-content="<?= $influence_popover_content ?>">
            <span class="impact-icon influence-icon impact-icon-<?= $influence_class ?>">
                <i class="fa fa-university" aria-hidden="true"></i>
            </span>
            <span class="impact-icon-expand-label"><?= $formatExpandLabel('Influence', $influence_score, $influence_class_perc) ?></span>
        </span>

        <span class="<?= $expandWrapClass ?>" role="button" tabindex="0"
            data-toggle="popover" data-placement="auto"
            data-hover-title="<?= $cc_class_message_short ?>"
            title="<b>Citation Count (<?= $cc_class_perc ?>)</b>"
            data-content="<?= $cc_popover_content ?>">
            <span class="impact-icon cc-icon impact-icon-<?= $cc_class ?>">
                <i class="fa-solid fa-quote-left" aria-hidden="true"></i>
            </span>
            <span class="impact-icon-expand-label"><?= $formatExpandLabel('Citation Count', $cc_score, $cc_class_perc, true) ?></span>
        </span>

        <span class="<?= $expandWrapClass ?>" role="button" tabindex="0"
            data-toggle="popover" data-placement="auto"
            data-hover-title="<?= $impulse_class_message_short ?>"
            title="<b>Impulse (<?= $impulse_class_perc ?>)</b>"
            data-content="<?= $impulse_popover_content ?>">
            <span class="impact-icon impulse-icon impact-icon-<?= $impulse_class ?>">
                <i class="fa fa-rocket" aria-hidden="true"></i>
            </span>
            <span class="impact-icon-expand-label"><?= $formatExpandLabel('Impulse', $impulse_score, $impulse_class_perc, true) ?></span>
        </span>

    </span>

<?php else: ?>

    <span class = "grey-text" title = "Impact scores non applicable"><i class="fa-solid fa-minus"></i></span>

<?php endif; ?>
