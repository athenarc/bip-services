<?php

use app\models\Article;
use yii\db\Migration;

/**
 * Stores a canonical repository key on software_metadata so Scholar can match
 * ORCID software works by code repository URL.
 */
class m261221_183500_add_repo_key_to_software_metadata extends Migration {
    public function up() {
        $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);

        if ($table === null) {
            return;
        }

        if (! isset($table->columns['repo_key'])) {
            $this->addColumn('{{%software_metadata}}', 'repo_key', $this->string(512)->null()->defaultValue(null));
        }

        $this->backfillRepoKeys();

        if (! $this->indexExists('idx_software_metadata_repo_key')) {
            $this->createIndex('idx_software_metadata_repo_key', '{{%software_metadata}}', 'repo_key');
        }
    }

    public function down() {
        if ($this->indexExists('idx_software_metadata_repo_key')) {
            $this->dropIndex('idx_software_metadata_repo_key', '{{%software_metadata}}');
        }

        $table = $this->db->schema->getTableSchema('{{%software_metadata}}', true);

        if ($table !== null && isset($table->columns['repo_key'])) {
            $this->dropColumn('{{%software_metadata}}', 'repo_key');
        }
    }

    private function backfillRepoKeys() {
        $lastId = 0;

        while (true) {
            $rows = (new \yii\db\Query())
                ->select(['id', 'code_repo', 'repo_key'])
                ->from('{{%software_metadata}}')
                ->where(['>', 'id', $lastId])
                ->orderBy(['id' => SORT_ASC])
                ->limit(500)
                ->all();

            if (empty($rows)) {
                break;
            }

            $keysById = [];

            foreach ($rows as $row) {
                $lastId = (int) $row['id'];

                if (! empty($row['repo_key'])) {
                    continue;
                }

                $repoKey = Article::repositoryMatchKey($row['code_repo'] ?? null);

                if ($repoKey === null) {
                    continue;
                }

                $keysById[$lastId] = $repoKey;
            }

            if (empty($keysById)) {
                continue;
            }

            $sql = 'UPDATE software_metadata SET repo_key = CASE id';
            $params = [];
            $i = 0;

            foreach ($keysById as $id => $repoKey) {
                $sql .= " WHEN {$id} THEN :k{$i}";
                $params[":k{$i}"] = $repoKey;
                $i++;
            }

            $sql .= ' END WHERE id IN (' . implode(',', array_keys($keysById)) . ')';
            $this->db->createCommand($sql, $params)->execute();
        }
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
