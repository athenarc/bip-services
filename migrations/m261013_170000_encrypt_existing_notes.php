<?php

use app\models\Notes;
use yii\db\Migration;
use yii\db\Query;

/**
 * Migration to alter notes_to_papers.notes to MEDIUMTEXT and encrypt all existing plaintext notes.
 */
class m261013_170000_encrypt_existing_notes extends Migration {
    public function safeUp() {
        $key = Notes::getKey();

        if (empty($key)) {
            throw new \RuntimeException(
                'notes_encryption_key must be set in params (e.g. params-local.php) before running this migration.'
            );
        }

        // 1. Expand notes column from TEXT to MEDIUMTEXT to provide plenty of headroom for encrypted rich-text
        $this->alterColumn('{{%notes_to_papers}}', 'notes', 'MEDIUMTEXT NULL');

        // 2. Fetch all existing notes and encrypt unencrypted ones
        $rows = (new Query())
            ->from('{{%notes_to_papers}}')
            ->all($this->db);

        $count = 0;

        foreach ($rows as $row) {
            $notes = $row['notes'];

            if ($notes !== null && $notes !== '' && ! Notes::isEncrypted($notes)) {
                $encrypted = Notes::encrypt($notes);

                if (! Notes::isEncrypted($encrypted)) {
                    throw new \RuntimeException(sprintf(
                        'Failed to encrypt note for user_id=%s paper_id=%s (encrypt returned plaintext; check notes_encryption_key).',
                        $row['user_id'],
                        $row['paper_id']
                    ));
                }

                $this->update('{{%notes_to_papers}}', [
                    'notes' => $encrypted,
                ], [
                    'user_id' => $row['user_id'],
                    'paper_id' => $row['paper_id'],
                ]);
                $count++;
            }
        }

        echo "Encrypted ${count} existing notes.\n";
    }

    public function safeDown() {
        $key = Notes::getKey();

        if (empty($key)) {
            throw new \RuntimeException(
                'notes_encryption_key must be set in params before rolling back this migration.'
            );
        }

        // Decrypt all encrypted notes back to plaintext
        $rows = (new Query())
            ->from('{{%notes_to_papers}}')
            ->all($this->db);

        $count = 0;

        foreach ($rows as $row) {
            $notes = $row['notes'];

            if ($notes !== null && $notes !== '' && Notes::isEncrypted($notes)) {
                $decrypted = Notes::decrypt($notes);

                if (Notes::isEncrypted($decrypted)) {
                    throw new \RuntimeException(sprintf(
                        'Failed to decrypt note for user_id=%s paper_id=%s (still encrypted; check notes_encryption_key).',
                        $row['user_id'],
                        $row['paper_id']
                    ));
                }

                $this->update('{{%notes_to_papers}}', [
                    'notes' => $decrypted,
                ], [
                    'user_id' => $row['user_id'],
                    'paper_id' => $row['paper_id'],
                ]);
                $count++;
            }
        }

        echo "Decrypted ${count} notes back to plaintext.\n";

        // Revert column back to TEXT
        $this->alterColumn('{{%notes_to_papers}}', 'notes', 'TEXT NULL');
    }
}
