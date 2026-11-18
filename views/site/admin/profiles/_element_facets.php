<?php

/**
 * Element editor: "Facets" settings (rendered by create-update-element.php,
 * which passes all of its variables, including $form).
 *
 * @var yii\web\View $this
 * @var yii\widgets\ActiveForm $form
 * @var app\models\Elements $elementModel
 * @var int $template_id
 */

use app\models\Elements;
use yii\helpers\Html;

?>
<div id="element-type-Facets" class="element-type-section">

        <?php
        if (! $elementModel->isNewRecord && isset($existing_facets[0]['linked_contribution_element_id'])) {
            $elementFacetsFormModel->linked_contribution_element_id = $existing_facets[0]['linked_contribution_element_id'];
        }
        $contributionsLists = Elements::find()
            ->where(['type' => 'Contributions List', 'template_id' => $template_id])
            ->all();

        $dropdownOptions = [];

        foreach ($contributionsLists as $el) {
            $dropdownOptions[$el->id] = $el->name ?: "Unnamed (#{$el->id})";
        }
        ?>

        <?= $form->field($elementFacetsFormModel, 'linked_contribution_element_id')->dropDownList(
            $dropdownOptions,
            ['prompt' => 'Select a Contributions List to link']
        )->label('Linked Contribution List') ?>

        <?php
            $placementChoices = [
                'main' => [
                    'title' => 'Profile body',
                    'text' => 'A box in the profile, at this element\'s position.',
                    'sketch' => '<span class="admin-placement-sketch"><span class="is-side"></span><span class="is-body is-active"></span></span>',
                ],
                'sidebar' => [
                    'title' => 'Sidebar',
                    'text' => 'A filters panel in the sidebar, below Sections.',
                    'sketch' => '<span class="admin-placement-sketch"><span class="is-side is-active"></span><span class="is-body"></span></span>',
                ],
            ];
        ?>
        <?= $form->field($elementFacetsFormModel, 'placement')->radioList(
            array_combine(array_keys($placementChoices), array_column($placementChoices, 'title')),
            [
                'class' => 'admin-display-choices',
                'item' => function ($index, $label, $name, $checked, $value) use ($placementChoices) {
                    $choice = $placementChoices[$value];

                    return '<label class="admin-display-choice">'
                        . Html::radio($name, $checked, ['value' => $value, 'class' => 'admin-display-radio admin-placement-radio'])
                        . '<span class="admin-display-body">'
                        . '<strong>' . Html::encode($choice['title']) . '</strong>'
                        . '<span class="admin-display-sketch" aria-hidden="true">' . $choice['sketch'] . '</span>'
                        . '<span class="admin-display-text">' . Html::encode($choice['text']) . '</span>'
                        . '</span></label>';
                },
            ]
        ) ?>

        <p class="help-block admin-facets-sidebar-only">
            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            In the sidebar, the panel is titled with this element's <strong>Name</strong> and looks like the
            Library filters, so the styling options (numbers, background, margins) do not apply.
            They are kept, and come back if you switch to <em>Profile body</em>.
        </p>

        <?php // Styling options of the body placement: hidden (but still saved) in the sidebar placement. ?>
        <div class="admin-facets-body-only">
            <?= $this->render('_element_background_field', [
                'form' => $form,
                'model' => $elementFacetsFormModel,
                'hint' => 'A light background for the whole facets box.',
            ]) ?>
        </div>
    

    <?php $facetTypes = ['Topics', 'Roles', 'Availability', 'Work type']; ?>

    <div class="flex-wrap" style="gap: 20px;">
        <?php foreach ($facetTypes as $fType): ?>
            <?php

                $isCheckedFacet = false;

                if ($fType != 'Availability' && $fType != 'Work type') {
                    $optionValues = ['visualize_opt', 'numbers_opt'];
                    $optionLabels = ['Visualization Button', 'Numbers'];
                } else {
                    $optionValues = ['numbers_opt'];
                    $optionLabels = ['Numbers'];
                }

                if (! empty($existing_facets)) {
                    foreach ($existing_facets as $ex_facet) {
                        if ($ex_facet['type'] == $fType) {
                            $isCheckedFacet = true;
                        }
                    }
                }
            ?>

            <div style="flex: 1;">
                <label for="selectedFacets[]" style="margin: 0; padding: 0; font-weight: normal;">
                    <?= $form->field($elementFacetsFormModel, 'selectedFacets[]', ['errorOptions' => ['tag' => null]])->checkbox([
                        'label' => $fType,
                        'labelOptions' => ['style' => 'display: block; font-size: 24px; font-weight: bold;'],
                        'value' => $fType,
                        'uncheck' => null,
                        'template' => '{label}{input}',
                        'checked' => $isCheckedFacet,
                        'class' => ['green-checkbox', str_replace(' ', '-', strtolower($fType)) . '-checkbox'],
                    ])->label(false); ?>
                </label>

                <?php $isCheckedOpts = false; ?>
                <?php $i = 0; ?>
                <?php foreach ($optionValues as $opt): ?>

                <ul style="list-style-type: none; padding: 0; margin-bottom: -15px;" id="facetOptionsGroup">
                    <?php $isCheckedOpts = false; ?>

                    <?php
                        if (! empty($existing_facets)) {
                            foreach ($existing_facets as $ex_facet) {
                                if ($ex_facet['type'] == $fType && $ex_facet[$opt] == true) {
                                    $isCheckedOpts = true;
                                }
                            }
                        }
                    ?>

                    <li class="<?= $opt === 'numbers_opt' ? 'admin-facets-body-only' : '' ?>" style="list-style-type: none; padding: 0; margin: 0;">
                        <?= $form->field($elementFacetsFormModel, 'selectedFacets[]', ['errorOptions' => ['tag' => null]])->checkbox([
                            'label' => 'Show ' . $optionLabels[$i],
                            'labelOptions' => ['style' => 'margin: 0px; font-weight: normal; font-size: 14px;'],
                            'value' => $fType . '-' . $opt,
                            'uncheck' => null,
                            'template' => '{label}{input}',
                            'checked' => $isCheckedOpts,
                            // 'disabled' => true,
                            'class' => ['green-checkbox', str_replace(' ', '-', strtolower($fType)) . '-opt-checkbox', 'opt-checkbox'],
                        ])->label(false); ?>
                    </li>
                </ul>
                <?php $i++; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Margin settings (body placement only) -->
    <div class="panel panel-default admin-facets-body-only" style="margin-top: 20px;">
        <div class="panel-heading">
            <strong>Margins</strong>
        </div>
        <div class="panel-body">
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementFacetsForMargins, 'margin_top')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementFacetsForMargins, 'margin_right')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementFacetsForMargins, 'margin_bottom')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementFacetsForMargins, 'margin_left')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
        </div>
    </div>
</div>
