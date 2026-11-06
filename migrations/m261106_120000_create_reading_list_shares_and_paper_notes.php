<?php

use yii\db\Migration;

/**
 * Reading-list sharing.
 *
 * - reading_list_shares: access grants of a list to other users (role + invitation status).
 *   The owner is not stored here (it remains reading_lists.user_id). Accepted shares also get a
 *   saved_reading_lists row so that they appear in the invitee's "Saved lists" sidebar.
 * - reading_list_paper_notes: list-shared notes (one per paper per list), encrypted at rest like
 *   notes_to_papers, with a lease-style edit lock (locked_by_user_id / locked_at).
 *
 * users is MyISAM in this environment, so user columns are indexed but not foreign keys.
 */
class m261106_120000_create_reading_list_shares_and_paper_notes extends Migration {
    public function safeUp() {
        $this->createTable('{{%reading_list_shares}}', [
            'id' => $this->primaryKey(),
            'reading_list_id' => $this->integer()->notNull(),
            'user_id' => $this->integer()->notNull(),
            'role' => $this->string(16)->notNull(),
            'status' => $this->string(16)->notNull()->defaultValue('pending'),
            'invited_by_user_id' => $this->integer()->notNull(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'responded_at' => $this->dateTime()->null(),
        ]);

        $this->createIndex(
            'ux_reading_list_shares_list_user',
            '{{%reading_list_shares}}',
            ['reading_list_id', 'user_id'],
            true
        );
        $this->createIndex('idx_reading_list_shares_user_status', '{{%reading_list_shares}}', ['user_id', 'status']);
        $this->addForeignKey(
            'fk_reading_list_shares_reading_list_id',
            '{{%reading_list_shares}}',
            'reading_list_id',
            '{{%reading_lists}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->createTable('{{%reading_list_paper_notes}}', [
            'reading_list_id' => $this->integer()->notNull(),
            'paper_id' => $this->integer()->notNull(),
            'notes' => 'MEDIUMTEXT NULL',
            'updated_by_user_id' => $this->integer()->null(),
            'updated_at' => $this->dateTime()->null(),
            'locked_by_user_id' => $this->integer()->null(),
            'locked_at' => $this->dateTime()->null(),
            'PRIMARY KEY ([[reading_list_id]], [[paper_id]])',
        ]);
        $this->addForeignKey(
            'fk_reading_list_paper_notes_reading_list_id',
            '{{%reading_list_paper_notes}}',
            'reading_list_id',
            '{{%reading_lists}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown() {
        $this->dropForeignKey('fk_reading_list_paper_notes_reading_list_id', '{{%reading_list_paper_notes}}');
        $this->dropTable('{{%reading_list_paper_notes}}');
        $this->dropForeignKey('fk_reading_list_shares_reading_list_id', '{{%reading_list_shares}}');
        $this->dropTable('{{%reading_list_shares}}');
    }
}
