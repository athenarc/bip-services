<?php

/**
 * Shared BIP loading indicator. Toggle with class `is-visible`.
 *
 * @var yii\web\View $this
 * @var string|null $id
 * @var string $title
 * @var string|false|null $subtitle  false omits the subtitle line
 * @var string $extraClass
 * @var bool $hidden                 start hidden (typical for #loading_results)
 * @var bool $embed                  prefer compact pulse-dots styling (modals)
 * @var bool $compact
 * @var string $variant              orbit (default) | dots (tight modals)
 */

use yii\helpers\Html;

$id = $id ?? null;
$title = $title ?? 'Loading';
if (! isset($subtitle)) {
    $subtitle = 'This usually takes a couple of seconds';
}
$extraClass = trim((string) ($extraClass ?? ''));
$hidden = isset($hidden) ? (bool) $hidden : true;
$embed = ! empty($embed);
$compact = ! empty($compact);
if (! isset($variant) || $variant === '') {
    $variant = ($compact || $embed) ? 'dots' : 'orbit';
}
$variant = $variant === 'dots' ? 'dots' : 'orbit';
if ($variant === 'dots') {
    $compact = true;
}

$classes = trim(
    'bip-loading '
    . ($compact ? 'bip-loading--compact ' : '')
    . ($variant === 'dots' ? 'bip-loading--dots ' : '')
    . (! $hidden ? 'is-visible ' : '')
    . $extraClass
);
$attrs = [
    'class' => $classes,
    'role' => 'status',
    'aria-live' => 'polite',
];

if ($id) {
    $attrs['id'] = $id;
}
?>
<div <?= Html::renderTagAttributes($attrs) ?>>
    <?php if ($variant === 'dots'): ?>
        <div class="bip-loading-mark bip-loading-mark--dots" aria-hidden="true">
            <span class="bip-loading-dot"></span>
            <span class="bip-loading-dot"></span>
            <span class="bip-loading-dot"></span>
        </div>
    <?php else: ?>
        <div class="bip-loading-mark bip-loading-mark--orbit" aria-hidden="true">
            <span class="bip-loading-ring"></span>
            <span class="bip-loading-core"></span>
        </div>
    <?php endif; ?>
    <div class="bip-loading-copy">
        <div class="bip-loading-title"><?= Html::encode($title) ?></div>
        <?php if ($subtitle !== false && $subtitle !== null && $subtitle !== ''): ?>
            <div class="bip-loading-sub"><?= Html::encode($subtitle) ?></div>
        <?php endif; ?>
    </div>
</div>
