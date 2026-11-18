<?php

/**
 * Listing status chip for a template (Listed / Pending approval / Unlisted), plus a
 * "Category hidden" chip when the template's category is not shown on profiles.
 *
 * @var app\models\Templates $model
 */

use app\models\Templates;
use yii\helpers\Html;

$status = $model->getListingStatus();
$icons = [
    Templates::STATUS_LISTED => 'fa-circle-check',
    Templates::STATUS_PENDING => 'fa-clock',
    Templates::STATUS_UNLISTED => 'fa-pen-to-square',
];
$titles = [
    Templates::STATUS_LISTED => 'Researchers can choose this template on their profile',
    Templates::STATUS_PENDING => 'Listing requested, awaiting administrator review',
    Templates::STATUS_UNLISTED => 'Not offered to researchers yet',
];
?>
<span class="admin-chip is-<?= Html::encode($status) ?>" title="<?= Html::encode($titles[$status]) ?>">
    <i class="fa-solid <?= $icons[$status] ?>" aria-hidden="true"></i>
    <?= Html::encode(Templates::listingStatusLabels()[$status]) ?>
</span>
<?php if ($model->profileTemplateCategory !== null && ! $model->profileTemplateCategory->visible): ?>
    <span class="admin-chip is-hidden" title="The category of this template is hidden, so it is not offered to researchers">
        <i class="fa-solid fa-eye-slash" aria-hidden="true"></i> Category hidden
    </span>
<?php endif; ?>
