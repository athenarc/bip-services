<?php

/**
 * Placeholder card for one template element on the Scholar template demo wireframe.
 *
 * @var app\models\Elements $element
 * @var bool $inSidebar
 */

use app\components\HtmlContentSanitizer;
use app\models\Elements;
use yii\helpers\Html;

$typeMeta = Elements::typeLabels()[$element->type] ?? [
    'label' => $element->type,
    'icon' => 'fa-cube',
    'description' => '',
];

$displayTitle = $element->getDisplayTitle();
$displayDescription = $element->getDisplayDescription();
$hasElementDescription = $displayDescription !== '';
$hasDisplayTitle = $displayTitle !== '';

$hints = [];
if (! empty($inSidebar)) {
    $hints[] = 'Shown in the profile sidebar';
}

$linked = $element->getLinkedContributionElement();
if ($linked !== null) {
    $linkedTitle = $linked->getDisplayTitle();
    $hints[] = 'Linked to contributions list'
        . ($linkedTitle !== '' ? ': ' . $linkedTitle : '');
}
?>
<article class="scholar-template-element-card" id="element-<?= (int) $element->id ?>">
    <div class="scholar-template-element-card__icon" title="<?= Html::encode($typeMeta['label']) ?>">
        <i class="fa-solid <?= Html::encode($typeMeta['icon']) ?>" aria-hidden="true"></i>
    </div>
    <div class="scholar-template-element-card__body">
        <?php if ($hasDisplayTitle): ?>
            <h3 class="scholar-template-element-card__name"><?= Html::encode($displayTitle) ?></h3>
        <?php endif; ?>
        <div class="scholar-template-element-card__meta">
            <span class="scholar-template-element-card__type"><?= Html::encode($typeMeta['label']) ?></span>
            <?php if (! empty($inSidebar)): ?>
                <span class="scholar-template-element-card__chip">
                    <i class="fa-solid fa-table-columns" aria-hidden="true"></i> Sidebar
                </span>
            <?php endif; ?>
        </div>
        <?php if ($hasElementDescription): ?>
            <div class="scholar-template-element-card__desc">
                <?= HtmlContentSanitizer::purify($displayDescription) ?>
            </div>
        <?php elseif (! empty($typeMeta['description'])): ?>
            <p class="scholar-template-element-card__desc scholar-template-element-card__desc--type">
                <?= Html::encode($typeMeta['description']) ?>
            </p>
        <?php endif; ?>
        <?php if (! empty($hints)): ?>
            <ul class="scholar-template-element-card__hints">
                <?php foreach ($hints as $hint): ?>
                    <li><?= Html::encode($hint) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <div class="scholar-template-element-card__placeholder" aria-hidden="true">
            <span></span><span></span><span></span>
        </div>
    </div>
</article>
