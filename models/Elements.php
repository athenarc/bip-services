<?php

namespace app\models;

/**
 * This is the model class for table "elements".
 *
 * @property int $id
 * @property int $template_id
 * @property string $name
 * @property string|null $type
 * @property int|null $order
 *
 * @property Templates $template
 * @property Indicators[] $indicators
 */
class Elements extends \yii\db\ActiveRecord {
    public static function tableName() {
        return 'elements';
    }

    public function rules() {
        return [
            [['template_id', 'name', 'type'], 'required'],
            [['template_id', 'order'], 'integer'],
            [['type'], 'string'],
            [['name'], 'string', 'max' => 255],
            [['template_id'], 'exist', 'skipOnError' => true, 'targetClass' => Templates::class, 'targetAttribute' => ['template_id' => 'id']],
        ];
    }

    public function attributeLabels() {
        return [
            'id' => 'ID',
            'template_id' => 'Template ID',
            'name' => 'Name',
            'type' => 'Type',
            'order' => 'Order',
        ];
    }

    /**
     * Element types with their label, icon and a one-line description (admin type picker & lists).
     *
     * @return array<string, array{label: string, icon: string, description: string}>
     */
    public static function typeLabels(): array {
        return [
            'Section Divider' => ['label' => 'Section divider', 'icon' => 'fa-heading', 'description' => 'A heading that starts a new section of the profile.'],
            'Contributions List' => ['label' => 'Contributions list', 'icon' => 'fa-list-ol', 'description' => "The researcher's works, with sorting, filters and paging."],
            'Facets' => ['label' => 'Facets', 'icon' => 'fa-filter', 'description' => 'Topic, role, availability and type filters for a contributions list.'],
            'Indicators' => ['label' => 'Indicators', 'icon' => 'fa-chart-simple', 'description' => 'Impact, productivity, open science and career stage indicators.'],
            'Narrative' => ['label' => 'Narrative', 'icon' => 'fa-align-left', 'description' => 'A free-text section the researcher writes.'],
            'Bulleted List' => ['label' => 'Bulleted list', 'icon' => 'fa-list-ul', 'description' => 'A list of short items the researcher fills in.'],
            'Dropdown' => ['label' => 'Dropdown', 'icon' => 'fa-square-caret-down', 'description' => 'A single choice from options you define.'],
            'Table' => ['label' => 'Table', 'icon' => 'fa-table', 'description' => 'Rows the researcher fills in, under headers you define.'],
        ];
    }

    /**
     * Gets query for [[Template]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTemplate() {
        return $this->hasOne(Templates::class, ['id' => 'template_id']);
    }

    /**
     * Gets query for [[Facets]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFacets() {
        return $this->hasMany(Facets::class, ['id' => 'facet_id'])->viaTable('element_facets', ['element_id' => 'id']);
    }

    /**
     * Gets query for [[ElementFacets]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElementFacets() {
        return $this->hasMany(ElementFacets::class, ['element_id' => 'id']);
    }

    /**
     * Gets query for [[Indicators]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getIndicators() {
        return $this->hasMany(Indicators::class, ['id' => 'indicator_id'])->viaTable('element_indicators', ['element_id' => 'id']);
    }

    /**
     * Gets query for [[ElementIndicators]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElementIndicators() {
        return $this->hasMany(ElementIndicators::class, ['element_id' => 'id']);
    }

    /**
     * Gets query for [[ElementNarrative]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElementNarratives() {
        return $this->hasOne(ElementNarratives::class, ['element_id' => 'id']);
    }

    /**
     * Gets query for [[ElementDividers]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElementDividers() {
        return $this->hasOne(ElementDividers::class, ['element_id' => 'id']);
    }

    /**
     * Gets query for [[ElementContributions]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElementContributions() {
        return $this->hasOne(ElementContributions::class, ['element_id' => 'id']);
    }

    /**
     * Gets query for [[ElementDropdown]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElementDropdown() {
        return $this->hasOne(ElementDropdown::class, ['element_id' => 'id']);
    }

    /**
     * Gets query for [[ElementDividers]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElementBulletedList() {
        return $this->hasOne(ElementBulletedList::class, ['element_id' => 'id']);
    }

    /**
     * Gets query for [[ElementTable]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElementTable() {
        return $this->hasOne(ElementTable::class, ['element_id' => 'id']);
    }

    public function getLinkedContributionElement() {
        if ($this->type === 'Facets') {
            $relation = $this->elementFacets[0] ?? null;
        } elseif ($this->type === 'Indicators') {
            $relation = $this->elementIndicators[0] ?? null;
        } else {
            return null;
        }

        if ($relation && $relation->linked_contribution_element_id) {
            return self::findOne($relation->linked_contribution_element_id);
        }

        return null;
    }
}
