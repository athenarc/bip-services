<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;

/* @var yii\web\View $this */
/* @var app\models\ProfileTemplateCategories $model */
/* @var yii\widgets\ActiveForm $form */

$this->registerJsFile('@web/js/third-party/tinymce_5.10.0/tinymce.min.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/tinymceAdminPanel.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);

$back_url = ($templateCategoryModel->isNewRecord) ? ['admin-profiles'] : ['view-template-category', 'id' => $templateCategoryModel->id];

?>

<div class="profile-template-categories-create-update">

    <?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb breadcrumb-admin">
            <li class="breadcrumb-item"><?= Html::a('Template categories', Url::to(['site/admin-profiles'])) ?></li>
            <?php if ($templateCategoryModel->isNewRecord): ?>
                <li class="breadcrumb-item active">new</li>
            <?php else: ?>
                <li class="breadcrumb-item"><?= Html::encode($templateCategoryModel->name) ?></li>
                <li class="breadcrumb-item active">update</li>
            <?php endif; ?>
        </ol>
    </nav>
    
    <div class="profile-template-categories-form">

        <?php $form = ActiveForm::begin(); ?>

        <div style="margin-bottom:10px;">
            <?= Html::a('<i class="fa-solid fa-arrow-left"></i> Back', $back_url, ['class' => 'btn btn-default']) ?>
            <?= Html::resetButton('<i class="fa-solid fa-rotate-left"></i> Reset', ['class' => 'btn btn-default pull-right']) ?>
        </div>

        <?= $form->field($templateCategoryModel, 'name')->textInput(['maxlength' => true]) ?>

        <?= $form->field($templateCategoryModel, 'description')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin']) ?>

        <?= $form->field($templateCategoryModel, 'visible')->checkbox() ?>

        <div class="form-group">
            <?= Html::submitButton('<i class="fa-solid fa-floppy-disk"></i> Save', ['class' => 'btn btn-success']) ?>
            <?= Html::a('<i class="fa-solid fa-xmark"></i> Cancel', $back_url, ['class' => 'btn btn-danger']) ?>
        </div>

        <?php ActiveForm::end(); ?>

    </div>

</div>
