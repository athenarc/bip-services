<?php

use yii\db\Migration;

/**
 * Facets elements: background colour of the element's box, 'none' (default; the
 * current look) or a pastel colour (see Elements::BACKGROUNDS). Like the margins and
 * the linked contributions list, it is stored on every element_facets row of the element.
 */
class m261118_140000_add_background_to_element_facets extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%element_facets}}',
            'background',
            $this->string(16)->notNull()->defaultValue('none')->comment('none | grey | green | blue | yellow')
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%element_facets}}', 'background');
    }
}
