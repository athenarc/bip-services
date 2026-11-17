<?php

/**
 * Element editor: "Indicators" settings (rendered by create-update-element.php,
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
<div id="element-type-Indicators" class="element-type-section">

    <?php
    if (! $elementModel->isNewRecord && isset($existing_indicators[0]['linked_contribution_element_id'])) {
        $elementIndicatorsFormModel->linked_contribution_element_id = $existing_indicators[0]['linked_contribution_element_id'];
    }
    $contributionsLists = \app\models\Elements::find()
        ->where(['template_id' => $template_id, 'type' => 'Contributions List'])
        ->all();

        $dropdownOptions = [];

        foreach ($contributionsLists as $el) {
            $dropdownOptions[$el->id] = $el->name ?: "Unnamed (#{$el->id})";
        }
    ?>

    <?= $form->field($elementIndicatorsFormModel, 'linked_contribution_element_id')->dropDownList(
        $dropdownOptions,
        ['prompt' => 'Select a Contributions List to link']
    )->label('Linked Contribution List') ?>
    
    <div style="margin-top:10px; display: flex; align-items: center; gap: 10px;">
        <button type="button" class="toggle-all-indicators">Collapse All</button>
        <select class="global-status-combobox">
            <option value="" disabled selected>Group Actions</option>
            <option value="Enabled">Enable All Groups</option>
            <option value="Disabled">Disable All Groups</option>
            <option value="Hidden">Hide All Groups</option>
        </select>
    </div>

    <?php
        $groupedIndicators = [];

        foreach ($indicatorList as $indicator):
            if ($indicator->level !== 'Researcher') {
                continue;
            }
            $groupedIndicators[$indicator->semantics][] = ['id' => $indicator->id, 'name' => $indicator->name];
        endforeach;

        // Default semantics order for new records
        $defaultSemanticsOrder = ['Impact', 'Productivity', 'Open Science', 'Career Stage'];

        if (! $elementModel->isNewRecord) {
            if (! empty($existing_indicators)) {
                $semanticsOrderCombined = [];

                foreach ($existing_indicators as $existing_indicator) {
                    $semanticsOrderCombined[] = [
                        'semantics_value' => $existing_indicator['semantics'],
                        'semantics_number' => $existing_indicator['semantics_order']
                    ];
                }

                // print_r($semanticsOrder);

                // Sort the combined array by the 'number' key
                usort($semanticsOrderCombined, function ($a, $b) {
                    return $a['semantics_number'] <=> $b['semantics_number'];
                });

                // Extract the sorted values
                $sortedValues = array_column($semanticsOrderCombined, 'semantics_value');
                $semanticsOrder = array_values(array_unique($sortedValues));
            }

            $indicatorOrderBySemantics = [];

            foreach ($existing_indicators as $existing_indicator) {
                $indicatorOrderBySemantics[$existing_indicator['semantics']][] = [
                    'indicator_id' => $existing_indicator['id'],
                    'indicator_order' => $existing_indicator['indicator_order']
                ];
            }

            foreach ($indicatorOrderBySemantics as $semantics => $indicators) {
                usort($indicators, function ($a, $b) {
                    return $a['indicator_order'] <=> $b['indicator_order'];
                });
                $indicatorOrderBySemantics[$semantics] = $indicators;
            }
        } else {
            $semanticsOrder = $defaultSemanticsOrder;

            $indicatorOrderBySemantics = [];

            foreach ($groupedIndicators as $semantics => $indicators) {
                foreach ($indicators as $key => $indicator) {
                    $indicatorOrderBySemantics[$semantics][] = [
                        'indicator_id' => $indicator['id'],
                        'indicator_order' => $key
                    ];
                }
            }
        }

        // Sort the grouped indicators by the provided order
        $sortedGroupedIndicators = [];

        foreach ($semanticsOrder as $semantics) {
            if (isset($groupedIndicators[$semantics])) {
                $sortedGroupedIndicators[$semantics] = [];

                // Sort indicators by the provided order from DB
                if (isset($indicatorOrderBySemantics[$semantics])) {
                    foreach ($indicatorOrderBySemantics[$semantics] as $orderData) {
                        foreach ($groupedIndicators[$semantics] as $indicator) {
                            if ($indicator['id'] == $orderData['indicator_id']) {
                                $sortedGroupedIndicators[$semantics][] = $indicator;
                            }
                        }
                    }
                }
            }
        }
    ?>

    <div id="semantics-container">
        <?= $form->field($elementIndicatorsFormModel, 'semanticsOrder')->hiddenInput(['id' => 'semantics-order'])->label(false) ?>
        <?= $form->field($elementIndicatorsFormModel, 'indicatorOrder')->hiddenInput(['id' => 'indicator-order'])->label(false) ?>
        <?php foreach ($sortedGroupedIndicators as $semantics => $indicators): ?>
            <div class="semantics-group" id="semantics-<?= strtolower(str_replace(' ', '-', $semantics)) ?>">
                <div class="semantics-heading"  style="display: flex; align-items: center">
                    <span class="admin-drag-handle semantics-drag-handle" title="Drag to reorder this group"><i class="fa fa-bars" aria-hidden="true"></i></span>
                    <h4><strong><?= Html::encode($semantics) ?></strong></h4>
                    <button type="button" class="toggle-indicators">Collapse</button>
                    <select class="group-status-combobox">
                        <option value="" disabled selected>Group Actions</option>
                        <option value="Enabled">Enable All</option>
                        <option value="Disabled">Disable All</option>
                        <option value="Hidden">Hide All</option>
                    </select>
                </div>
                <div class="indicator-container">
                    <?php foreach ($indicators as $indicator): ?>
                    <?php
                        $currentStatus = 'Enabled';

                        if (! empty($existing_indicators)) {
                            foreach ($existing_indicators as $existing_indicator) {
                                if ($existing_indicator['id'] == $indicator['id']) {
                                    $currentStatus = $existing_indicator['status'];
                                    break;
                                }
                            }
                        }

                        $dropdown = $form->field($elementIndicatorsFormModel, "selectedIndicators[{$indicator['id']}]", ['options' => ['class' => 'form-group-inline'], 'template' => "{label}\n{input}\n{error}", 'errorOptions' => ['tag' => null]])
                            ->dropDownList(
                                ['Enabled' => 'Enabled', 'Disabled' => 'Disabled', 'Hidden' => 'Hidden'],
                                [
                                    'options' => [$currentStatus => ['Selected' => true]],
                                    'class' => 'form-control form-control-indicator-selection',
                                ]
                            )->label($indicator['name'], ['class' => 'control-label-inline indicator-heading']);

                        ?>
                        <div class="indicator-item" id="indicator-<?= $indicator['id'] ?>">
                            <span class="admin-drag-handle indicator-drag-handle" title="Drag to reorder"><i class="fa fa-bars" aria-hidden="true"></i></span>
                            <?= $dropdown ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <hr>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Margin settings -->
    <div class="panel panel-default" style="margin-top: 20px;">
        <div class="panel-heading">
            <strong>Margins</strong>
        </div>
        <div class="panel-body">
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementIndicatorsForMargins, 'margin_top')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementIndicatorsForMargins, 'margin_right')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
            <div class="row">
            <div class="col-sm-6">
                <?= $form->field($elementIndicatorsForMargins, 'margin_bottom')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            <div class="col-sm-6">
                <?= $form->field($elementIndicatorsForMargins, 'margin_left')->textInput(['maxlength' => true, 'placeholder' => 'e.g., 20px']) ?>
            </div>
            </div>
        </div>
    </div>

</div>
