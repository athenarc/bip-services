<?php

use yii\db\Migration;

/**
 * Adds the nullable `main_tech` column to table `{{%software_metadata}}`.
 * It holds the main technology of a software work (e.g. the workflow class
 * of a WorkflowHub workflow, such as "Common Workflow Language").
 *
 * Note: an earlier draft of this migration used the hyphenated name `main-tech`.
 * Environments that already applied that version are fixed by
 * m261008_140000_rename_main_tech_and_add_source_to_software_metadata.
 */
class m261007_130000_add_main_tech_to_software_metadata extends Migration {
    public function safeUp() {
        $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);

        // Already present (hyphenated legacy name or current name)
        if ($table && (isset($table->columns['main_tech']) || isset($table->columns['main-tech']))) {
            return;
        }

        $this->addColumn('{{%software_metadata}}', 'main_tech', $this->string(255)->null()->defaultValue(null));
    }

    public function safeDown() {
        $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);

        if ($table && isset($table->columns['main_tech'])) {
            $this->dropColumn('{{%software_metadata}}', 'main_tech');
        } elseif ($table && isset($table->columns['main-tech'])) {
            $this->dropColumn('{{%software_metadata}}', 'main-tech');
        }
    }
}
