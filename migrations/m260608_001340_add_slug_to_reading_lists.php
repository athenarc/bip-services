<?php

use yii\db\Migration;

/**
 * Class m260608_001340_add_slug_to_reading_lists
 */
class m260608_001340_add_slug_to_reading_lists extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%reading_lists}}', 'slug', $this->string(100)->null());
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%reading_lists}}', 'slug');
    }

}
