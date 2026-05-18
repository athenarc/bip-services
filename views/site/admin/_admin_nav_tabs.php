<?php

use yii\helpers\Html;

/** @var string $section */
$tabs = [
    'overview' => ['label' => 'Overview', 'route' => ['admin/overview']],
    'users' => ['label' => 'Users', 'route' => ['admin/users'], 'superadminOnly' => true],
    'indicators' => ['label' => 'Indicators', 'route' => ['admin/indicators']],
    'spaces' => ['label' => 'Spaces', 'route' => ['admin/spaces']],
    'profiles' => ['label' => 'Profile Templates', 'route' => ['admin/profiles']],
    'options' => ['label' => 'Options', 'route' => ['admin/options']],
];

$isSuperAdmin = ! Yii::$app->user->isGuest && Yii::$app->user->identity->isSuperAdmin();
?>

<ul class="nav nav-tabs green-nav-tabs" style="margin-bottom: 30px;">
    <?php foreach ($tabs as $key => $tab) : ?>
        <?php if (! $isSuperAdmin && ! empty($tab['superadminOnly'])) {
    continue;
} ?>
        <li class="<?= $section === $key ? 'active' : '' ?>">
            <?php if ($section === $key) : ?>
                <a><?= Html::encode($tab['label']) ?></a>
            <?php else : ?>
                <?= Html::a($tab['label'], $tab['route']) ?>
            <?php endif ?>
        </li>
    <?php endforeach ?>
</ul>
