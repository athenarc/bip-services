<?php

use yii\db\Migration;

/**
 * Class m261013_213000_add_cover_image_to_reading_lists
 */
class m261013_213000_add_cover_image_to_reading_lists extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->addColumn('{{%reading_lists}}', 'cover_image', $this->string(100)->defaultValue('bip-cover-contours.svg'));
        $this->update('{{%reading_lists}}', ['cover_image' => 'bip-cover-contours.svg'], ['cover_image' => null]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropColumn('{{%reading_lists}}', 'cover_image');
    }
}
