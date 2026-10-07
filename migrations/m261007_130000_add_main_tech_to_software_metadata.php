<?php

use yii\db\Migration;

/**
 * Adds the nullable `main-tech` column to table `{{%software_metadata}}`.
 * It holds the main technology of a software work (e.g. the workflow class
 * of a WorkflowHub workflow, such as "Common Workflow Language").
 */
class m261007_130000_add_main_tech_to_software_metadata extends Migration {
    public function safeUp() {
        $this->addColumn('{{%software_metadata}}', 'main-tech', $this->string(255)->null()->defaultValue(null));
    }

    public function safeDown() {
        $this->dropColumn('{{%software_metadata}}', 'main-tech');
    }
}
