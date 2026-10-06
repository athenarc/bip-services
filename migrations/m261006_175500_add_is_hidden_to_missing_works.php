<?php

use yii\db\Migration;

/**
 * Adds the `is_hidden` flag to `{{%missing_works}}`.
 * The flag can only be toggled by the researcher the profile belongs to.
 */
class m261006_175500_add_is_hidden_to_missing_works extends Migration {
    public function safeUp() {
        $this->addColumn('{{%missing_works}}', 'is_hidden', $this->boolean()->notNull()->defaultValue(0)->after('intid_fwd'));
    }

    public function safeDown() {
        $this->dropColumn('{{%missing_works}}', 'is_hidden');
    }
}
