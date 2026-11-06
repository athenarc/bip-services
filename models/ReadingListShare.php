<?php

namespace app\models;

/**
 * Access grant of a reading list to another user.
 *
 * The owner of a list is never stored here (it is reading_lists.user_id). Only rows with
 * status "accepted" grant access; the other statuses are kept so the inviter can see what
 * happened to each invitation.
 *
 * @property int $id
 * @property int $reading_list_id
 * @property int $user_id
 * @property string $role
 * @property string $status
 * @property int $invited_by_user_id
 * @property string $created_at
 * @property string|null $responded_at
 */
class ReadingListShare extends \yii\db\ActiveRecord {
    public const ROLE_OWNER = 'owner'; // virtual role (never stored)
    public const ROLE_ADMIN = 'admin';
    public const ROLE_CURATOR = 'curator';
    public const ROLE_VIEWER = 'viewer';

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REMOVED = 'removed';
    public const STATUS_REVOKED = 'revoked';

    public static function tableName() {
        return 'reading_list_shares';
    }

    public function rules() {
        return [
            [['reading_list_id', 'user_id', 'role', 'status', 'invited_by_user_id'], 'required'],
            [['reading_list_id', 'user_id', 'invited_by_user_id'], 'integer'],
            [['role'], 'in', 'range' => self::assignableRoles()],
            [['status'], 'in', 'range' => array_keys(self::statusLabels())],
            [['created_at', 'responded_at'], 'safe'],
            [['reading_list_id', 'user_id'], 'unique', 'targetAttribute' => ['reading_list_id', 'user_id']],
        ];
    }

    /**
     * Role catalog (single source of truth for labels, icons, hover text, assignability).
     *
     * @return array<string, array{label: string, icon: string, description: string, assignable: bool}>
     */
    public static function roles(): array {
        return [
            self::ROLE_OWNER => [
                'label' => 'Owner',
                'icon' => 'fa-crown',
                'description' => 'You own this list — full control (edit, share, delete, duplicate).',
                'assignable' => false, // virtual; never stored on share rows
            ],
            self::ROLE_ADMIN => [
                'label' => 'Admin',
                'icon' => 'fa-user-shield',
                'description' => 'Can edit the list and manage sharing.',
                'assignable' => true,
            ],
            self::ROLE_CURATOR => [
                'label' => 'Curator',
                'icon' => 'fa-user-pen',
                'description' => 'Can view the list and edit shared list notes.',
                'assignable' => true,
            ],
            self::ROLE_VIEWER => [
                'label' => 'Viewer',
                'icon' => 'fa-eye',
                'description' => 'Can view the list and its shared notes.',
                'assignable' => true,
            ],
        ];
    }

    /** @return string[] roles that can be granted through sharing */
    public static function assignableRoles(): array {
        return array_keys(array_filter(
            self::roles(),
            static fn (array $role): bool => $role['assignable']
        ));
    }

    /** @return array<string, string> role id => label */
    public static function roleLabels(): array {
        return array_map(static fn (array $role): string => $role['label'], self::roles());
    }

    /** @return array<string, string> */
    public static function statusLabels(): array {
        return [
            self::STATUS_PENDING => 'Pending',
            self::STATUS_ACCEPTED => 'Accepted',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_REMOVED => 'Removed',
            self::STATUS_REVOKED => 'Revoked',
        ];
    }

    /** Font Awesome icon used for a role in the sidebar / header. */
    public static function roleIcon(string $role): string {
        return self::roles()[$role]['icon'] ?? 'fa-user';
    }

    public static function roleLabel(?string $role): string {
        return self::roles()[$role]['label'] ?? '';
    }

    /** Short hover text explaining what a role can do. */
    public static function roleDescription(?string $role): string {
        return self::roles()[$role]['description'] ?? '';
    }

    public function getReadingList() {
        return $this->hasOne(ReadingList::class, ['id' => 'reading_list_id']);
    }

    /**
     * Accepted (active) share of a user on a list, if any.
     */
    public static function findActive(int $readingListId, int $userId): ?self {
        return self::findOne([
            'reading_list_id' => $readingListId,
            'user_id' => $userId,
            'status' => self::STATUS_ACCEPTED,
        ]);
    }

    /**
     * Pending invitations of a user, keyed by reading_list_id.
     *
     * @return array<int, self>
     */
    public static function pendingForUser(int $userId): array {
        return self::find()
            ->where(['user_id' => $userId, 'status' => self::STATUS_PENDING])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
            ->indexBy('reading_list_id')
            ->all();
    }

    /**
     * Accepted shares of a user, keyed by reading_list_id.
     *
     * @return array<int, self>
     */
    public static function acceptedForUser(int $userId): array {
        return self::find()
            ->where(['user_id' => $userId, 'status' => self::STATUS_ACCEPTED])
            ->indexBy('reading_list_id')
            ->all();
    }

    /**
     * Sharing summary for lists (owner sidebar icon).
     *
     * @param int[] $readingListIds
     * @return array<int, array{accepted: int, pending: int}>
     */
    public static function countsByReadingListIds(array $readingListIds): array {
        if (empty($readingListIds)) {
            return [];
        }

        $rows = (new \yii\db\Query())
            ->select(['reading_list_id', 'status', 'COUNT(*) AS cnt'])
            ->from(self::tableName())
            ->where(['reading_list_id' => $readingListIds])
            ->andWhere(['status' => [self::STATUS_ACCEPTED, self::STATUS_PENDING]])
            ->groupBy(['reading_list_id', 'status'])
            ->all();

        $counts = [];

        foreach ($rows as $row) {
            $rid = (int) $row['reading_list_id'];
            $counts[$rid] = $counts[$rid] ?? ['accepted' => 0, 'pending' => 0];
            $counts[$rid][$row['status'] === self::STATUS_ACCEPTED ? 'accepted' : 'pending'] = (int) $row['cnt'];
        }

        return $counts;
    }

    /** Whether a list has any member that was not revoked/rejected/removed (or pending). */
    public static function listHasMembers(int $readingListId): bool {
        return self::find()
            ->where(['reading_list_id' => $readingListId])
            ->andWhere(['status' => [self::STATUS_ACCEPTED, self::STATUS_PENDING]])
            ->exists();
    }

    /**
     * Move the share into a terminal status and drop the invitee's saved-list row.
     */
    public function closeWithStatus(string $status): void {
        $this->status = $status;
        $this->responded_at = date('Y-m-d H:i:s');
        $this->save(false);

        SavedReadingList::deleteAll([
            'reading_list_id' => (int) $this->reading_list_id,
            'user_id' => (int) $this->user_id,
        ]);
    }

    /**
     * Accept an invitation: mark accepted and append the list to the invitee's saved lists.
     */
    public function accept(): void {
        $this->status = self::STATUS_ACCEPTED;
        $this->responded_at = date('Y-m-d H:i:s');
        $this->save(false);

        $userId = (int) $this->user_id;
        $listId = (int) $this->reading_list_id;

        if (! SavedReadingList::find()->where(['reading_list_id' => $listId, 'user_id' => $userId])->exists()) {
            $saved = new SavedReadingList();
            $saved->reading_list_id = $listId;
            $saved->user_id = $userId;
            $saved->nav_order = (int) SavedReadingList::find()->where(['user_id' => $userId])->max('nav_order') + 1;
            $saved->save(false);
        }
    }
}
