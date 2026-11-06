<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

class User extends ActiveRecord implements \yii\web\IdentityInterface {
    public const ROLE_USER = 'user';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_TEMPLATE_EDITOR = 'template-editor';

    /** Minimum password length for signup, reset, and change-password. */
    public const PASSWORD_MIN_LENGTH = 8;

    /** @var int Sort by impact indicator only (no keyword relevance). */
    public const KEYWORD_RELEVANCE_IMPACT_ONLY = 0;

    /** @var int Combined impact and keyword relevance (default). */
    public const KEYWORD_RELEVANCE_COMBINED = 1;

    /** @var int Sort by keyword relevance only. */
    public const KEYWORD_RELEVANCE_KEYWORDS_ONLY = 2;

    /** Session / identity cookie duration for "remember me" and OAuth logins (30 days). */
    public const LOGIN_DURATION_REMEMBER_ME = 3600 * 24 * 30;

    /*
    private $id;
    private $username;
    private $email;
    private $password;
    private $authKey;
    private $accessToken;
    private $reset_key;
    private $expires;
    */

    /*
     * Method do connect class to db table
     */
    public static function tableName() {
        return 'users';
    }

    public function rules() {
        return [
            [['last_visited'], 'safe'],
            [['role'], 'default', 'value' => self::ROLE_USER],
            [['role'], 'in', 'range' => self::roles()],
            [['keyword_relevance'], 'default', 'value' => self::KEYWORD_RELEVANCE_COMBINED],
            [['keyword_relevance'], 'in', 'range' => array_keys(self::keywordRelevanceModes())],
            [['ai_model'], 'string', 'max' => 100],
            [['ai_model'], 'default', 'value' => null],
            [['ai_model'], 'in', 'range' => array_keys(Yii::$app->params['aiModels']), 'skipOnEmpty' => true],
        ];
    }

    public static function roles(): array {
        return [
            self::ROLE_USER,
            self::ROLE_ADMIN,
            self::ROLE_SUPERADMIN,
            self::ROLE_TEMPLATE_EDITOR,
        ];
    }

    public static function roleLabels(): array {
        return [
            self::ROLE_USER => 'User',
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_SUPERADMIN => 'Superadmin',
            self::ROLE_TEMPLATE_EDITOR => 'Template editor',
        ];
    }

    public function isSuperAdmin(): bool {
        return $this->role === self::ROLE_SUPERADMIN;
    }

    public function isAdmin(): bool {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isTemplateEditor(): bool {
        return $this->role === self::ROLE_TEMPLATE_EDITOR;
    }

    public function hasAdminPanelAccess(): bool {
        return $this->isSuperAdmin() || $this->isAdmin();
    }

    public function hasTemplateEditorPanelAccess(): bool {
        return $this->isTemplateEditor();
    }

    public function canAccessAdminArea(): bool {
        return $this->hasAdminPanelAccess() || $this->hasTemplateEditorPanelAccess();
    }

    public function hasRole(string $role): bool {
        return $this->role === $role;
    }

    public static function isSuperAdminUserId(int $userId): bool {
        return static::find()
            ->where(['id' => $userId, 'role' => self::ROLE_SUPERADMIN])
            ->exists();
    }

    /**
     * @Hlias: method to return db record that corresponds to user id
     */
    public static function findIdentity($id) {
        /*
         * This is code by @Hlias to get db record of user.
         * (Shamelessly copying from http://www.yiiframework.com/doc-2.0/guide-security-authentication.html)
         */
        return static::findOne($id);
    }

    public function getResearcher() {
        return $this->hasOne(Researcher::class, ['user_id' => 'id']);
    }

    /**
     * Finds an identity by the given token.
     *
     * @param string $token the token to be looked for
     * @return IdentityInterface|null the identity object that matches the given token.
     */
    public static function findIdentityByAccessToken($token, $type = null) {
        return static::findOne(['access_token' => $token]);
    }

    /**
     * Finds user by username.
     *
     * @param string $username
     * @return static|null
     */
    public static function findByUsername($username) {
        return static::findOne(['username' => $username]);
    }

    /**
     * Map of user id => username (missing users fall back to "user_<id>").
     *
     * @param int[] $userIds
     * @return array<int, string>
     */
    public static function usernamesByIds(array $userIds): array {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return [];
        }

        $found = (new \yii\db\Query())
            ->select(['username', 'id'])
            ->from(self::tableName())
            ->where(['id' => $userIds])
            ->indexBy('id')
            ->column();

        $result = [];
        foreach ($userIds as $uid) {
            $result[$uid] = (isset($found[$uid]) && $found[$uid] !== '') ? (string) $found[$uid] : ('user_' . $uid);
        }

        return $result;
    }

    public function getId() {
        return $this->id;
    }

    public function setPassword($password) {
        $this->password = \Yii::$app->security->generatePasswordHash($password);
    }

    public function isEmailVerified(): bool {
        return ! empty($this->email_verified_at);
    }

    /**
     * Log the user in and update last_login.
     *
     * @param int $duration Identity cookie lifetime in seconds (0 = session-only).
     */
    public function loginWithSession(int $duration = self::LOGIN_DURATION_REMEMBER_ME): bool {
        $login = Yii::$app->user->login($this, $duration);
        $this->last_login = date('Y-m-d H:i:s');
        $this->save(false);

        return $login;
    }

    public function generateEmailVerificationToken(): void {
        $this->email_verify_token = Yii::$app->security->generateRandomString(64);
        $this->email_verify_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
    }

    public function clearEmailVerificationToken(): void {
        $this->email_verify_token = null;
        $this->email_verify_expires = null;
    }

    public function markEmailVerified(): void {
        $this->email_verified_at = date('Y-m-d H:i:s');
        $this->clearEmailVerificationToken();
    }

    /**
     * @return static|null
     */
    public static function findByEmailVerifyToken(string $token) {
        if ($token === '') {
            return null;
        }

        return static::find()
            ->where(['email_verify_token' => $token])
            ->andWhere(['>', 'email_verify_expires', date('Y-m-d H:i:s')])
            ->one();
    }

    public function getAuthKey() {
        return $this->authKey;
    }

    /**
     * Finder ranking mode labels for settings (stored value => label).
     */
    public static function keywordRelevanceModes(): array {
        return [
            self::KEYWORD_RELEVANCE_COMBINED => 'Combined (impact & keywords)',
            self::KEYWORD_RELEVANCE_IMPACT_ONLY => 'Impact only',
            self::KEYWORD_RELEVANCE_KEYWORDS_ONLY => 'Keywords only',
        ];
    }

    /**
     * Whether this user may use the given model id.
     */
    public function canUseAiModel(string $modelId): bool {
        $models = Yii::$app->params['aiModels'];

        if (! isset($models[$modelId])) {
            return false;
        }

        $meta = $models[$modelId];
        $adminOnly = is_array($meta) && ! empty($meta['adminOnly']);

        return ! $adminOnly || $this->hasAdminPanelAccess();
    }

    /**
     * Display label for a model id (Settings dropdown / summarize buttons).
     */
    public static function formatAiModelLabel(string $modelId): string {
        $meta = Yii::$app->params['aiModels'][$modelId] ?? null;
        $name = is_array($meta) ? (string) ($meta['name'] ?? $modelId) : (string) ($meta ?: $modelId);
        $local = is_array($meta) && ! empty($meta['local']);

        return $local ? ($name . ' (on BIP! Services servers)') : $name;
    }

    /**
     * Dropdown options for Settings (id => display label).
     * Local models note they run on BIP! Services servers. Admin-only models are omitted for non-admins.
     */
    public function aiModelOptions(): array {
        $options = [];

        foreach (array_keys(Yii::$app->params['aiModels']) as $id) {
            if (! $this->canUseAiModel($id)) {
                continue;
            }
            $options[$id] = self::formatAiModelLabel($id);
        }

        return $options;
    }

    public static function defaultAiModel(): string {
        $default = (string) (Yii::$app->params['defaultAiModel'] ?? '');
        $models = Yii::$app->params['aiModels'];

        if ($default !== '' && isset($models[$default])) {
            return $default;
        }

        // Prefer a non-admin-only model as fallback.
        foreach ($models as $id => $meta) {
            if (! is_array($meta) || empty($meta['adminOnly'])) {
                return $id;
            }
        }

        $ids = array_keys($models);

        return $ids[0] ?? 'qwen2.5:14b';
    }

    /**
     * Resolved model id for summarization API calls.
     */
    public function getAiModel(): string {
        $model = trim((string) ($this->ai_model ?? ''));

        if ($model !== '' && $this->canUseAiModel($model)) {
            return $model;
        }

        return self::defaultAiModel();
    }

    /**
     * Display label for the resolved summarization model (matches Settings dropdown).
     */
    public function getAiModelLabel(): string {
        return self::formatAiModelLabel($this->getAiModel());
    }

    /**
     * Solr/search relevance mode used by SearchForm.
     *
     * @return string 'combined', 'impact', or 'keywords'
     */
    public function getKeywordRelevance() {
        $mode = (int) ($this->keyword_relevance ?? self::KEYWORD_RELEVANCE_COMBINED);

        if ($mode === self::KEYWORD_RELEVANCE_IMPACT_ONLY) {
            return 'impact';
        }

        if ($mode === self::KEYWORD_RELEVANCE_KEYWORDS_ONLY) {
            return 'keywords';
        }

        return 'combined';
    }

    public function validateAuthKey($authKey) {
        return $this->authKey === $authKey;
    }

    /**
     * Validates password.
     *
     * @param string $password password to validate
     * @return bool if password provided is valid for current user
     */
    public function validatePassword($password) {
        /*
         * create password hash
         */
        $hash = Yii::$app->security->generatePasswordHash($password);
        /*
         * Compare user pass to hash created from password entered
         */
        $user_pass = $this->password;

        return Yii::$app->getSecurity()->validatePassword($password, $user_pass);
    }

    /*
     * @autho: Hlias
     * Generate authentication key for each user before inserting into database
     */
    public function beforeSave($insert) {
        /*
         * Create an authentication key before insertion
         */
        if (parent::beforeSave($insert)) {
            if ($this->isNewRecord) {
                $this->authKey = \Yii::$app->security->generateRandomString();
            }

            return true;
        }

        return false;
    }

    // used to restrict access in some api routes
    public static function validateAuthToken($auth_token) {
        if (! $auth_token) {
            throw new \yii\base\Exception();
        }

        return (new \yii\db\Query())
            ->select('id')
            ->from('users')
            ->where(['auth_token' => $auth_token])
            ->exists();
    }

    /**
     * Check if the user has a scholar profile.
     *
     * @return bool
     */
    public function getHasScholarProfile() {
        // Replace 'scholars' with your actual table name if different
        return Scholar::find()->where(['user_id' => $this->id])->exists();
    }
}
