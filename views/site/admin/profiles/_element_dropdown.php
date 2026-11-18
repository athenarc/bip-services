<?php

/**
 * Element editor: "Dropdown" settings (rendered by create-update-element.php,
 * which passes all of its variables, including $form).
 *
 * @var yii\web\View $this
 * @var yii\widgets\ActiveForm $form
 * @var app\models\Elements $elementModel
 * @var int $template_id
 */

use kidzen\dynamicform\DynamicFormWidget;
use yii\helpers\Html;

?>
<?php if ($elementModel->isNewRecord || $elementModel->type == 'Dropdown'): ?>
    <div id="element-type-Dropdown" class="element-type-section">
            <?= $form->field($elementDropdownModel, 'title')->textInput([
                'class' => 'search-box form-control',
            ]) ?>

            <?= $form->field($elementDropdownModel, 'heading_type')->dropDownList([
                'h1' => 'H1',
                'h2' => 'H2',
                'h3' => 'H3',
                'h4' => 'H4',
                'h5' => 'H5',
                'h6' => 'H6',
            ], ['prompt' => 'Select header size']) ?>
                            
            <?= $form->field($elementDropdownModel, 'description')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin']); ?>

            <?= $form->field($elementDropdownModel, 'hide_when_empty')->checkbox([
                'class' => ['green-checkbox'],
            ])->label(false) ?>
            
        <?php
            DynamicFormWidget::begin([
                'widgetContainer' => 'dynamicform_wrapper_dropdown_element', // required: only alphanumeric characters plus "_" [A-Za-z0-9_]
                'widgetBody' => '.container-items-dropdown-element', // required: css class selector
                'widgetItem' => '.item-dropdown-element', // required: css class
                // 'limit' => 4, // the maximum times, an element can be cloned (default 999)
                'min' => 1, // 0 or 1 (default 1)
                'insertButton' => '.add-item-dropdown-element', // css class
                'deleteButton' => '.remove-item-dropdown-element', // css class
                'model' => $elementDropdownOptionsModels[0],
                'formId' => 'element-form',
                'formFields' => [
                    'option_name',
                ],
            ]);
            ?>
            <div style = "margin-bottom:10px">
                <label class="pull-left" style="font-size: inherit;" >Dropdown Options</label>
                <div class="pull-right">
                    <button type="button" class="add-item-dropdown-element btn btn-success btn-xs"><i class="glyphicon glyphicon-plus"></i></button>
                </div>
                <div class="clearfix"></div>
            </div>
            <div class="container-items-dropdown-element"><!-- widgetContainer -->
                <?php foreach ($elementDropdownOptionsModels as $i => $elementDropdownOptionsModel): ?>
                    <div class="item-dropdown-element panel panel-default"><!-- widgetBody -->
                        <div class="panel-heading panel-heading-unset">
                            <div class="pull-right">
                                <button type="button" class="remove-item-dropdown-element btn btn-danger btn-xs"><i class="glyphicon glyphicon-minus"></i></button>
                            </div>
                            <div class="clearfix"></div>
                        </div>
                        <div class="panel-body">
                            <?php
                                // necessary for update action.
                                if (! $elementDropdownOptionsModel->isNewRecord) {
                                    echo Html::activeHiddenInput($elementDropdownOptionsModel, "[{$i}]id");
                                }
                            ?>
                            <div class="row">
                                <div class="col-xs-12">
                                    <?= $form->field($elementDropdownOptionsModel, "[{$i}]option_name")->textInput(['maxlength' => true, 'class' => 'search-box form-control']) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php DynamicFormWidget::end(); ?>
        
        <!-- Margin settings -->
        <div class="panel panel-default" style="margin-top: 20px;">
            <div class="panel-heading">
                <strong>Margins</strong>
            </div>
            <div class="panel-body">
                <div class="row">
                <div class="col-sm-6">
                    <?= $form->field($elementDropdownModel, 'margin_top')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($elementDropdownModel, 'margin_right')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                </div>
                <div class="row">
                <div class="col-sm-6">
                    <?= $form->field($elementDropdownModel, 'margin_bottom')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($elementDropdownModel, 'margin_left')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                </div>
            </div>
        </div>
    </div>
<?php endif ?>
