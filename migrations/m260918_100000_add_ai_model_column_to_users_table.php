<?php

use yii\db\Migration;

/**
 * Adds per-user preferred AI model for summarization.
 */
class m260918_100000_add_ai_model_column_to_users_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%users}}', 'ai_model', $this->string(100)->null()->after('ai_features'));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%users}}', 'ai_model');
    }
}
