<?php

use yii\db\Migration;

/**
 * Keeps software_metadata.repo_key in sync when code_repo is inserted or changed.
 */
class m261221_190000_software_metadata_repo_key_triggers extends Migration {
    public function safeUp() {
        $this->dropTriggers();
        $expression = $this->repoKeySql('NEW.code_repo');

        $this->execute("
            CREATE TRIGGER software_metadata_repo_key_bi
            BEFORE INSERT ON software_metadata
            FOR EACH ROW
            SET NEW.repo_key = {$expression}
        ");

        $this->execute("
            CREATE TRIGGER software_metadata_repo_key_bu
            BEFORE UPDATE ON software_metadata
            FOR EACH ROW
            SET NEW.repo_key = {$expression}
        ");
    }

    public function safeDown() {
        $this->dropTriggers();
    }

    private function dropTriggers() {
        $this->execute('DROP TRIGGER IF EXISTS software_metadata_repo_key_bi');
        $this->execute('DROP TRIGGER IF EXISTS software_metadata_repo_key_bu');
    }

    /**
     * SQL equivalent of Article::repositoryMatchKey() for stored code_repo values.
     */
    private function repoKeySql($column) {
        return "NULLIF(LOWER(TRIM(TRAILING '/' FROM REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(TRIM({$column}), '[?#].*$', ''), '\\\\.git$', ''), '/(tree|blob|raw|commit|commits|releases|tags|archive|src)/.*$', ''))), '')";
    }
}
