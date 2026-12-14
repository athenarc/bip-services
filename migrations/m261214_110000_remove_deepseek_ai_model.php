<?php

use yii\db\Migration;

/**
 * Drop DeepSeek cloud model from user preferences (option removed from Settings).
 */
class m261214_110000_remove_deepseek_ai_model extends Migration {
    public function safeUp() {
        $this->update(
            '{{%users}}',
            ['ai_model' => null],
            ['ai_model' => ['deepseek-flash', 'deepseek-chat']]
        );
    }

    public function safeDown() {
        // Irreversible: DeepSeek is no longer offered; nothing to restore.
    }
}
