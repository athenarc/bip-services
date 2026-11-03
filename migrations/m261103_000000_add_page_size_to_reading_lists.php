<?php

use yii\db\Migration;

/**
 * Class m261103_000000_add_page_size_to_reading_lists
 */
class m261103_000000_add_page_size_to_reading_lists extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%reading_lists}}', 'page_size', $this->integer(11)->defaultValue(20));
        $this->update('{{%reading_lists}}', ['page_size' => 20], ['page_size' => null]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%reading_lists}}', 'page_size');
    }
}
