<?php

namespace app\models;

/**
 * This is the model class for table "profile_template_categories".
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $visible
 * @property int $order Manual sort order (lower first)
 */
class ProfileTemplateCategories extends \yii\db\ActiveRecord {
    public static function tableName() {
        return 'profile_template_categories';
    }

    public function rules() {
        return [
            [['name'], 'required'],
            [['description'], 'string'],
            [['name'], 'string', 'max' => 255],
            [['visible'], 'boolean'],
            [['order'], 'integer'],
        ];
    }

    public function attributeLabels() {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'description' => 'Description',
            'visible' => 'Visible',
            'order' => 'Order',
        ];
    }

    public function beforeSave($insert) {
        if (! parent::beforeSave($insert)) {
            return false;
        }

        // New categories go to the end of the list.
        if ($insert && empty($this->order)) {
            $this->order = (int) static::find()->max('`order`') + 1;
        }

        return true;
    }

    public function getTemplates() {
        return $this->hasMany(Templates::class, ['profile_template_category_id' => 'id']);
    }

    /**
     * Sort order shared by categories and templates: manual order, then creation order.
     * Pass the table name/alias when the query joins other tables (avoids ambiguous columns).
     *
     * @return array<string, int>
     */
    public static function adminListOrder(?string $table = null): array {
        $prefix = $table !== null ? $table . '.' : '';

        return [$prefix . 'order' => SORT_ASC, $prefix . 'id' => SORT_ASC];
    }

    public static function getTemplateDropdownData(): array {
        return self::find(['id', 'name', 'visible'])
            ->where(['visible' => true])
            ->orderBy(self::adminListOrder())
            ->with(['templates' => function ($query) {
                $query->andWhere(['not', ['approved_at' => null]])
                    ->orderBy(self::adminListOrder());
            }])
            ->all();
    }
}
