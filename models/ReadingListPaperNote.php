<?php

namespace app\models;

use app\components\HtmlContentSanitizer;
use Yii;

/**
 * List-shared note of a paper inside a reading list (visible to the owner and all list members).
 *
 * Notes are encrypted at rest with the same scheme as private notes (Notes::encrypt/decrypt).
 * Editing is guarded by a lease lock: a user acquires it when opening the editor, keeps it alive
 * with heartbeats and releases it on save/close. A lock older than LOCK_TTL_SECONDS is stale and
 * can be taken over by another user.
 *
 * @property int $reading_list_id
 * @property int $paper_id
 * @property string|null $notes
 * @property int|null $updated_by_user_id
 * @property string|null $updated_at
 * @property int|null $locked_by_user_id
 * @property string|null $locked_at
 */
class ReadingListPaperNote extends \yii\db\ActiveRecord {
    public const LOCK_TTL_SECONDS = 120;
    public const LOCK_HEARTBEAT_SECONDS = 30;

    public static function tableName() {
        return 'reading_list_paper_notes';
    }

    public static function primaryKey() {
        return ['reading_list_id', 'paper_id'];
    }

    public function rules() {
        return [
            [['reading_list_id', 'paper_id'], 'required'],
            [['reading_list_id', 'paper_id', 'updated_by_user_id', 'locked_by_user_id'], 'integer'],
            [['notes'], 'string'],
            [['updated_at', 'locked_at'], 'safe'],
        ];
    }

    public static function findFor(int $readingListId, int $paperId): ?self {
        return self::findOne(['reading_list_id' => $readingListId, 'paper_id' => $paperId]);
    }

    /** Decrypted note HTML. */
    public function getPlainNotes(): string {
        return (string) Notes::decrypt($this->notes);
    }

    /** Whether the row holds a lock that is still alive (not stale). */
    public function hasActiveLock(): bool {
        if (empty($this->locked_by_user_id) || empty($this->locked_at)) {
            return false;
        }

        return strtotime($this->locked_at) >= time() - self::LOCK_TTL_SECONDS;
    }

    /**
     * Try to acquire (or refresh) the edit lock.
     *
     * @return array{acquired: bool, note: self}
     */
    public static function acquireLock(int $readingListId, int $paperId, int $userId): array {
        $db = Yii::$app->db;
        $table = $db->quoteTableName(self::tableName());

        $db->createCommand(
            "INSERT IGNORE INTO {$table} (reading_list_id, paper_id) VALUES (:l, :p)",
            [':l' => $readingListId, ':p' => $paperId]
        )->execute();

        $db->createCommand(
            "UPDATE {$table} SET locked_by_user_id = :u, locked_at = :now
             WHERE reading_list_id = :l AND paper_id = :p
               AND (locked_by_user_id IS NULL OR locked_by_user_id = :u2 OR locked_at IS NULL OR locked_at < :stale)",
            [
                ':u' => $userId,
                ':u2' => $userId,
                ':now' => date('Y-m-d H:i:s'),
                ':stale' => date('Y-m-d H:i:s', time() - self::LOCK_TTL_SECONDS),
                ':l' => $readingListId,
                ':p' => $paperId,
            ]
        )->execute();

        // Re-read: MariaDB may report 0 affected rows for a same-second refresh.
        $note = self::findFor($readingListId, $paperId);

        return [
            'acquired' => $note !== null && (int) $note->locked_by_user_id === $userId,
            'note' => $note,
        ];
    }

    /** Release the lock if it is held by $userId. Removes rows left empty. */
    public static function releaseLock(int $readingListId, int $paperId, int $userId): void {
        self::updateAll(
            ['locked_by_user_id' => null, 'locked_at' => null],
            ['reading_list_id' => $readingListId, 'paper_id' => $paperId, 'locked_by_user_id' => $userId]
        );
        self::deleteEmpty($readingListId, $paperId);
    }

    private static function deleteEmpty(int $readingListId, int $paperId): void {
        self::deleteAll([
            'and',
            ['reading_list_id' => $readingListId, 'paper_id' => $paperId],
            ['locked_by_user_id' => null],
            ['or', ['notes' => null], ['notes' => '']],
        ]);
    }

    /**
     * Save a list note. The caller must hold the lock (it may be stale as long as nobody else
     * took it over). Releases the lock on success.
     *
     * @return array{success: bool, notes_html?: string, message?: string}
     */
    public static function saveWithLock(int $readingListId, int $paperId, int $userId, $html): array {
        $note = self::findFor($readingListId, $paperId);

        if ($note === null || (int) $note->locked_by_user_id !== $userId) {
            return [
                'success' => false,
                'message' => 'Your editing session for this list note has expired and another member is now editing it. Copy your text and try again later.',
            ];
        }

        $sanitized = '';
        if (Notes::hasContent($html)) {
            $sanitized = HtmlContentSanitizer::purify((string) $html);
            if (! Notes::hasContent($sanitized)) {
                $sanitized = '';
            }
        }

        $note->notes = $sanitized === '' ? null : Notes::encrypt($sanitized);
        $note->updated_by_user_id = $userId;
        $note->updated_at = date('Y-m-d H:i:s');
        $note->locked_by_user_id = null;
        $note->locked_at = null;
        $note->save(false);

        self::deleteEmpty($readingListId, $paperId);

        return ['success' => true, 'notes_html' => $sanitized];
    }

    /**
     * List notes for a page of papers, with editor usernames.
     *
     * @param int[] $paperIds
     * @return array<int, array{notes: string, updated_by: string, updated_at: string|null}>
     */
    public static function notesForPapers(int $readingListId, array $paperIds): array {
        $paperIds = array_values(array_filter(array_map('intval', $paperIds)));
        if (empty($paperIds)) {
            return [];
        }

        $rows = self::find()
            ->where(['reading_list_id' => $readingListId, 'paper_id' => $paperIds])
            ->andWhere(['not', ['notes' => null]])
            ->all();

        $usernames = User::usernamesByIds(array_map(static function ($r) {
            return (int) $r->updated_by_user_id;
        }, $rows));

        $result = [];
        foreach ($rows as $row) {
            $plain = $row->getPlainNotes();
            if (! Notes::hasContent($plain)) {
                continue;
            }
            $result[(int) $row->paper_id] = [
                'notes' => $plain,
                'updated_by' => $usernames[(int) $row->updated_by_user_id] ?? '',
                'updated_at' => $row->updated_at,
            ];
        }

        return $result;
    }
}
