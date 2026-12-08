<?php

/**
 * Popover body for Software pull requests (APICURON).
 * Shows a CSS horizontal bar chart by activity name,
 * plus a powered-by footer with link to APICURON.
 *
 * @var array $prs
 * @var string|null $resource_id
 */

use app\models\Apicuron;
use yii\helpers\Html;
use yii\helpers\Url;

$resourceUrl = Apicuron::resourceUrl($resource_id ?? null) ?: 'https://apicuron.org';
$logoUrl = Url::to('@web/img/apicuron-logo.png');

// Group by activity_name (APICURON UI labels, e.g. Change Shipped / Change Integration).
$activityCounts = [];

foreach ($prs as $pr) {
    $label = trim((string) ($pr['activity_name'] ?? ''));
    if ($label === '') {
        $term = trim((string) ($pr['activity_term'] ?? ''));
        $label = $term !== '' ? ucwords(str_replace('_', ' ', $term)) : 'Other';
    }
    $activityCounts[$label] = ($activityCounts[$label] ?? 0) + 1;
}

arsort($activityCounts, SORT_NUMERIC);
$maxActivity = max(1, ...array_values($activityCounts ?: [1]));
?>
<div class="apicuron-prs-popover">
    <div class="apicuron-prs-note">
        <em>Pull requests of this researcher for this software.</em>
    </div>
    <?php if (! empty($activityCounts)): ?>
        <div class="apicuron-prs-chart">
            <div class="apicuron-prs-chart-title">Contributions by activity</div>
            <?php foreach ($activityCounts as $label => $count): ?>
                <?php $pct = max(4, (int) round(($count / $maxActivity) * 100)); ?>
                <div class="apicuron-prs-bar-row">
                    <div class="apicuron-prs-bar-label" title="<?= Html::encode($label) ?>"><?= Html::encode($label) ?></div>
                    <div class="apicuron-prs-bar-track">
                        <div class="apicuron-prs-bar-fill" style="width: <?= $pct ?>%;"></div>
                    </div>
                    <div class="apicuron-prs-bar-value"><?= (int) $count ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="apicuron-prs-popover-footer">
        <div class="apicuron-prs-powered">
            <img src="<?= Html::encode($logoUrl) ?>" alt="" class="apicuron-prs-logo" width="18" height="18">
            <span>Powered by <?= Html::a('APICURON', 'https://apicuron.org', ['target' => '_blank', 'rel' => 'noopener', 'class' => 'main-green']) ?></span>
        </div>
        <?= Html::a(
            'Open <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>',
            $resourceUrl,
            ['target' => '_blank', 'rel' => 'noopener', 'class' => 'btn btn-default btn-xs apicuron-prs-popover-link', 'title' => 'View on APICURON']
        ) ?>
    </div>
</div>
