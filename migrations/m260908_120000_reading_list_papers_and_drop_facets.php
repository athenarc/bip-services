<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Materialize reading-list membership into reading_list_papers, add default_sort,
 * rename sort_order → nav_order, drop unused composite indexes, drop facets.
 *
 * safeDown cannot restore original facet JSON or reverse membership into filters.
 */
class m260908_120000_reading_list_papers_and_drop_facets extends Migration {
    public function safeUp() {
        $this->createTable('{{%reading_list_papers}}', [
            'id' => $this->primaryKey(),
            'reading_list_id' => $this->integer()->notNull(),
            'paper_id' => $this->integer()->notNull(),
            'added_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'position' => $this->integer()->notNull()->defaultValue(0),
        ]);

        $this->createIndex(
            'ux_reading_list_papers_list_paper',
            '{{%reading_list_papers}}',
            ['reading_list_id', 'paper_id'],
            true
        );
        $this->createIndex('idx_reading_list_papers_paper_id', '{{%reading_list_papers}}', 'paper_id');

        $this->addForeignKey(
            'fk_reading_list_papers_reading_list_id',
            '{{%reading_list_papers}}',
            'reading_list_id',
            '{{%reading_lists}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addColumn('{{%reading_lists}}', 'default_sort', $this->string(32)->null());

        if ($this->indexExists('{{%reading_lists}}', 'idx_reading_lists_user_id_sort_order')) {
            $this->dropIndex('idx_reading_lists_user_id_sort_order', '{{%reading_lists}}');
        }
        $readingListsSchema = $this->db->schema->getTableSchema('{{%reading_lists}}', true);
        if ($readingListsSchema && isset($readingListsSchema->columns['sort_order'])) {
            $this->renameColumn('{{%reading_lists}}', 'sort_order', 'nav_order');
        }

        if ($this->indexExists('{{%saved_reading_lists}}', 'idx_saved_reading_lists_user_id_sort_order')) {
            $this->dropIndex('idx_saved_reading_lists_user_id_sort_order', '{{%saved_reading_lists}}');
        }
        $savedSchema = $this->db->schema->getTableSchema('{{%saved_reading_lists}}', true);
        if ($savedSchema && isset($savedSchema->columns['sort_order'])) {
            $this->renameColumn('{{%saved_reading_lists}}', 'sort_order', 'nav_order');
        }

        $this->backfillReadingListPapers();

        $this->dropColumn('{{%reading_lists}}', 'facets');
    }

    public function safeDown() {
        $this->addColumn('{{%reading_lists}}', 'facets', $this->text()->null());

        $this->dropColumn('{{%reading_lists}}', 'default_sort');

        $this->dropForeignKey('fk_reading_list_papers_reading_list_id', '{{%reading_list_papers}}');
        $this->dropTable('{{%reading_list_papers}}');

        $readingListsSchema = $this->db->schema->getTableSchema('{{%reading_lists}}', true);
        if ($readingListsSchema && isset($readingListsSchema->columns['nav_order'])) {
            $this->renameColumn('{{%reading_lists}}', 'nav_order', 'sort_order');
            $this->createIndex(
                'idx_reading_lists_user_id_sort_order',
                '{{%reading_lists}}',
                ['user_id', 'sort_order']
            );
        }

        $savedSchema = $this->db->schema->getTableSchema('{{%saved_reading_lists}}', true);
        if ($savedSchema && isset($savedSchema->columns['nav_order'])) {
            $this->renameColumn('{{%saved_reading_lists}}', 'nav_order', 'sort_order');
            $this->createIndex(
                'idx_saved_reading_lists_user_id_sort_order',
                '{{%saved_reading_lists}}',
                ['user_id', 'sort_order']
            );
        }
    }

    private function indexExists($table, $indexName) {
        $tableName = $this->db->schema->getRawTableName($table);
        $rows = $this->db->createCommand(
            'SHOW INDEX FROM ' . $this->db->quoteTableName($tableName) . ' WHERE Key_name = :name',
            [':name' => $indexName]
        )->queryAll();

        return ! empty($rows);
    }

    private function backfillReadingListPapers() {
        $validSorts = ['bookmarked', 'year', 'influence', 'popularity', 'impulse', 'citation_count'];

        $lists = (new Query())
            ->select(['id', 'user_id', 'facets'])
            ->from('{{%reading_lists}}')
            ->all($this->db);

        foreach ($lists as $list) {
            $facets = json_decode($list['facets'] ?? '', true);
            if (! is_array($facets)) {
                $facets = [];
            }

            $sort = $facets['sort'] ?? 'year';
            if (! in_array($sort, $validSorts, true)) {
                $sort = 'year';
            }
            $this->update('{{%reading_lists}}', ['default_sort' => $sort], ['id' => $list['id']]);

            $paperIds = $this->paperIdsForFilters((int) $list['user_id'], $facets);
            $position = 1;
            foreach ($paperIds as $paperId) {
                $this->insert('{{%reading_list_papers}}', [
                    'reading_list_id' => (int) $list['id'],
                    'paper_id' => (int) $paperId,
                    'position' => $position,
                ]);
                $position++;
            }
        }
    }

    /**
     * Mirror Readings::get() membership filters (owner library + facet filters).
     *
     * @return int[]
     */
    private function paperIdsForFilters(int $userId, array $facets) {
        $topics = $facets['topics'] ?? null;
        $tags = $facets['tags'] ?? null;
        $rdStatus = $facets['rd_status'] ?? null;
        $accesses = $facets['accesses'] ?? null;
        $types = $facets['types'] ?? null;

        if (is_array($accesses)) {
            $accesses = array_map(function ($r) {
                return ($r === '') ? null : $r;
            }, $accesses);
        }

        $query = (new Query())
            ->select('users_likes.paper_id')
            ->from('users_likes')
            ->where(['users_likes.user_id' => $userId])
            ->andWhere(['users_likes.showit' => true]);

        if (! empty($topics)) {
            $query->innerJoin('concepts_to_papers', 'concepts_to_papers.paper_id = users_likes.paper_id')
                ->andWhere(['concepts_to_papers.concept_id' => $topics]);
        }

        if (! empty($tags)) {
            $query->innerJoin(
                'tags_to_papers',
                'users_likes.paper_id = tags_to_papers.paper_id AND tags_to_papers.user_id = :tag_user',
                [':tag_user' => $userId]
            )->andWhere(['tags_to_papers.tag_id' => $tags]);
        }

        if (! empty($rdStatus)) {
            $query->andWhere(['users_likes.reading_status' => $rdStatus]);
        }

        $needsPmc = ! empty($accesses) || ! empty($types);
        if ($needsPmc) {
            $query->innerJoin('pmc_paper', 'pmc_paper.internal_id = users_likes.paper_id');
            if (! empty($accesses)) {
                $query->andWhere(['pmc_paper.is_oa' => $accesses]);
            }
            if (! empty($types)) {
                $query->andWhere(['pmc_paper.type' => $types]);
            }
        }

        $query->groupBy('users_likes.paper_id')->orderBy(['users_likes.paper_id' => SORT_ASC]);

        return array_map('intval', $query->column($this->db));
    }
}
