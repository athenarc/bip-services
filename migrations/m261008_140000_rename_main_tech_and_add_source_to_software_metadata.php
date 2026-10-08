<?php

use yii\db\Migration;

/**
 * Renames `main-tech` → `main_tech` on `{{%software_metadata}}` and adds the
 * nullable `source` column (`zenodo` | `workflowhub`) used to decide when
 * `main_tech` is shown as a WorkflowHub workflow class.
 */
class m261008_140000_rename_main_tech_and_add_source_to_software_metadata extends Migration {
    public function safeUp() {
        $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);

        if ($table === null) {
            return;
        }

        if (isset($table->columns['main-tech']) && ! isset($table->columns['main_tech'])) {
            $this->renameColumn('{{%software_metadata}}', 'main-tech', 'main_tech');
            $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);
        }

        if (! isset($table->columns['source'])) {
            $this->addColumn(
                '{{%software_metadata}}',
                'source',
                "ENUM('zenodo','workflowhub') NULL DEFAULT NULL"
            );
        }
    }

    public function safeDown() {
        $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);

        if ($table === null) {
            return;
        }

        if (isset($table->columns['source'])) {
            $this->dropColumn('{{%software_metadata}}', 'source');
        }

        if (isset($table->columns['main_tech']) && ! isset($table->columns['main-tech'])) {
            $this->renameColumn('{{%software_metadata}}', 'main_tech', 'main-tech');
        }
    }
}
