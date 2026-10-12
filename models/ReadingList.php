<?php

namespace app\models;
use yii\helpers\Inflector;

class ReadingList extends \yii\db\ActiveRecord {
    public static function tableName() {
        return 'reading_lists';
    }

    public function rules() {
        return [
            [['title', 'user_id', 'is_public'], 'required'],
            [['user_id', 'is_public', 'nav_order'], 'integer'],
            [['description'], 'string'],
            [['title'], 'string', 'max' => 100],
            [['slug'], 'string', 'max' => 100],
            [['default_sort'], 'string', 'max' => 32],
        ];
    }

    public function attributeLabels() {
        return [
            'id' => 'Reading List ID',
            'title' => 'Title',
            'description' => 'Description',
            'user_id' => 'Owner',
            'is_public' => 'Public',
            'nav_order' => 'Nav Order',
            'default_sort' => 'Default Sort',
        ];
    }

    public function getUser() {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getPapers() {
        return $this->hasMany(ReadingListPaper::class, ['reading_list_id' => 'id'])
            ->orderBy(['position' => SORT_ASC]);
    }

    public function beforeSave($insert) {
        if (! empty($this->slug)) {
            // Make the slug immutable
            $this->slug = Inflector::slug($this->slug);
        } else {
            $this->slug = null;
        }

        if (! $insert) {
            $oldModel = self::findOne($this->id);

            if (
                $oldModel &&
                ! empty($oldModel->slug)
            ) {
                // Once a slug exists, it can never change
                $this->slug = $oldModel->slug;
            }
        }

        return parent::beforeSave($insert);
    }

    public static function getReadingListUrl($id, $slug = null) {
        return 'library/list/' . $id . (! empty($slug) ? '-' . $slug : '');
    }
}
