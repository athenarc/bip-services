<?php

use app\models\AdminAccess;
use app\models\ProfileTemplateCategories;
use app\models\Templates;
use yii\helpers\Html;

/* @var Templates|null $templateModel */
/* @var int|null $categoryId */
/* @var string|null $categoryName */
/* @var string|null $pageAction view|update|new */
/* @var string|null $templateUrl */
/* @var string|null $templateReturn */

$pageAction = $pageAction ?? null;
$templateReturn = $templateReturn ?? null;
$templateReturnParams = AdminAccess::templateReturnParams($templateReturn);
$templateUrl = $templateUrl ?? null;

$categoryId = $categoryId ?? ($templateModel !== null ? $templateModel->profile_template_category_id : null);
$categoryName = $categoryName ?? null;

if ($categoryName === null && $templateModel !== null && $templateModel->profileTemplateCategory !== null) {
    $categoryName = $templateModel->profileTemplateCategory->name;
}

if ($categoryName === null && $categoryId) {
    $category = ProfileTemplateCategories::findOne($categoryId);
    $categoryName = $category !== null ? $category->name : '';
}

if ($categoryId && $categoryName !== '' && ! AdminAccess::isTemplateEditorOnly()) : ?>
    <li class="breadcrumb-item">
        <?= Html::a(Html::encode($categoryName), ['view-template-category', 'id' => $categoryId]) ?>
    </li>
<?php endif ?>

<?php if ($templateModel !== null && ! $templateModel->isNewRecord) : ?>
    <li class="breadcrumb-item">
        <?php if ($pageAction === 'view' && $templateUrl) : ?>
            <?= Html::a(
    Html::encode($templateModel->name) . ' <i class="fa fa-external-link-square" aria-hidden="true"></i>',
    $templateUrl,
    ['class' => 'main-green', 'target' => '_blank']
) ?>
        <?php elseif ($pageAction !== null) : ?>
            <?= Html::encode($templateModel->name) ?>
        <?php else : ?>
            <?= Html::a(
    Html::encode($templateModel->name),
    array_merge(['view-template', 'id' => $templateModel->id], $templateReturnParams)
) ?>
        <?php endif ?>
    </li>
<?php endif ?>

<?php if ($pageAction !== null) : ?>
    <li class="breadcrumb-item active"><?= Html::encode($pageAction) ?></li>
<?php endif ?>
