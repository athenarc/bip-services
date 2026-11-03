<?php

namespace app\models;

use yii\helpers\Inflector;

class ReadingList extends \yii\db\ActiveRecord {
    public const DEFAULT_COVER = 'bip-cover-contours.svg';
    public const DEFAULT_PAGE_SIZE = 20;
    public const ALLOWED_PAGE_SIZES = [20, 50, 100, 200];

    public static function tableName() {
        return 'reading_lists';
    }

    public function rules() {
        return [
            [['title', 'user_id', 'is_public'], 'required'],
            [['user_id', 'is_public', 'nav_order', 'page_size'], 'integer'],
            [['page_size'], 'in', 'range' => self::ALLOWED_PAGE_SIZES],
            [['page_size'], 'default', 'value' => self::DEFAULT_PAGE_SIZE],
            [['description', 'search_strategy'], 'string'],
            [['title'], 'string', 'max' => 100],
            [['slug'], 'string', 'max' => 100],
            [['cover_image'], 'string', 'max' => 100],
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
            'cover_image' => 'Cover Image',
            'page_size' => 'Page Size',
            'search_strategy' => 'Search Strategy',
        ];
    }

    public function getSearchStrategyData() {
        if (empty($this->search_strategy)) {
            return null;
        }
        $data = json_decode($this->search_strategy, true);
        return is_array($data) ? $data : null;
    }

    public function getEffectivePageSize(): int {
        return in_array((int) $this->page_size, self::ALLOWED_PAGE_SIZES, true)
            ? (int) $this->page_size
            : self::DEFAULT_PAGE_SIZE;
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

        if (! self::isAllowedCover($this->cover_image)) {
            $this->cover_image = self::getDefaultCover();
        }

        return parent::beforeSave($insert);
    }

    public static function getAvailableCovers() {
        $coverDir = \Yii::getAlias('@app/web/img/covers');
        $covers = [];

        if (is_dir($coverDir)) {
            $files = glob($coverDir . '/*.svg');

            if ($files) {
                foreach ($files as $file) {
                    $covers[] = basename($file);
                }
                sort($covers);
            }
        }

        if (empty($covers)) {
            $covers = [
                'bip-cover-contours.svg',
                'bip-cover-dot-grid.svg',
                'bip-cover-growth-bars.svg',
                'bip-cover-layers.svg',
                'bip-cover-minimal.svg',
                'bip-cover-network.svg',
            ];
        }

        return $covers;
    }

    /**
     * Whether a cover filename is one of the allowed presets (basename only).
     *
     * @param mixed $cover
     * @return bool
     */
    public static function isAllowedCover($cover) {
        return is_string($cover) && $cover !== '' && in_array($cover, self::getAvailableCovers(), true);
    }

    public static function getDefaultCover() {
        $covers = self::getAvailableCovers();

        foreach ($covers as $cover) {
            if (strpos($cover, '-contours.svg') !== false || $cover === self::DEFAULT_COVER) {
                return $cover;
            }
        }

        return ! empty($covers) ? $covers[0] : self::DEFAULT_COVER;
    }

    public function getCoverImage() {
        return self::isAllowedCover($this->cover_image) ? $this->cover_image : self::getDefaultCover();
    }

    public static function getReadingListUrl($id, $slug = null) {
        return 'library/list/' . $id . (! empty($slug) ? '-' . $slug : '');
    }
}
