<?php

use yii\db\Migration;

/**
 * Facets elements: where the element is shown on the profile, 'main' (in the profile
 * body, default; the current behaviour) or 'sidebar' (a filters panel in the profile
 * sidebar, below Sections). Stored on every element_facets row of the element, like the
 * other element settings. The body styling options are kept when 'sidebar' is chosen.
 */
class m261118_150000_add_placement_to_element_facets extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%element_facets}}',
            'placement',
            $this->string(16)->notNull()->defaultValue('main')->comment('main | sidebar')
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%element_facets}}', 'placement');
    }
}
