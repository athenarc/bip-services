<?php

namespace app\models;

use yii\base\Model;

class ElementFacetsForm extends Model {
    // public $type;
    // public $selected;
    // public $visualize_opt;
    // public $numbers_opt;
    // public $border_opt;
    public $selectedFacets = [];

    public $linked_contribution_element_id;

    public $background = Elements::BACKGROUND_NONE;

    /** 'main' (profile body) or 'sidebar'. */
    public $placement = ElementFacets::PLACEMENT_MAIN;

    public function rules() {
        return [
            ['selectedFacets', 'safe'],
            ['linked_contribution_element_id', 'required', 
                'message' => 'Please select a Contributions List to link.',
                'whenClient' => "function (attribute, value) {
                    return $('#elements-type').val() === 'Facets';
                }"
            ],
            ['linked_contribution_element_id', 'integer'],
            ['background', 'default', 'value' => Elements::BACKGROUND_NONE],
            ['background', 'in', 'range' => array_keys(Elements::BACKGROUNDS)],
            ['placement', 'default', 'value' => ElementFacets::PLACEMENT_MAIN],
            ['placement', 'in', 'range' => ElementFacets::PLACEMENTS],
            // [['type'], 'string'],
            // [['selected', 'visualize_opt, numbers_opt, border_opt'], 'boolean'],
            // [['selected', 'visualize_opt, numbers_opt, border_opt'], 'default', 'value'=> false],
        ];
    }

    public function attributeLabels() {
        return ['background' => 'Background colour', 'placement' => 'Placement'];
    }
}
