<?php

use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

/* @var yii\web\View $this */
/* @var app\models\AssessmentFrameworks $frameworkModel */
/* @var yii\widgets\ActiveForm $form */

$this->registerJsFile('@web/js/third-party/tinymce_5.10.0/tinymce.min.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/tinymceAdminPanel.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);

?>

<div class="assessment-frameworks-create-update">

    <?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

    <?php if ($frameworkModel->isNewRecord): ?>
        <h1>Create Assessment Framework</h1>
    <?php else: ?>
        <h1>Update Framework: <?= $frameworkModel->name ?></h1>
    <?php endif ?>

    <div class="assessment-frameworks-form">
        <?php $form = ActiveForm::begin(); ?>

        <?= $form->field($frameworkModel, 'name')->textInput(['maxlength' => true]) ?>
        <?= $form->field($frameworkModel, 'webpage')->textInput(['maxlength' => true]) ?>
        <?= $form->field($frameworkModel, 'description')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin']) ?>

        <div class="form-group">
            <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
            <?= Html::resetButton('Reset', ['class' => 'btn btn-danger']) ?>
            <?= Html::a('Back', ['view-framework', 'id' => $frameworkModel->id], ['class' => 'btn btn-default']) ?>
        </div>

        <?php ActiveForm::end(); ?>
    </div>
</div>
