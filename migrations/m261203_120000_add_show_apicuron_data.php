<?php

use yii\db\Migration;

/**
 * Optional APICURON data on Scholar Contributions Lists (per software item)
 * and Indicators (aggregate).
 */
class m261203_120000_add_show_apicuron_data extends Migration
{
    public function safeUp()
    {
        $this->addColumn(
            '{{%element_contributions}}',
            'show_apicuron_data',
            $this->boolean()->notNull()->defaultValue(0)->after('enable_summary')
        );

        $this->addColumn(
            '{{%element_indicators}}',
            'show_apicuron_data',
            $this->boolean()->notNull()->defaultValue(0)
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%element_contributions}}', 'show_apicuron_data');
        $this->dropColumn('{{%element_indicators}}', 'show_apicuron_data');
    }
}
