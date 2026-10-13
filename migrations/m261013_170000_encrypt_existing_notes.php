<?php

use app\models\Notes;
use yii\db\Migration;
use yii\db\Query;

/**
 * Migration to alter notes_to_papers.notes to MEDIUMTEXT and encrypt all existing plaintext notes.
 */
class m261013_170000_encrypt_existing_notes extends Migration {

    public function safeUp() {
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
                $this->update('{{%notes_to_papers}}', [
                    'notes' => $encrypted,
                ], [
                    'user_id' => $row['user_id'],
                    'paper_id' => $row['paper_id'],
                ]);
                $count++;
            }
        }

        echo "Encrypted $count existing notes.\n";
    }

    public function safeDown() {
        // Decrypt all encrypted notes back to plaintext
        $rows = (new Query())
            ->from('{{%notes_to_papers}}')
            ->all($this->db);

        $count = 0;
        foreach ($rows as $row) {
            $notes = $row['notes'];
            if ($notes !== null && $notes !== '' && Notes::isEncrypted($notes)) {
                $decrypted = Notes::decrypt($notes);
                $this->update('{{%notes_to_papers}}', [
                    'notes' => $decrypted,
                ], [
                    'user_id' => $row['user_id'],
                    'paper_id' => $row['paper_id'],
                ]);
                $count++;
            }
        }

        echo "Decrypted $count notes back to plaintext.\n";

        // Revert column back to TEXT
        $this->alterColumn('{{%notes_to_papers}}', 'notes', 'TEXT NULL');
    }
}
