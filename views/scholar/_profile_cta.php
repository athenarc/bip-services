<?php

/**
 * "Sign In" / "Create Profile" / "My profile" button of the Scholar landing and search pages.
 *
 * @var app\models\Researcher|null $researcher the signed-in user's researcher record, if any
 * @var string $class extra CSS classes
 */

use yii\helpers\Html;
use yii\helpers\Url;

if (Yii::$app->user->isGuest) {
    $label = 'Sign In';
    $icon = 'fa-right-to-bracket';
} elseif (! isset($researcher->orcid)) {
    $label = 'Create Profile';
    $icon = 'fa-user-plus';
} else {
    $label = 'My profile';
    $icon = 'fa-user-graduate';
}
?>
<a href="<?= Url::to(['scholar/profile']) ?>" class="btn btn-default <?= Html::encode($class ?? '') ?>">
    <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
    <span><?= Html::encode($label) ?></span>
</a>
