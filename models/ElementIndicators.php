<?php

namespace app\models;

/**
 * This is the model class for table "element_indicators".
 *
 * @property int $indicator_id
 * @property int $element_id
 * @property string $heading_type
 * @property string|null $status
 * @property int|null $semantics_order
 * @property int|null $indicator_order
 * @property string|null $margin_top
 * @property string|null $margin_right
 * @property string|null $margin_bottom
 * @property string|null $margin_left
 * @property string $display_mode 'verbose' or 'compact' (see DISPLAY_MODES)
 * @property string $background 'none' or a pastel colour (see BACKGROUNDS)
 *
 * @property Elements $element
 * @property Indicators $indicator
 */
class ElementIndicators extends \yii\db\ActiveRecord {
    public const DISPLAY_VERBOSE = 'verbose';

    public const DISPLAY_COMPACT = 'compact';

    public const DISPLAY_MODES = [self::DISPLAY_VERBOSE, self::DISPLAY_COMPACT];

    public const BACKGROUND_NONE = Elements::BACKGROUND_NONE;

    public const BACKGROUNDS = Elements::BACKGROUNDS;

    public static function tableName() {
        return 'element_indicators';
    }

    public function rules() {
        $rules = [
            [['indicator_id', 'element_id'], 'required'],
            [['indicator_id', 'element_id', 'semantics_order', 'indicator_order'], 'integer'],
            [['status'], 'string'],
            [['margin_top', 'margin_right', 'margin_bottom', 'margin_left'], 'string', 'max' => 50],
            [['indicator_id', 'element_id'], 'unique', 'targetAttribute' => ['indicator_id', 'element_id']],
            [['element_id'], 'exist', 'skipOnError' => true, 'targetClass' => Elements::class, 'targetAttribute' => ['element_id' => 'id']],
            [['indicator_id'], 'exist', 'skipOnError' => true, 'targetClass' => Indicators::class, 'targetAttribute' => ['indicator_id' => 'id']],
        ];

        // Only once the display_mode migration has run.
        if (static::getTableSchema()->getColumn('display_mode') !== null) {
            $rules[] = ['display_mode', 'default', 'value' => self::DISPLAY_VERBOSE];
            $rules[] = ['display_mode', 'in', 'range' => self::DISPLAY_MODES];
        }

        if (static::getTableSchema()->getColumn('background') !== null) {
            $rules[] = ['background', 'default', 'value' => self::BACKGROUND_NONE];
            $rules[] = ['background', 'in', 'range' => array_keys(self::BACKGROUNDS)];
        }

        return $rules;
    }

    public function attributeLabels() {
        return [
            'indicator_id' => 'Indicator ID',
            'element_id' => 'Element ID',
            'status' => 'Status',
            'semantics_order' => 'Semantics Order',
            'indicator_order' => 'Indicator Order',
        ];
    }

    /**
     * Gets query for [[Element]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElement() {
        return $this->hasOne(Elements::class, ['id' => 'element_id']);
    }

    /**
     * Gets query for [[Indicator]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIndicator() {
        return $this->hasOne(Indicators::class, ['id' => 'indicator_id']);
    }

    public function beforeSave($insert) {
        // Add 'px' unit to margin values if they're just numbers
        foreach (['margin_top', 'margin_right', 'margin_bottom', 'margin_left'] as $marginAttr) {
            if (! empty($this->$marginAttr) && is_numeric($this->$marginAttr)) {
                $this->$marginAttr = $this->$marginAttr . 'px';
            }
        }

        return parent::beforeSave($insert);
    }

    public static function getConfigIndicator($element_id) {
        $config = [];

        $indicators_config = self::find()
            ->where(['element_id' => $element_id])
            ->with('indicator')
            ->all();

        $margins = null;
        $displayMode = self::DISPLAY_VERBOSE;
        $background = self::BACKGROUND_NONE;

        foreach ($indicators_config as $i_config) {
            // hasAttribute(): tolerate a database where the display_mode migration has not run yet.
            if ($i_config->hasAttribute('display_mode') && in_array($i_config->display_mode, self::DISPLAY_MODES, true)) {
                $displayMode = $i_config->display_mode;
            }

            if ($i_config->hasAttribute('background') && isset(self::BACKGROUNDS[$i_config->background])) {
                $background = $i_config->background;
            }

            $config[] = [
                'indicator' => [
                    'name' => $i_config->indicator->name,
                    'semantics' => $i_config->indicator->semantics,
                ],
                'status' => $i_config->status,
                'semantics_order' => $i_config->semantics_order,
                'indicator_order' => $i_config->indicator_order,
                'linked_contribution_element_id' => $i_config->linked_contribution_element_id,
            ];

            // Store margin data from the first indicator entry that has margins
            if ($margins === null && (
                ! empty($i_config->margin_top) ||
                ! empty($i_config->margin_right) ||
                ! empty($i_config->margin_bottom) ||
                ! empty($i_config->margin_left)
            )) {
                $margins = [
                    'margin_top' => $i_config->margin_top,
                    'margin_right' => $i_config->margin_right,
                    'margin_bottom' => $i_config->margin_bottom,
                    'margin_left' => $i_config->margin_left,
                ];
            }
        }

        // Add margins to the array if they exist
        if ($margins !== null) {
            $config['_margins'] = $margins;
        }

        // Meta entries start with '_' and have no 'indicator' key; consumers skip them.
        $config['_display_mode'] = $displayMode;
        $config['_background'] = $background;

        return $config;
    }

    /**
     * Whether this Indicators element config includes a non-disabled APICURON indicator.
     */
    public static function configIncludesApicuron(array $config): bool
    {
        foreach ($config as $entry) {
            if (! is_array($entry) || ! isset($entry['indicator']['name'])) {
                continue;
            }

            if (($entry['indicator']['name'] ?? '') !== 'Software Pull Requests') {
                continue;
            }

            if (($entry['status'] ?? 'Disabled') !== 'Disabled') {
                return true;
            }
        }

        return false;
    }

    public static function getLinkedContributionElementId($element_id) {
        return self::find()
            ->select('linked_contribution_element_id')
            ->where(['element_id' => $element_id])
            ->scalar();
    }
}
