<?php

use yii\db\Migration;

/**
 * Adds template-editor approval request workflow.
 */
class m260521_120000_add_approval_requested_at_to_templates_table extends Migration {
    public function safeUp() {
        $this->addColumn(
            '{{%templates}}',
            'approval_requested_at',
            $this->dateTime()->null()->after('approved_by_user_id')
        );
        $this->createIndex('idx_templates_approval_requested_at', '{{%templates}}', 'approval_requested_at');

        // Legacy admin-owned templates (no owner) are treated as already approved.
        $this->update('{{%templates}}', [
            'approved_at' => date('Y-m-d H:i:s'),
        ], [
            'and',
            ['owner_user_id' => null],
            ['approved_at' => null],
        ]);
    }

    public function safeDown() {
        $this->dropIndex('idx_templates_approval_requested_at', '{{%templates}}');
        $this->dropColumn('{{%templates}}', 'approval_requested_at');
    }
}
