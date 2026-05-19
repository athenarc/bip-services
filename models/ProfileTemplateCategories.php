<?php

namespace app\models;

/**
 * This is the model class for table "profile_template_categories".
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property bool $hide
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
            [['visible'], 'boolean']
        ];
    }

    public function attributeLabels() {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'description' => 'Description',
            'visible' => 'Visible'
        ];
    }

    public function getTemplates() {
        return $this->hasMany(Templates::class, ['profile_template_category_id' => 'id']);
    }

    /** @return array<string, int> */
    public static function adminCategoryOrder(): array {
        return ['id' => SORT_ASC];
    }

    /** @return array<string, int> */
    public static function adminTemplateOrder(): array {
        return ['id' => SORT_ASC];
    }

    public static function getTemplateDropdownData(): array {
        return self::find(['id', 'name', 'visible'])
            ->where(['visible' => true])
            ->orderBy(self::adminCategoryOrder())
            ->with(['templates' => function ($query) {
                $query->andWhere(['not', ['approved_at' => null]])
                    ->orderBy(self::adminTemplateOrder());
            }])
            ->all();
    }
}
