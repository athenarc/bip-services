<?php

/**
 * Element editor: "Section Divider" settings (rendered by create-update-element.php,
 * which passes all of its variables, including $form).
 *
 * @var yii\web\View $this
 * @var yii\widgets\ActiveForm $form
 * @var app\models\Elements $elementModel
 * @var int $template_id
 */

?>
<div id="element-type-Section-Divider" class="element-type-section">

    <?php if ($elementModel->isNewRecord): ?>
        <?= $form->field($elementDividersFormModel, 'title')->textInput(['maxlength' => true]); ?>
        <?= $form->field($elementDividersFormModel, 'heading_type')->dropDownList([
            'h1' => 'H1',
            'h2' => 'H2',
            'h3' => 'H3',
            'h4' => 'H4',
            'h5' => 'H5',
            'h6' => 'H6',
        ], ['prompt' => 'Select header size']) ?>
        <?= $form->field($elementDividersFormModel, 'description')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin']); ?>
        <?= $form->field($elementDividersFormModel, 'show_description_tooltip')->checkbox(['checked' => true]) ?>

        <h3>Padding</h3>
        <?= $form->field($elementDividersFormModel, 'top_padding')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
        <?= $form->field($elementDividersFormModel, 'bottom_padding')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>

        <h3>Horizontal rule</h3>
        <?= $form->field($elementDividersFormModel, 'show_top_hr')->checkbox() ?>
        <?= $form->field($elementDividersFormModel, 'show_bottom_hr')->checkbox() ?>

        <!-- Margin settings -->
        <div class="panel panel-default" style="margin-top: 20px;">
        <div class="panel-heading">
            <strong>Margins</strong>
        </div>
        <div class="panel-body">
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementDividersFormModel, 'margin_top')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementDividersFormModel, 'margin_right')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementDividersFormModel, 'margin_bottom')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementDividersFormModel, 'margin_left')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
        </div>
        </div>

    <?php else: ?>
        <?php if ($elementModel->type == 'Section Divider'): ?>
            <?= $form->field($elementDividersFormModel, 'title')->textInput(['value' => $elementDividersModel->title, 'maxlength' => true]); ?>
            <?= $form->field($elementDividersFormModel, 'heading_type')->dropDownList([
                'h1' => 'H1',
                'h2' => 'H2',
                'h3' => 'H3',
                'h4' => 'H4',
                'h5' => 'H5',
                'h6' => 'H6',
            ], [
                'prompt' => 'Select header size',
                'value' => $elementDividersModel->heading_type, // Pre-select saved value
            ]) ?>
            <?= $form->field($elementDividersFormModel, 'description')->textarea(['value' => $elementDividersModel->description, 'rows' => 6, 'class' => 'rich_text_area_admin']); ?>
            <?= $form->field($elementDividersFormModel, 'show_description_tooltip')->checkbox([
                'checked' => $elementDividersModel->show_description_tooltip ? true : false,
            ]) ?>
        
            <h3>Padding</h3>
            <?= $form->field($elementDividersFormModel, 'top_padding')->textInput(['value' => $elementDividersModel->top_padding, 'maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>

            <?= $form->field($elementDividersFormModel, 'bottom_padding')->textInput(['value' => $elementDividersModel->bottom_padding, 'maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>

            <h3>Horizontal rule</h3>

            <?= $form->field($elementDividersFormModel, 'show_top_hr')->checkbox([
                'checked' => $elementDividersModel->show_top_hr ? true : false,
            ]) ?>

            <?= $form->field($elementDividersFormModel, 'show_bottom_hr')->checkbox([
                'checked' => $elementDividersModel->show_bottom_hr ? true : false,
            ]) ?>

            <!-- Margin settings -->
            <div class="panel panel-default" style="margin-top: 20px;">
            <div class="panel-heading">
                <strong>Margins</strong>
            </div>
            <div class="panel-body">
                <div class="row">
                <div class="col-sm-6">
                    <?= $form->field($elementDividersFormModel, 'margin_top')->textInput(['value' => $elementDividersModel->margin_top, 'maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($elementDividersFormModel, 'margin_right')->textInput(['value' => $elementDividersModel->margin_right, 'maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                </div>
                <div class="row">
                <div class="col-sm-6">
                    <?= $form->field($elementDividersFormModel, 'margin_bottom')->textInput(['value' => $elementDividersModel->margin_bottom, 'maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($elementDividersFormModel, 'margin_left')->textInput(['value' => $elementDividersModel->margin_left, 'maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                </div>
            </div>
            </div>
        <?php endif ?>
    <?php endif ?>
</div>
