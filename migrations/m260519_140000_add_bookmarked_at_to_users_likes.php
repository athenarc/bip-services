<?php

use yii\db\Migration;

class m260519_140000_add_bookmarked_at_to_users_likes extends Migration {
    public function safeUp() {
        $table = $this->db->schema->getTableSchema('{{%users_likes}}', true);

        if ($table === null || $table->getColumn('bookmarked_at') !== null) {
            return;
        }

        $this->addColumn('{{%users_likes}}', 'bookmarked_at', $this->dateTime()->null()->after('reading_status'));
        $this->execute('UPDATE {{%users_likes}} SET bookmarked_at = NOW() WHERE bookmarked_at IS NULL');
        $this->createIndex('idx_users_likes_bookmarked_at', '{{%users_likes}}', 'bookmarked_at');
    }

    public function safeDown() {
        $table = $this->db->schema->getTableSchema('{{%users_likes}}', true);

        if ($table === null || $table->getColumn('bookmarked_at') === null) {
            return;
        }

        $this->dropIndex('idx_users_likes_bookmarked_at', '{{%users_likes}}');
        $this->dropColumn('{{%users_likes}}', 'bookmarked_at');
    }
}
