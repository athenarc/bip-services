<?php

/**
 * New category form (existing categories are edited from the landing page,
 * this page is only shown again for them when saving fails validation).
 *
 * @var yii\web\View $this
 * @var app\models\ProfileTemplateCategories $templateCategoryModel
 * @var string $section
 */

use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

$this->title = 'BIP! Services - Admin - ' . ($templateCategoryModel->isNewRecord ? 'New category' : $templateCategoryModel->name);

$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerJsFile('@web/js/third-party/tinymce_8.5.1/tinymce.min.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);
$this->registerJsFile('@web/js/tinymceAdminPanel.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);

$backUrl = $templateCategoryModel->isNewRecord ? ['profiles'] : ['profiles', 'category' => $templateCategoryModel->id];
?>

<?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

<div class="admin-category-form">
    <div class="admin-page-header">
        <div>
            <ol class="admin-breadcrumb">
                <li><?= Html::a('Profile templates', ['profiles']) ?></li>
                <?php if (! $templateCategoryModel->isNewRecord): ?>
                    <li><?= Html::a(Html::encode($templateCategoryModel->getOldAttribute('name')), $backUrl) ?></li>
                <?php endif; ?>
            </ol>
            <h2 class="admin-page-title"><?= $templateCategoryModel->isNewRecord ? 'New category' : 'Category settings' ?></h2>
        </div>
    </div>

    <div class="admin-section-card">
        <?php $form = ActiveForm::begin(); ?>
            <?= $form->field($templateCategoryModel, 'name')->textInput(['maxlength' => true, 'autofocus' => $templateCategoryModel->isNewRecord]) ?>
            <?= $form->field($templateCategoryModel, 'description')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin']) ?>
            <?= $form->field($templateCategoryModel, 'visible')->checkbox()->hint('Hidden categories, and their templates, are not offered to researchers.') ?>
            <div class="admin-save-bar">
                <?= Html::a('Cancel', $backUrl, ['class' => 'btn btn-default btn-sm']) ?>
                <?= Html::submitButton('<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> ' . ($templateCategoryModel->isNewRecord ? 'Create category' : 'Save category'), ['class' => 'btn btn-success btn-sm']) ?>
            </div>
        <?php ActiveForm::end(); ?>
    </div>
</div>
