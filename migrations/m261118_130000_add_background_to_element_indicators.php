<?php

use yii\db\Migration;

/**
 * Indicators elements:
 *  - adds a background colour for the element's box: 'none' (default; the current look)
 *    or one of the pastel colours 'grey', 'green', 'blue', 'yellow';
 *  - renames the display style 'traditional' to 'verbose'.
 * Like the other element settings, both are stored on every element_indicators row.
 */
class m261118_130000_add_background_to_element_indicators extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%element_indicators}}',
            'background',
            $this->string(16)->notNull()->defaultValue('none')->comment('none | grey | green | blue | yellow')
        );

        $this->alterColumn(
            '{{%element_indicators}}',
            'display_mode',
            $this->string(16)->notNull()->defaultValue('verbose')->comment('verbose | compact')
        );
        $this->update('{{%element_indicators}}', ['display_mode' => 'verbose'], ['display_mode' => 'traditional']);
    }

    public function safeDown()
    {
        $this->update('{{%element_indicators}}', ['display_mode' => 'traditional'], ['display_mode' => 'verbose']);
        $this->alterColumn(
            '{{%element_indicators}}',
            'display_mode',
            $this->string(16)->notNull()->defaultValue('traditional')->comment('traditional | compact')
        );

        $this->dropColumn('{{%element_indicators}}', 'background');
    }
}
