<?php

use yii\helpers\Html;

/** @var string $section */
$tabs = [
    'overview' => ['label' => 'Overview', 'route' => ['site/admin-overview']],
    'users' => ['label' => 'Users', 'route' => ['site/admin-users']],
    'indicators' => ['label' => 'Indicators', 'route' => ['site/admin-indicators']],
    'spaces' => ['label' => 'Spaces', 'route' => ['site/admin-spaces']],
    'profiles' => ['label' => 'Profile Templates', 'route' => ['site/admin-profiles']],
    'options' => ['label' => 'Options', 'route' => ['site/admin-options']],
];
?>

<ul class="nav nav-tabs green-nav-tabs" style="margin-bottom: 30px;">
    <?php foreach ($tabs as $key => $tab) : ?>
        <li class="<?= $section === $key ? 'active' : '' ?>">
            <?php if ($section === $key) : ?>
                <a><?= Html::encode($tab['label']) ?></a>
            <?php else : ?>
                <?= Html::a($tab['label'], $tab['route']) ?>
            <?php endif ?>
        </li>
    <?php endforeach ?>
</ul>
