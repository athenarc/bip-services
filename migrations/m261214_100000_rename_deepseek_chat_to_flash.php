<?php

use yii\db\Migration;

/**
 * Rename stored AI model id deepseek-chat -> deepseek-flash (DeepSeek API alias).
 */
class m261214_100000_rename_deepseek_chat_to_flash extends Migration {
    public function safeUp() {
        $this->update('{{%users}}', ['ai_model' => 'deepseek-flash'], ['ai_model' => 'deepseek-chat']);
    }

    public function safeDown() {
        $this->update('{{%users}}', ['ai_model' => 'deepseek-chat'], ['ai_model' => 'deepseek-flash']);
    }
}
