<?php

use yii\db\Migration;

/**
 * Stores structured annotation query builder state (mode + path hops) as JSON.
 */
class m261201_120000_add_query_structure_to_spaces_annotations extends Migration {
    public function safeUp() {
        $table = $this->db->schema->getTableSchema('{{%spaces_annotations}}');

        if ($table !== null && ! isset($table->columns['query_structure'])) {
            $this->addColumn(
                '{{%spaces_annotations}}',
                'query_structure',
                $this->text()->null()->after('query')->comment('JSON: builder mode and multi-hop path')
            );
        }
    }

    public function safeDown() {
        $table = $this->db->schema->getTableSchema('{{%spaces_annotations}}');

        if ($table !== null && isset($table->columns['query_structure'])) {
            $this->dropColumn('{{%spaces_annotations}}', 'query_structure');
        }
    }
}
