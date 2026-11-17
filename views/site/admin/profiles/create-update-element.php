<?php

/**
 * Element editor (full page) for one element type. The type is chosen beforehand
 * (element-type-picker.php) and only that type's settings are rendered, from
 * _element_<type>.php. Users who may only view the template get it read-only.
 *
 * @var yii\web\View $this
 * @var string $section
 * @var app\models\Templates $templateModel
 * @var app\models\Elements $elementModel
 * @var bool $readOnly
 * @var yii\widgets\ActiveForm $form
 */

use app\models\Elements;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\ActiveForm;

$template_id = $templateModel->id;
$readOnly = ! empty($readOnly);
$typeInfo = Elements::typeLabels()[$elementModel->type] ?? ['label' => (string) $elementModel->type, 'icon' => 'fa-cube'];
$templateUrl = ['update-template', 'id' => $template_id, '#' => 'elements'];
$partials = [
    'Bulleted List' => '_element_bulleted_list',
    'Contributions List' => '_element_contributions_list',
    'Dropdown' => '_element_dropdown',
    'Facets' => '_element_facets',
    'Indicators' => '_element_indicators',
    'Narrative' => '_element_narrative',
    'Section Divider' => '_element_section_divider',
    'Table' => '_element_table',
];

$this->title = 'BIP! Services - Admin - ' . ($elementModel->isNewRecord ? 'New element' : $elementModel->name);

$this->registerJsFile('@web/js/third-party/tinymce_8.5.1/tinymce.min.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);
$this->registerJsFile('@web/js/tinymceAdminPanel.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);
$this->registerJsFile('@web/js/third-party/sortablejs/Sortable.min.js', ['position' => View::POS_HEAD]);
$this->registerJsFile('@web/js/create_update_element.js', ['position' => View::POS_HEAD, 'depends' => [\yii\web\JqueryAsset::class]]);

$this->registerCssFile('@web/css/create-update-element.css', ['depends' => [\yii\bootstrap\BootstrapAsset::class]]);
$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
?>

<?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

<div class="elements-update">
    <div class="admin-page-header">
        <div>
            <ol class="admin-breadcrumb">
                <li><?= Html::a('Profile templates', ['profiles']) ?></li>
                <li><?= Html::a(Html::encode($templateModel->name), $templateUrl) ?></li>
            </ol>
            <h2 class="admin-page-title">
                <?= $elementModel->isNewRecord ? 'New ' . Html::encode(mb_strtolower($typeInfo['label'])) : Html::encode($elementModel->getOldAttribute('name')) ?>
                <span class="admin-chip">
                    <i class="fa-solid <?= Html::encode($typeInfo['icon']) ?>" aria-hidden="true"></i>
                    <?= Html::encode($typeInfo['label']) ?>
                </span>
            </h2>
        </div>
    </div>

    <?php if ($readOnly): ?>
        <div class="admin-readonly-note">
            <i class="fa-solid fa-lock" aria-hidden="true"></i>
            You can view this element, but not change it.
        </div>
    <?php endif; ?>

    <div class="elements-form admin-section-card">

        <?php $form = ActiveForm::begin([
            'options' => [
                'enctype' => 'multipart/form-data',
                'id' => 'element-form'
            ]
        ]);?>

        <fieldset class="admin-readonly" <?= $readOnly ? 'disabled' : '' ?>>
            <?= $form->field($elementModel, 'template_id')->hiddenInput(['value' => $template_id])->label(false) ?>
            <?= $form->field($elementModel, 'type')->hiddenInput(['id' => 'elements-type'])->label(false) ?>

            <?= $form->field($elementModel, 'name')->textInput(['maxlength' => true, 'autofocus' => $elementModel->isNewRecord]) ?>

            <?php if (isset($partials[$elementModel->type])): ?>
                <?= $this->render($partials[$elementModel->type], get_defined_vars()) ?>
            <?php endif; ?>
        </fieldset>

        <?php if (! $readOnly): ?>
            <div class="admin-save-bar">
                <?= Html::a('Cancel', $templateUrl, ['class' => 'btn btn-default btn-sm']) ?>
                <?php if ($elementModel->isNewRecord): ?>
                    <?= Html::submitButton('Save &amp; add another', ['class' => 'btn btn-default btn-sm', 'name' => 'after', 'value' => 'add-another']) ?>
                <?php endif; ?>
                <?= Html::submitButton('<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> ' . ($elementModel->isNewRecord ? 'Add element' : 'Save element'), ['class' => 'btn btn-success btn-sm']) ?>
            </div>
        <?php else: ?>
            <div class="admin-save-bar">
                <?= Html::a('Back to the template', $templateUrl, ['class' => 'btn btn-default btn-sm']) ?>
            </div>
        <?php endif; ?>

        <?php ActiveForm::end(); ?>

    </div>
</div>

<?php
// JavaScript to auto-append 'px' to margin inputs when user enters only numbers
$this->registerJs("
$(document).ready(function() {
    // Handle margin fields on blur (when user leaves the field)
    $('input[id*=\"margin_top\"], input[id*=\"margin_right\"], input[id*=\"margin_bottom\"], input[id*=\"margin_left\"]').on('blur', function() {
        var value = $(this).val().trim();
        // If the value is a number (with or without decimal), append 'px'
        if (value && /^\\d+(\\.\\d+)?$/.test(value)) {
            $(this).val(value + 'px');
        }
    });
});
", View::POS_READY);
?>
