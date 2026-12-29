<?php

/**
 * Shared sidebar brand header (logo + service name + tagline) used by the
 * Finder, Library and Scholar sidebars. Styles: css/library-sidebar-toggle.css.
 *
 * @var string $service Service name shown in emphasis (e.g. "Library").
 * @var string|null $logoHtml Optional custom logo markup; defaults to the displayed BIP! logo.
 * @var string|null $label Optional plain label replacing service name + tagline (e.g. a space name).
 * @var string $extraClass Optional extra CSS classes for the wrapper.
 * @var array|string|null $url Optional link for the logo and name; Scholar defaults to its home page.
 */

use app\components\LogoWidget;
use yii\helpers\Html;

$service = $service ?? '';
$logoHtml = $logoHtml ?? null;
$label = $label ?? null;
$extraClass = $extraClass ?? '';
// Scholar's logo and name always lead to the Scholar home page.
$url = $url ?? ($service === 'Scholar' ? ['scholar/index'] : null);
$tag = $url !== null ? 'a' : 'div';
$linkAttrs = $url !== null ? ' href="' . Html::encode(\yii\helpers\Url::to($url)) . '" title="' . Html::encode(($service ?: 'BIP!') . ' home') . '"' : '';
?>
<<?= $tag ?> class="finder-sidebar-brand<?= $url !== null ? ' finder-sidebar-brand-link' : '' ?><?= $extraClass !== '' ? ' ' . Html::encode($extraClass) : '' ?>"<?= $linkAttrs ?>>
    <?= $logoHtml ?? LogoWidget::widget() ?>
    <p class="finder-sidebar-quote grey-text">
        <?php if ($label !== null): ?>
            <?= Html::encode($label) ?>
        <?php else: ?>
            <span class="finder-sidebar-quote-emphasis main-green"><?= Html::encode($service) ?></span>
            <span class="finder-sidebar-quote-lead">Amplifying valuable<br>research</span>
        <?php endif; ?>
    </p>
</<?= $tag ?>>
