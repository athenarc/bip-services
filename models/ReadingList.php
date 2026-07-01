<?php

namespace app\models;
use yii\helpers\Inflector;

class ReadingList extends \yii\db\ActiveRecord {
    public static function tableName() {
        return 'reading_lists';
    }

    public function rules() {
        return [
            [['title', 'user_id', 'facets', 'is_public'], 'required'],
            [['user_id', 'is_public', 'sort_order'], 'integer'],
            [['title', 'description', 'facets', 'slug'], 'string'],
        ];
    }

    public function attributeLabels() {
        return [
            'id' => 'Reading List ID',
            'title' => 'Title',
            'description' => 'Description',
            'user_id' => 'Owner',
            'facets' => 'Facets',
            'is_public' => 'Public',
            'sort_order' => 'Sort Order'
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function beforeSave($insert)
    {
        if (!empty($this->slug)) {
            // Make the slug immutable
            $this->slug = Inflector::slug($this->slug);
        } else {
            $this->slug = null;
        }

        if (!$insert) {

            $oldModel = self::findOne($this->id);

            if (
                $oldModel &&
                !empty($oldModel->slug)
            ) {
                // Once a slug exists, it can never change
                $this->slug = $oldModel->slug;
            }
        }

        return parent::beforeSave($insert);
    }

    public static function getReadingListUrl($id, $slug = null)
    {
        return 'readings/list/' . $id . (!empty($slug) ? '-' . $slug : '');
    }
}
