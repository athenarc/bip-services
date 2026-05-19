<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var array $member */
$links = [];

if (! empty($member['website'])) {
    $links[] = [
        'url' => $member['website'],
        'icon' => 'fa-solid fa-globe',
        'title' => 'Website',
    ];
}

if (! empty($member['scholar'])) {
    $links[] = [
        'url' => Url::to(['scholar/profile/' . $member['scholar']]),
        'icon' => 'fa-solid fa-graduation-cap',
        'title' => 'BIP! Scholar profile',
    ];
}

if (! empty($member['linkedin'])) {
    $links[] = [
        'url' => $member['linkedin'],
        'icon' => 'fa-brands fa-linkedin',
        'title' => 'LinkedIn',
    ];
}

if (! empty($member['email'])) {
    $links[] = [
        'url' => 'mailto:' . $member['email'],
        'icon' => 'fa-solid fa-envelope',
        'title' => $member['email'],
    ];
}

if (empty($links)) {
    return;
}
?>

<div class="team-member-links">
    <?php foreach ($links as $link): ?>
        <?php
            $linkOptions = [
                'class' => 'team-member-link',
                'title' => $link['title'],
                'aria-label' => $link['title'],
                'encode' => false,
            ];

            if (strpos($link['url'], 'mailto:') !== 0) {
                $linkOptions['target'] = '_blank';
                $linkOptions['rel'] = 'noopener noreferrer';
            }
        ?>
        <?= Html::a(
            '<i class="' . $link['icon'] . '" aria-hidden="true"></i>',
            $link['url'],
            $linkOptions
        ) ?>
    <?php endforeach; ?>
</div>
