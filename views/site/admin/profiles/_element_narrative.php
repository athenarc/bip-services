<?php

/**
 * Element editor: "Narrative" settings (rendered by create-update-element.php,
 * which passes all of its variables, including $form).
 *
 * @var yii\web\View $this
 * @var yii\widgets\ActiveForm $form
 * @var app\models\Elements $elementModel
 * @var int $template_id
 */

use app\models\ElementNarratives;

?>
<div id="element-type-Narrative" class="element-type-section">

    <?php if ($elementModel->isNewRecord): ?>
        <?= $form->field($elementNarrativesFormModel, 'title')->textInput(['maxlength' => true]); ?>
        <?= $form->field($elementNarrativesFormModel, 'heading_type')->dropDownList([
            'h1' => 'H1',
            'h2' => 'H2',
            'h3' => 'H3',
            'h4' => 'H4',
            'h5' => 'H5',
            'h6' => 'H6',
        ], ['prompt' => 'Select header size']) ?>
        <?= $form->field($elementNarrativesFormModel, 'description')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin']); ?>
        <?= $form->field($elementNarrativesFormModel, 'tip')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin'])->hint('This optional tip will help users understand the narrative more clearly.'); ?>
        <?= $form->field($elementNarrativesFormModel, 'limit_type')->dropDownList(ElementNarratives::getLimitTypeList())->hint('Choose to limit the text of this element by words or characters.') ?>
        <?= $form->field($elementNarrativesFormModel, 'limit_value')->textInput()->hint('Number of allowed words or characters for this text. Use 0 for no limit.') ?>
        <?= $form->field($elementNarrativesFormModel, 'hide_when_empty')->checkbox([
            'checked' => false,
            'class' => ['green-checkbox', 'hide-when-empty-checkbox'],
        ])->label(false) ?>
        
        <!-- Margin settings -->
        <div class="panel panel-default" style="margin-top: 20px;">
            <div class="panel-heading">
                <strong>Margins</strong>
            </div>
            <div class="panel-body">
                <div class="row">
                <div class="col-sm-6">
                    <?= $form->field($elementNarrativesModel, 'margin_top')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($elementNarrativesModel, 'margin_right')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                </div>
                <div class="row">
                <div class="col-sm-6">
                    <?= $form->field($elementNarrativesModel, 'margin_bottom')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($elementNarrativesModel, 'margin_left')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php if ($elementModel->type == 'Narrative'): ?>
            <?= $form->field($elementNarrativesFormModel, 'title')->textInput(['value' => $elementNarrativesModel->title, 'maxlength' => true]); ?>
            <?= $form->field($elementNarrativesFormModel, 'heading_type')->dropDownList(['h1' => 'H1',
            'h2' => 'H2',
            'h3' => 'H3',
            'h4' => 'H4',
            'h5' => 'H5',
            'h6' => 'H6'], ['prompt' => 'Select header size', 'value' => $elementNarrativesModel->heading_type]) ?>
            <?= $form->field($elementNarrativesFormModel, 'description')->textarea(['value' => $elementNarrativesModel->description, 'rows' => 6, 'class' => 'rich_text_area_admin']); ?>
            <?= $form->field($elementNarrativesFormModel, 'tip')->textarea(['value' => $elementNarrativesModel->tip, 'rows' => 6, 'class' => 'rich_text_area_admin']); ?>
            <?= $form->field($elementNarrativesFormModel, 'limit_type')->dropDownList($elementNarrativesModel::getLimitTypeList(), ['value' => $elementNarrativesModel->limit_type]) ?>
            <?= $form->field($elementNarrativesFormModel, 'limit_value')->textInput(['value' => $elementNarrativesModel->limit_value]) ?>

            <?php
                $isCheckedHideNarrative = false;

                if ($elementNarrativesModel->hide_when_empty) {
                    $isCheckedHideNarrative = true;
                }
            ?>
            
            <?= $form->field($elementNarrativesFormModel, 'hide_when_empty')->checkbox([
                'checked' => $isCheckedHideNarrative,
                'class' => ['green-checkbox', 'hide-when-empty-checkbox'],
            ])->label(false) ?>
            
            <!-- Margin settings -->
            <div class="panel panel-default" style="margin-top: 20px;">
                <div class="panel-heading">
                    <strong>Margins</strong>
                </div>
                <div class="panel-body">
                    <div class="row">
                    <div class="col-sm-6">
                        <?= $form->field($elementNarrativesModel, 'margin_top')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                    </div>
                    <div class="col-sm-6">
                        <?= $form->field($elementNarrativesModel, 'margin_right')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                    </div>
                    </div>
                    <div class="row">
                    <div class="col-sm-6">
                        <?= $form->field($elementNarrativesModel, 'margin_bottom')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                    </div>
                    <div class="col-sm-6">
                        <?= $form->field($elementNarrativesModel, 'margin_left')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                    </div>
                    </div>
                </div>
            </div>
        <?php endif ?>
    <?php endif ?>

</div>
