<?php

/**
 * Shared sidebar brand header (logo + service name + tagline) used by the
 * Finder, Library and Scholar sidebars. Styles: css/library-sidebar-toggle.css.
 *
 * @var string $service Service name shown in emphasis (e.g. "Library").
 * @var string|null $logoHtml Optional custom logo markup; defaults to the BIP! flame logo.
 * @var string|null $label Optional plain label replacing service name + tagline (e.g. a space name).
 * @var string $extraClass Optional extra CSS classes for the wrapper.
 */

use yii\helpers\Html;

$service = $service ?? '';
$logoHtml = $logoHtml ?? null;
$label = $label ?? null;
$extraClass = $extraClass ?? '';
?>
<div class="finder-sidebar-brand<?= $extraClass !== '' ? ' ' . Html::encode($extraClass) : '' ?>">
    <?= $logoHtml ?? $this->render('/site/_logo-flame') ?>
    <p class="finder-sidebar-quote grey-text">
        <?php if ($label !== null): ?>
            <?= Html::encode($label) ?>
        <?php else: ?>
            <span class="finder-sidebar-quote-emphasis main-green"><?= Html::encode($service) ?></span>
            <span class="finder-sidebar-quote-lead">Amplifying valuable<br>research</span>
        <?php endif; ?>
    </p>
</div>
