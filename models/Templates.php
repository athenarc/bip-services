<?php

namespace app\models;

use Yii;

/**
 * This is the model class for table "templates".
 *
 * @property int $id
 * @property int $profile_template_category_id
 * @property int|null $owner_user_id
 * @property string|null $approved_at
 * @property int|null $approved_by_user_id
 * @property string|null $approval_requested_at
 * @property string $name
 * @property string|null $description
 * @property string $language
 *
 * @property Elements[] $elements
 * @property ProfileTemplateCategories $profileTemplateCategory
 * @property TemplateElements[] $templateElements
 */
class Templates extends \yii\db\ActiveRecord {
    public static function tableName() {
        return 'templates';
    }

    public function rules() {
        return [
            [['profile_template_category_id', 'name', 'url_name', 'language'], 'required'],
            [['profile_template_category_id', 'owner_user_id', 'approved_by_user_id'], 'integer'],
            [['approved_at', 'approval_requested_at'], 'safe'],
            [['description'], 'string'],
            [['name'], 'string', 'max' => 255],
            [['language'], 'string', 'max' => 10], // Limit the language string length to 10 characters
            [['language'], 'default', 'value' => 'en'], // Default to 'en'
            [['language'], 'in', 'range' => array_keys(Yii::$app->params['languages'])],
            [['url_name'], 'string', 'max' => 100],
            ['url_name', 'unique', 'message' => 'This url name already exists.'],
            [['profile_template_category_id'], 'exist', 'skipOnError' => true, 'targetClass' => ProfileTemplateCategories::class, 'targetAttribute' => ['profile_template_category_id' => 'id']],
        ];
    }

    public function attributeLabels() {
        return [
            'id' => 'ID',
            'profile_template_category_id' => 'Profile Template Category ID',
            'owner_user_id' => 'Owner',
            'approved_at' => 'Listed at',
            'approved_by_user_id' => 'Listed by',
            'approval_requested_at' => 'Listing requested at',
            'name' => 'Name',
            'url_name' => 'Url Name',
            'description' => 'Description',
            'language' => 'Language',
        ];
    }

    /**
     * Gets query for [[Elements]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getElements() {
        return $this->hasMany(Elements::class, ['template_id' => 'id'])->orderBy(['order' => SORT_ASC]);
    }

    /**
     * Gets query for [[ProfileTemplateCategory]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getProfileTemplateCategory() {
        return $this->hasOne(ProfileTemplateCategories::class, ['id' => 'profile_template_category_id']);
    }

    public function getOwner() {
        return $this->hasOne(User::class, ['id' => 'owner_user_id']);
    }

    public function getApprovedBy() {
        return $this->hasOne(User::class, ['id' => 'approved_by_user_id']);
    }

    public function isApproved(): bool {
        return $this->isListed();
    }

    public function isListed(): bool {
        return $this->approved_at !== null && $this->approved_at !== '';
    }

    public function isPendingApprovalRequest(): bool {
        return ! $this->isApproved() &&
            $this->approval_requested_at !== null &&
            $this->approval_requested_at !== '';
    }

    public function isOwnedBy(int $userId): bool {
        return (int) $this->owner_user_id === $userId;
    }

    public function getOwnerUsername(): string {
        if ($this->owner_user_id === null) {
            return '—';
        }

        return $this->owner->username ?? '—';
    }

    public function isEditorOwned(): bool {
        if ($this->owner_user_id === null) {
            return false;
        }

        $owner = $this->owner;

        return $owner !== null && $owner->isTemplateEditor();
    }

    public function markApproved(int $approvedByUserId): void {
        $this->approved_at = date('Y-m-d H:i:s');
        $this->approved_by_user_id = $approvedByUserId;
        $this->approval_requested_at = null;
    }

    public function markUnapproved(): void {
        $this->approved_at = null;
        $this->approved_by_user_id = null;
        $this->approval_requested_at = null;
    }

    public function requestApproval(): bool {
        if ($this->isApproved() || $this->isPendingApprovalRequest()) {
            return false;
        }

        $this->approval_requested_at = date('Y-m-d H:i:s');

        return $this->save(false, ['approval_requested_at']);
    }

    public function clearApprovalRequest(): void {
        $this->approval_requested_at = null;
    }

    public static function findPendingApprovalQuery(): \yii\db\ActiveQuery {
        return static::find()
            ->where(['not', ['approval_requested_at' => null]])
            ->andWhere(['approved_at' => null])
            ->orderBy(['approval_requested_at' => SORT_ASC]);
    }

    public function isHidden(): bool {
        $category = $this->profileTemplateCategory;

        if ($category === null || ! $category->visible) {
            return true;
        }

        return ! $this->isListed();
    }
}
