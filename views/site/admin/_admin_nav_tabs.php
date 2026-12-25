<?php

use app\models\AdminAccess;
use yii\helpers\Html;

/** @var string $section */
$tabs = [
    'overview' => ['label' => 'Overview', 'route' => ['admin/overview'], 'superadminOnly' => true],
    'users' => ['label' => 'Users', 'route' => ['admin/users'], 'superadminOnly' => true],
    'indicators' => ['label' => 'Indicators', 'route' => ['admin/indicators'], 'adminOnly' => true],
    'spaces' => ['label' => 'Spaces', 'route' => ['admin/spaces'], 'adminOnly' => true],
    'profiles' => ['label' => 'Profile Templates', 'route' => ['admin/profiles']],
    'logos' => ['label' => 'Logos', 'route' => ['admin-logos/index'], 'adminOnly' => true],
    'options' => ['label' => 'Options', 'route' => ['admin/options'], 'adminOnly' => true],
];

$isSuperAdmin = ! Yii::$app->user->isGuest && Yii::$app->user->identity->isSuperAdmin();
$isTemplateEditorOnly = AdminAccess::isTemplateEditorOnly();
?>

<ul class="nav nav-tabs green-nav-tabs" style="margin-bottom: 30px;">
    <?php foreach ($tabs as $key => $tab) : ?>
        <?php if (! $isSuperAdmin && ! empty($tab['superadminOnly'])) {
    continue;
} ?>
        <?php if ($isTemplateEditorOnly && ! empty($tab['adminOnly'])) {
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
