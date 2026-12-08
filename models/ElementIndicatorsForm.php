<?php

namespace app\models;

use yii\base\Model;

class ElementIndicatorsForm extends Model {
    public $selectedIndicators = [];

    public $semanticsOrder = '';

    public $indicatorOrder = '';

    public $linked_contribution_element_id;

    public $display_mode = ElementIndicators::DISPLAY_VERBOSE;

    public $background = ElementIndicators::BACKGROUND_NONE;

    public function rules() {
        return [
            ['selectedIndicators', 'safe'],
            ['semanticsOrder', 'string'],
            ['indicatorOrder', 'string'],
            ['linked_contribution_element_id', 'required', 
                'message' => 'Please select a Contributions List to link.',
                'whenClient' => "function (attribute, value) {
                    return $('#elements-type').val() === 'Indicators';
                }"
            ],
            ['linked_contribution_element_id', 'integer'],
            ['display_mode', 'default', 'value' => ElementIndicators::DISPLAY_VERBOSE],
            ['display_mode', 'in', 'range' => ElementIndicators::DISPLAY_MODES],
            ['background', 'default', 'value' => ElementIndicators::BACKGROUND_NONE],
            ['background', 'in', 'range' => array_keys(ElementIndicators::BACKGROUNDS)],
        ];
    }

    public function attributeLabels() {
        return [
            'display_mode' => 'Display style',
            'background' => 'Background colour',
        ];
    }
}
