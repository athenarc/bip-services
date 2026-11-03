<?php

use yii\db\Migration;

/**
 * Class m261103_140000_add_search_strategy_to_reading_lists
 */
class m261103_140000_add_search_strategy_to_reading_lists extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%reading_lists}}', 'search_strategy', $this->text()->null()->defaultValue(null));
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%reading_lists}}', 'search_strategy');
    }
}

