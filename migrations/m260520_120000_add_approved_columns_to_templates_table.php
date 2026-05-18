<?php

use yii\db\Migration;

/**
 * Adds superadmin approval metadata for template-editor read-only sharing.
 */
class m260520_120000_add_approved_columns_to_templates_table extends Migration {
    public function safeUp() {
        $this->addColumn('{{%templates}}', 'approved_at', $this->dateTime()->null()->after('owner_user_id'));
        $this->addColumn('{{%templates}}', 'approved_by_user_id', $this->integer()->null()->after('approved_at'));
        $this->createIndex('idx_templates_approved_at', '{{%templates}}', 'approved_at');
        $this->createIndex('idx_templates_approved_by_user_id', '{{%templates}}', 'approved_by_user_id');
    }

    public function safeDown() {
        $this->dropIndex('idx_templates_approved_by_user_id', '{{%templates}}');
        $this->dropIndex('idx_templates_approved_at', '{{%templates}}');
        $this->dropColumn('{{%templates}}', 'approved_by_user_id');
        $this->dropColumn('{{%templates}}', 'approved_at');
    }
}
