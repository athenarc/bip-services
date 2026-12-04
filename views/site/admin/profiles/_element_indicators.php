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

    <?php
        $displayChoices = [
            'verbose' => [
                'title' => 'Verbose',
                'text' => 'One coloured box per category, with large numbers.',
                'sketch' => '<span class="admin-display-sketch-boxes"><span></span><span></span><span></span><span></span></span>',
            ],
            'compact' => [
                'title' => 'Compact',
                'text' => 'Icon + number per indicator; name on hover, details on click.',
                'sketch' => '<span class="admin-display-sketch-chips"><span><i class="fa-solid fa-fire"></i> 12</span><span><i class="fa-solid fa-quote-left"></i> 1,234</span><span><i class="fa-solid fa-ellipsis"></i></span></span>',
            ],
        ];
    ?>
    <?= $form->field($elementIndicatorsFormModel, 'display_mode')->radioList(
        array_combine(array_keys($displayChoices), array_column($displayChoices, 'title')),
        [
            'class' => 'admin-display-choices',
            'item' => function ($index, $label, $name, $checked, $value) use ($displayChoices) {
                $choice = $displayChoices[$value];

                return '<label class="admin-display-choice">'
                    . Html::radio($name, $checked, ['value' => $value, 'class' => 'admin-display-radio'])
                    . '<span class="admin-display-body">'
                    . '<strong>' . Html::encode($choice['title']) . '</strong>'
                    . '<span class="admin-display-sketch" aria-hidden="true">' . $choice['sketch'] . '</span>'
                    . '<span class="admin-display-text">' . Html::encode($choice['text']) . '</span>'
                    . '</span></label>';
            },
        ]
    ) ?>

    <?= $this->render('_element_background_field', [
        'form' => $form,
        'model' => $elementIndicatorsFormModel,
        'hint' => 'A light background for the whole element, in either display style.',
    ]) ?>

    <p class="help-block admin-hidden-status-help">
        <strong>Enabled</strong> indicators are always shown, <strong>Disabled</strong> ones never.
        <strong>Hidden</strong> ones are
        <span data-display-mode="verbose">shown under <em>Show more</em> in their category.</span>
        <span data-display-mode="compact">grouped under a <i class="fa-solid fa-ellipsis" aria-hidden="true"></i> button at the end of their category.</span>
    </p>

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

        // Sort the grouped indicators by the provided order, then append any
        // catalog indicators that are new since this element was last saved
        // (e.g. Software Pull Requests added by migration).
        $sortedGroupedIndicators = [];

        foreach ($semanticsOrder as $semantics) {
            if (isset($groupedIndicators[$semantics])) {
                $sortedGroupedIndicators[$semantics] = [];
                $includedIds = [];

                // Sort indicators by the provided order from DB
                if (isset($indicatorOrderBySemantics[$semantics])) {
                    foreach ($indicatorOrderBySemantics[$semantics] as $orderData) {
                        foreach ($groupedIndicators[$semantics] as $indicator) {
                            if ($indicator['id'] == $orderData['indicator_id']) {
                                $sortedGroupedIndicators[$semantics][] = $indicator;
                                $includedIds[$indicator['id']] = true;
                            }
                        }
                    }
                }

                foreach ($groupedIndicators[$semantics] as $indicator) {
                    if (! isset($includedIds[$indicator['id']])) {
                        $sortedGroupedIndicators[$semantics][] = $indicator;
                    }
                }
            }
        }

        // Also show semantics groups that exist in the catalog but were not
        // part of this element's saved order (unlikely for the defaults).
        foreach ($groupedIndicators as $semantics => $indicators) {
            if (! isset($sortedGroupedIndicators[$semantics])) {
                $sortedGroupedIndicators[$semantics] = $indicators;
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
                        // New catalog indicators (not yet on this element) default to Disabled
                        // so existing templates are unchanged until an admin opts in.
                        $currentStatus = 'Disabled';

                        if (! empty($existing_indicators)) {
                            foreach ($existing_indicators as $existing_indicator) {
                                if ($existing_indicator['id'] == $indicator['id']) {
                                    $currentStatus = $existing_indicator['status'];
                                    break;
                                }
                            }
                        } elseif ($elementModel->isNewRecord) {
                            $currentStatus = 'Enabled';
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
