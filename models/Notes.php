<?php

namespace app\models;

use app\components\HtmlContentSanitizer;
use Yii;
use yii\db\ActiveRecord;
use yii\db\Query;

class Notes extends ActiveRecord {
    const ENCRYPTION_PREFIX = 'enc:v1:';

    public static function tableName() {
        return 'notes_to_papers';
    }

    public function rules() {
        return [
            [['user_id', 'paper_id'], 'required'],
            [['user_id', 'paper_id'], 'integer'],
            [['notes'], 'string'],
        ];
    }

    public function attributeLabels() {
        return [
            'user_id' => 'User ID',
            'paper_id' => 'Paper ID',
            'notes' => 'Notes',
        ];
    }

    /**
     * Get the encryption key from application params.
     *
     * @return string|null
     */
    public static function getKey() {
        return Yii::$app->params['notes_encryption_key'] ?? null;
    }

    /**
     * Check if a note string is already encrypted.
     *
     * @param mixed $value
     * @return bool
     */
    public static function isEncrypted($value) {
        return is_string($value) && strpos($value, self::ENCRYPTION_PREFIX) === 0;
    }

    /**
     * Encrypt note text at rest using application-level AES authenticated encryption.
     *
     * @param string|null $plainText
     * @return string|null Encrypted string with prefix, or null/'' unchanged
     * @throws \RuntimeException When the encryption key is missing or encryption fails
     */
    public static function encrypt($plainText) {
        if ($plainText === null || $plainText === '') {
            return $plainText;
        }

        if (self::isEncrypted($plainText)) {
            return $plainText;
        }

        $key = self::getKey();

        if (empty($key)) {
            throw new \RuntimeException('notes_encryption_key is not configured; cannot store notes.');
        }

        try {
            $ciphertext = Yii::$app->security->encryptByKey($plainText, $key);

            return self::ENCRYPTION_PREFIX . base64_encode($ciphertext);
        } catch (\Exception $e) {
            Yii::error('Failed to encrypt note: ' . $e->getMessage(), __METHOD__);

            throw new \RuntimeException('Failed to encrypt note.', 0, $e);
        }
    }

    /**
     * Decrypt note text at rest.
     * If the string is unencrypted or legacy plaintext, returns it as-is.
     *
     * @param string|null $cipherText
     * @return string|null Decrypted text or original value
     */
    public static function decrypt($cipherText) {
        if ($cipherText === null || $cipherText === '') {
            return $cipherText;
        }

        if (! self::isEncrypted($cipherText)) {
            return $cipherText;
        }

        $key = self::getKey();

        if (empty($key)) {
            return $cipherText;
        }

        $payload = substr($cipherText, strlen(self::ENCRYPTION_PREFIX));
        $decoded = base64_decode($payload, true);

        if ($decoded === false) {
            return $cipherText;
        }

        try {
            $decrypted = Yii::$app->security->decryptByKey($decoded, $key);

            return ($decrypted !== false) ? $decrypted : $cipherText;
        } catch (\Exception $e) {
            Yii::error('Failed to decrypt note: ' . $e->getMessage(), __METHOD__);

            return $cipherText;
        }
    }

    /**
     * Decrypt notes attribute after model is loaded.
     */
    public function afterFind() {
        parent::afterFind();
        $this->notes = self::decrypt($this->notes);
    }

    /**
     * Encrypt notes attribute before saving to the database.
     */
    public function beforeSave($insert) {
        if (! parent::beforeSave($insert)) {
            return false;
        }
        $this->notes = self::encrypt($this->notes);

        return true;
    }

    /**
     * Strip TinyMCE/HTML markup down to meaningful plain text.
     * Empty editor shells (&lt;p&gt;&lt;/p&gt;, &lt;br&gt;, &amp;nbsp;) become ''.
     *
     * @param string|null $html
     * @return string
     */
    public static function toPlainText($html) {
        if ($html === null || $html === '') {
            return '';
        }

        $cleaned = preg_replace('/<br\s*\/?>/i', "\n", (string) $html);
        $cleaned = preg_replace('/<\/(p|div|h[1-6]|li|tr)>/i', "\n", $cleaned);
        $plain = strip_tags($cleaned);
        $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = str_replace(["\xC2\xA0", "\xA0", '&nbsp;'], ' ', $plain);
        $plain = preg_replace("/\n{3,}/", "\n\n", $plain);

        return trim($plain);
    }

    /**
     * Whether note HTML contains any real text (not just empty editor markup).
     *
     * @param string|null $html
     * @return bool
     */
    public static function hasContent($html) {
        return self::toPlainText($html) !== '';
    }

    /**
     * Update or delete a note for a user and paper.
     * Empty TinyMCE shells are treated as empty and the row is deleted.
     * Non-empty HTML is sanitized with HtmlContentSanitizer before save.
     *
     * @param int $user_id
     * @param int $paper_id
     * @param string|null $notes_value
     * @return string Sanitized HTML stored (or '' when deleted/empty)
     */
    public static function updateNotes($user_id, $paper_id, $notes_value) {
        $note = self::findOne(['user_id' => $user_id, 'paper_id' => $paper_id]);

        $sanitized = '';
        if (self::hasContent($notes_value)) {
            $sanitized = HtmlContentSanitizer::purify((string) $notes_value);
            if (! self::hasContent($sanitized)) {
                $sanitized = '';
            }
        }

        if ($sanitized === '') {
            if ($note !== null) {
                $note->delete();
            }

            return '';
        }

        if ($note === null) {
            $note = new self();
            $note->user_id = $user_id;
            $note->paper_id = $paper_id;
        }

        $note->notes = $sanitized;
        $note->save();

        return $sanitized;
    }

    /**
     * Load note and related metadata for a paper and user.
     *
     * @param int $user_id
     * @param int $paper_id
     * @return array|false
     */
    public static function loadNote($user_id, $paper_id) {
        $note = (new Query())
            ->select('pmc_paper.*, notes_to_papers.*, users_likes.*, GROUP_CONCAT(tags.name ORDER BY tags_to_papers.timestamp ASC) AS tags')
            ->from('pmc_paper')
            ->leftJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id 
                    AND tags_to_papers.user_id = ' . (int) $user_id)
            ->leftJoin('tags', 'tags.id = tags_to_papers.tag_id')
            ->leftJoin('notes_to_papers', 'pmc_paper.internal_id = notes_to_papers.paper_id 
                        AND notes_to_papers.user_id = ' . (int) $user_id)
            ->leftJoin('users_likes', 'pmc_paper.internal_id = users_likes.paper_id 
                        AND users_likes.user_id = ' . (int) $user_id . ' AND showit = true')
            ->where(['internal_id' => $paper_id])
            ->one();

        if ($note && isset($note['notes'])) {
            $note['notes'] = self::decrypt($note['notes']);
        }

        return $note;
    }
}
