<?php

use yii\db\Migration;

/**
 * Adds a display style to Indicators elements: 'traditional' (coloured boxes per
 * category, the existing look) or 'compact' (icon + number chips). Like the margins
 * and the linked contributions list, it is stored on every element_indicators row
 * of the element. Existing elements keep the traditional look.
 */
class m261118_120000_add_display_mode_to_element_indicators extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%element_indicators}}',
            'display_mode',
            $this->string(16)->notNull()->defaultValue('traditional')->comment('traditional | compact')
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%element_indicators}}', 'display_mode');
    }
}
