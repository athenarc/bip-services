<?php

use yii\db\Migration;

/**
 * Deletes software_metadata rows that match on every column except id.
 * The lowest id in each identical group is kept.
 */
class m261221_192000_drop_duplicate_software_metadata extends Migration {
    public function up() {
        $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);

        if ($table === null) {
            return;
        }

        $this->execute('
            DELETE sm
            FROM {{%software_metadata}} sm
            INNER JOIN (
                SELECT
                    paper_id,
                    code_repo,
                    version,
                    license,
                    doi,
                    main_tech,
                    source,
                    indirect_cc,
                    MIN(id) AS keep_id
                FROM {{%software_metadata}}
                GROUP BY paper_id, code_repo, version, license, doi, main_tech, source, indirect_cc
                HAVING COUNT(*) > 1
            ) duplicates
                ON sm.paper_id <=> duplicates.paper_id
                AND sm.code_repo <=> duplicates.code_repo
                AND sm.version <=> duplicates.version
                AND sm.license <=> duplicates.license
                AND sm.doi <=> duplicates.doi
                AND sm.main_tech <=> duplicates.main_tech
                AND sm.source <=> duplicates.source
                AND sm.indirect_cc <=> duplicates.indirect_cc
                AND sm.id <> duplicates.keep_id
        ');
    }

    public function down() {
        echo "m261221_192000_drop_duplicate_software_metadata cannot restore deleted rows.\n";
    }
}
