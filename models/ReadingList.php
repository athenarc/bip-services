<?php

namespace app\models;

use yii\helpers\Inflector;

class ReadingList extends \yii\db\ActiveRecord {
    public const DEFAULT_COVER = 'bip-cover-contours.svg';
    public const DEFAULT_PAGE_SIZE = 20;
    public const ALLOWED_PAGE_SIZES = [20, 50, 100, 200];

    public const PERM_VIEW = 'view';
    public const PERM_EDIT = 'edit';
    public const PERM_MANAGE_SHARING = 'manage_sharing';
    public const PERM_DELETE = 'delete';
    public const PERM_DUPLICATE = 'duplicate';
    public const PERM_VIEW_LIST_NOTES = 'view_list_notes';
    public const PERM_EDIT_LIST_NOTES = 'edit_list_notes';

    /** Roles (besides public visibility) granted each permission. */
    private const PERMISSION_ROLES = [
        self::PERM_VIEW => ['owner', 'admin', 'curator', 'viewer'],
        self::PERM_EDIT => ['owner', 'admin'],
        self::PERM_MANAGE_SHARING => ['owner', 'admin'],
        self::PERM_DELETE => ['owner'],
        self::PERM_DUPLICATE => ['owner'],
        self::PERM_VIEW_LIST_NOTES => ['owner', 'admin', 'curator', 'viewer'],
        self::PERM_EDIT_LIST_NOTES => ['owner', 'admin', 'curator'],
    ];

    /** @var array<int, string|null> per-request cache of user_id => role */
    private $roleCache = [];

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

    public function getShares() {
        return $this->hasMany(ReadingListShare::class, ['reading_list_id' => 'id']);
    }

    /**
     * Role of a user on this list: 'owner', 'admin', 'curator', 'viewer' or null.
     * Only accepted shares grant a role.
     */
    public function getRoleFor($userId): ?string {
        if ($userId === null || (int) $userId <= 0) {
            return null;
        }
        $userId = (int) $userId;

        if ((int) $this->user_id === $userId) {
            return ReadingListShare::ROLE_OWNER;
        }

        if (! array_key_exists($userId, $this->roleCache)) {
            $share = ReadingListShare::findActive((int) $this->id, $userId);
            $this->roleCache[$userId] = $share ? $share->role : null;
        }

        return $this->roleCache[$userId];
    }

    /**
     * Whether a user (null for guests) has a permission (one of the PERM_* constants) on this list.
     */
    public function can($userId, string $permission): bool {
        if ($permission === self::PERM_VIEW && (int) $this->is_public === 1) {
            return true;
        }

        $role = $this->getRoleFor($userId);

        return $role !== null && in_array($role, self::PERMISSION_ROLES[$permission] ?? [], true);
    }

    /**
     * Lists a user can edit (own lists + lists shared with them as admin).
     *
     * @return self[]
     */
    public static function findEditableBy(int $userId): array {
        $own = self::find()
            ->where(['user_id' => $userId])
            ->orderBy(['nav_order' => SORT_ASC, 'id' => SORT_DESC])
            ->all();

        $adminListIds = ReadingListShare::find()
            ->select('reading_list_id')
            ->where([
                'user_id' => $userId,
                'role' => ReadingListShare::ROLE_ADMIN,
                'status' => ReadingListShare::STATUS_ACCEPTED,
            ])
            ->column();

        if (empty($adminListIds)) {
            return $own;
        }

        $shared = self::find()
            ->where(['id' => $adminListIds])
            ->orderBy(['title' => SORT_ASC])
            ->all();

        return array_merge($own, $shared);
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
