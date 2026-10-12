<?php

use yii\db\Migration;

class m261006_183500_add_is_year_mismatch_to_missing_works extends Migration {
    public function safeUp() {
        $this->addColumn('{{%missing_works}}', 'is_year_mismatch', $this->boolean()->notNull()->defaultValue(0));
    }

    public function safeDown() {
        $this->dropColumn('{{%missing_works}}', 'is_year_mismatch');
    }
}
