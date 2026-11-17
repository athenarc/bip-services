<?php

/**
 * Element editor: "Bulleted List" settings (rendered by create-update-element.php,
 * which passes all of its variables, including $form).
 *
 * @var yii\web\View $this
 * @var yii\widgets\ActiveForm $form
 * @var app\models\Elements $elementModel
 * @var int $template_id
 */

?>
<div id="element-type-Bulleted-List" class="element-type-section">

<?php if ($elementModel->isNewRecord || $elementModel->type == 'Bulleted List'): ?>
    <?= $form->field($elementBulletedListModel, 'title')->textInput(['maxlength' => true]); ?>
    <?= $form->field($elementBulletedListModel, 'heading_type')->dropDownList([
            'h1' => 'H1',
            'h2' => 'H2',
            'h3' => 'H3',
            'h4' => 'H4',
            'h5' => 'H5',
            'h6' => 'H6',
        ], ['prompt' => 'Select header size']) ?>
    <?= $form->field($elementBulletedListModel, 'description')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin']); ?>
    <?= $form->field($elementBulletedListModel, 'elements_number')->textInput([
        'type' => 'number',
        'class' => 'search-box form-control',
        'min' => 1,
        'step' => 1,
        'placeholder' => 'Enter a positive integer'
    ])->hint('Leave empty to allow for dynamic additions and removals.') ?>

    <!-- Margin settings -->
    <div class="panel panel-default" style="margin-top: 20px;">
        <div class="panel-heading">
            <strong>Margins</strong>
        </div>
        <div class="panel-body">
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementBulletedListModel, 'margin_top')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementBulletedListModel, 'margin_right')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementBulletedListModel, 'margin_bottom')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementBulletedListModel, 'margin_left')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
        </div>
    </div>

<?php endif; ?>

</div>
