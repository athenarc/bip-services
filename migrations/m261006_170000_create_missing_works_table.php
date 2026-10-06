<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%missing_works}}`.
 *
 * Stores the works of a researcher's ORCID profile that could not be mapped
 * to an entry of the BIP! database.
 */
class m261006_170000_create_missing_works_table extends Migration {
    public function safeUp() {
        $tableOptions = null;

        if ($this->db->driverName === 'mysql') {
            $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci ENGINE=InnoDB';
        }

        $this->createTable('{{%missing_works}}', [
            'id' => $this->primaryKey(),
            'researcher_id' => $this->integer()->notNull(),
            'put_code' => $this->bigInteger()->notNull(),
            'title' => $this->text(),
            'type' => $this->string(100),
            'journal_title' => $this->text(),
            'year' => $this->smallInteger(),
            // Optional internal identifier to which this work may be forwarded (null by default).
            'intid_fwd' => $this->integer()->null()->defaultValue(null),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], $tableOptions);

        // A put-code identifies a single work entry within a researcher's ORCID profile.
        $this->createIndex(
            'idx_missing_works_researcher_put_code',
            '{{%missing_works}}',
            ['researcher_id', 'put_code'],
            true
        );
        $this->createIndex('idx_missing_works_intid_fwd', '{{%missing_works}}', 'intid_fwd');

        $this->addForeignKey(
            'fk_missing_works_researcher_id',
            '{{%missing_works}}',
            'researcher_id',
            '{{%researchers}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown() {
        $this->dropForeignKey('fk_missing_works_researcher_id', '{{%missing_works}}');
        $this->dropTable('{{%missing_works}}');
    }
}
