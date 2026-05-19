<?php

use yii\db\Migration;

/**
 * Merges templates.visible into listing (approved_at). Category visible is unchanged.
 */
class m260522_120000_merge_template_visible_into_listed extends Migration {
    public function safeUp() {
        $table = '{{%templates}}';

        if ($this->db->getTableSchema($table)->getColumn('visible') === null) {
            return;
        }

        $this->update($table, [
            'approved_at' => date('Y-m-d H:i:s'),
        ], [
            'and',
            ['visible' => 1],
            ['approved_at' => null],
        ]);

        $this->dropColumn($table, 'visible');
    }

    public function safeDown() {
        $table = '{{%templates}}';

        $this->addColumn(
            $table,
            'visible',
            $this->boolean()->notNull()->defaultValue(false)->after('language')
        );

        $this->update($table, ['visible' => 1], ['not', ['approved_at' => null]]);
    }
}
