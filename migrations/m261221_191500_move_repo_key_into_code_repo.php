<?php

use yii\db\Migration;

/**
 * Moves the canonical repository key into software_metadata.code_repo and drops repo_key.
 * Rows whose repo_key is empty keep their current code_repo value.
 */
class m261221_191500_move_repo_key_into_code_repo extends Migration {
    public function up() {
        $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);

        if ($table === null) {
            return;
        }

        $this->dropRepoKeyTriggers();

        if (isset($table->columns['repo_key'])) {
            $this->copyRepoKeysIntoCodeRepo();

            if ($this->indexExists('idx_software_metadata_repo_key')) {
                $this->dropIndex('idx_software_metadata_repo_key', '{{%software_metadata}}');
            }

            $this->dropColumn('{{%software_metadata}}', 'repo_key');
        }

        if (! $this->indexExists('idx_software_metadata_code_repo')) {
            $this->execute('CREATE INDEX idx_software_metadata_code_repo ON {{%software_metadata}} (code_repo(512))');
        }

        $this->createCodeRepoTriggers();
    }

    public function down() {
        $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);

        if ($table === null) {
            return;
        }

        $this->dropCodeRepoTriggers();

        if ($this->indexExists('idx_software_metadata_code_repo')) {
            $this->dropIndex('idx_software_metadata_code_repo', '{{%software_metadata}}');
        }

        if (! isset($table->columns['repo_key'])) {
            $this->addColumn('{{%software_metadata}}', 'repo_key', $this->string(512)->null()->defaultValue(null));
        }

        // Original code_repo URLs are not restored. The canonical value now stored
        // in code_repo is copied back into repo_key.
        $this->execute('UPDATE {{%software_metadata}} SET repo_key = LEFT(code_repo, 512) WHERE code_repo IS NOT NULL AND code_repo <> \'\'');

        if (! $this->indexExists('idx_software_metadata_repo_key')) {
            $this->createIndex('idx_software_metadata_repo_key', '{{%software_metadata}}', 'repo_key');
        }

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

    private function copyRepoKeysIntoCodeRepo() {
        $maxId = (int) $this->db->createCommand('SELECT MAX(id) FROM {{%software_metadata}}')->queryScalar();
        $batch = 20000;

        for ($start = 0; $start < $maxId; $start += $batch) {
            $this->db->createCommand(
                'UPDATE {{%software_metadata}}
                 SET code_repo = repo_key
                 WHERE id > :start AND id <= :end
                   AND repo_key IS NOT NULL
                   AND repo_key <> \'\'',
                [
                    ':start' => $start,
                    ':end' => $start + $batch,
                ]
            )->execute();
        }
    }

    private function createCodeRepoTriggers() {
        $this->dropCodeRepoTriggers();
        $expression = $this->canonicalRepoSql('NEW.code_repo');

        $this->execute("
            CREATE TRIGGER software_metadata_code_repo_bi
            BEFORE INSERT ON software_metadata
            FOR EACH ROW
            SET NEW.code_repo = COALESCE({$expression}, NEW.code_repo)
        ");

        $this->execute("
            CREATE TRIGGER software_metadata_code_repo_bu
            BEFORE UPDATE ON software_metadata
            FOR EACH ROW
            SET NEW.code_repo = IF(
                NEW.code_repo <=> OLD.code_repo,
                NEW.code_repo,
                COALESCE({$expression}, NEW.code_repo)
            )
        ");
    }

    private function dropRepoKeyTriggers() {
        $this->execute('DROP TRIGGER IF EXISTS software_metadata_repo_key_bi');
        $this->execute('DROP TRIGGER IF EXISTS software_metadata_repo_key_bu');
    }

    private function dropCodeRepoTriggers() {
        $this->execute('DROP TRIGGER IF EXISTS software_metadata_code_repo_bi');
        $this->execute('DROP TRIGGER IF EXISTS software_metadata_code_repo_bu');
    }

    /**
     * Canonical repository URL, or NULL when the value is not a repository.
     */
    private function canonicalRepoSql($column) {
        $trimmed = "TRIM({$column})";
        $withScheme = "CASE
            WHEN {$trimmed} REGEXP '^git@[^:]+:.+' THEN CONCAT('https://', SUBSTRING_INDEX(SUBSTRING({$trimmed}, 5), ':', 1), '/', SUBSTRING_INDEX({$trimmed}, ':', -1))
            WHEN {$trimmed} REGEXP '^(github\\\\.com|gitlab\\\\.com|bitbucket\\\\.org|codeberg\\\\.org)/' THEN CONCAT('https://', {$trimmed})
            ELSE {$trimmed}
        END";
        $normalized = "TRIM(TRAILING '/' FROM REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(LOWER(TRIM(TRAILING '/' FROM REGEXP_REPLACE(REGEXP_REPLACE({$withScheme}, '[?#].*$', ''), '\\\\.git$', ''))), '^http://', 'https://'), '^https://www\\\\.', 'https://'), '/(?:-/)?(tree|blob|raw|commit|commits|releases|tags|archive|src)/.*$', ''), '/+$', ''))";

        return "CASE
            WHEN {$normalized} REGEXP '^https://([^/]+)/([^/]+)/([^/]+)'
             AND LOWER(SUBSTRING_INDEX(SUBSTRING({$normalized}, 9), '/', 1)) NOT IN ('doi.org', 'dx.doi.org', 'zenodo.org', 'orcid.org', 'hdl.handle.net', 'pubmed.ncbi.nlm.nih.gov', 'www.ncbi.nlm.nih.gov', 'apicuron.org')
            THEN {$normalized}
            ELSE NULL
        END";
    }

    /**
     * Previous repo_key expression, used only when rolling this migration back.
     */
    private function repoKeySql($column) {
        return "NULLIF(LOWER(TRIM(TRAILING '/' FROM REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(TRIM({$column}), '[?#].*$', ''), '\\\\.git$', ''), '/(tree|blob|raw|commit|commits|releases|tags|archive|src)/.*$', ''))), '')";
    }

    private function indexExists($name) {
        $indexes = $this->db->schema->getTableIndexes('{{%software_metadata}}', true);

        foreach ($indexes as $index) {
            if ($index->name === $name) {
                return true;
            }
        }

        return false;
    }
}
