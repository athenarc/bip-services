<?php

use yii\db\Migration;

/**
 * Adds template ownership for template-editor role scoping.
 */
class m260519_120000_add_owner_user_id_to_templates_table extends Migration {
    public function safeUp() {
        $this->addColumn(
            '{{%templates}}',
            'owner_user_id',
            $this->integer()->null()->after('profile_template_category_id')
        );
        $this->createIndex('idx_templates_owner_user_id', '{{%templates}}', 'owner_user_id');
    }

    public function safeDown() {
        $this->dropIndex('idx_templates_owner_user_id', '{{%templates}}');
        $this->dropColumn('{{%templates}}', 'owner_user_id');
    }
}
