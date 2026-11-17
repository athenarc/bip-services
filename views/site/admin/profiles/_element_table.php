<?php

/**
 * Element editor: "Table" settings (rendered by create-update-element.php,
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
<?php if ($elementModel->isNewRecord || $elementModel->type == 'Table'): ?>
    <div id="element-type-Table" class="element-type-section">
            <?= $form->field($elementTableModel, 'title')->textInput([
                'class' => 'search-box form-control',
            ]) ?>

            <?= $form->field($elementTableModel, 'heading_type')->dropDownList([
                'h1' => 'H1',
                'h2' => 'H2',
                'h3' => 'H3',
                'h4' => 'H4',
                'h5' => 'H5',
                'h6' => 'H6',
            ], ['prompt' => 'Select header size']) ?>
                            
            <?= $form->field($elementTableModel, 'description')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin']); ?>

            <?= $form->field($elementTableModel, 'hide_when_empty')->checkbox([
                'class' => ['green-checkbox'],
            ])->label(false) ?>

            <?= $form->field($elementTableModel, 'max_rows')->textInput([
                            'type' => 'number',
                            'class' => 'search-box form-control',
                            'min' => 1,
                            'step' => 1,
                            'placeholder' => 'Enter a positive integer'
                        ])->hint('Leave empty to allow for dynamic additions and removals.') ?>
                                
        <?php
            DynamicFormWidget::begin([
                'widgetContainer' => 'dynamicform_wrapper_table_element', // required: only alphanumeric characters plus "_" [A-Za-z0-9_]
                'widgetBody' => '.container-items-table-element', // required: css class selector
                'widgetItem' => '.item-table-element', // required: css class
                // 'limit' => 4, // the maximum times, an element can be cloned (default 999)
                'min' => 1, // 0 or 1 (default 1)
                'insertButton' => '.add-item-table-element', // css class
                'deleteButton' => '.remove-item-table-element', // css class
                'model' => $elementTableHeadersModels[0],
                'formId' => 'element-form',
                'formFields' => [
                    'header_name',
                    'header_width',
                ],
            ]);
            ?>
            <div style = "margin-bottom:10px">
                <label class="pull-left" style="font-size: inherit;" >Table Options</label>
                <div class="pull-right">
                    <button type="button" class="add-item-table-element btn btn-success btn-xs"><i class="glyphicon glyphicon-plus"></i></button>
                </div>
                <div class="clearfix"></div>
            </div>
            <div class="container-items-table-element"><!-- widgetContainer -->
                <?php foreach ($elementTableHeadersModels as $i => $elementTableHeadersModel): ?>
                    <div class="item-table-element panel panel-default"><!-- widgetBody -->
                        <div class="panel-heading panel-heading-unset">
                            <div class="pull-right">
                                <button type="button" class="remove-item-table-element btn btn-danger btn-xs"><i class="glyphicon glyphicon-minus"></i></button>
                            </div>
                            <div class="clearfix"></div>
                        </div>
                        <div class="panel-body">
                            <?php
                                // necessary for update action.
                                if (! $elementTableHeadersModel->isNewRecord) {
                                    echo Html::activeHiddenInput($elementTableHeadersModel, "[{$i}]id");
                                }
                            ?>
                            <div class="row">
                                <div class="col-xs-12">
                                    <?= $form->field($elementTableHeadersModel, "[{$i}]header_name")->textInput(['maxlength' => true, 'class' => 'search-box form-control']) ?>
                                    <?= $form->field($elementTableHeadersModel, "[{$i}]header_width")->textInput([
                                                                                                                'type' => 'number',
                                                                                                                'class' => 'search-box form-control',
                                                                                                                'min' => 1,
                                                                                                                'step' => 1,
                                                                                                                'placeholder' => 'Enter a positive integer less than 100 e.g., 30'
                                                                                                                ])->hint('All header width inputs must sum to 100. If some widths are left unspecified, the remaining table columns will evenly share the leftover space.') ?>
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
                    <?= $form->field($elementTableModel, 'margin_top')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($elementTableModel, 'margin_right')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                </div>
                <div class="row">
                <div class="col-sm-6">
                    <?= $form->field($elementTableModel, 'margin_bottom')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                <div class="col-sm-6">
                    <?= $form->field($elementTableModel, 'margin_left')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
                </div>
                </div>
            </div>
        </div>
    </div>
<?php endif ?>
