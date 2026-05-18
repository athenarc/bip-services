<?php

use yii\db\Migration;

/**
 * Replaces is_admin with role: superadmin, admin, user.
 * Existing admins (is_admin = 1) become superadmin.
 */
class m260518_120000_add_role_column_to_users_table extends Migration {
    public function safeUp() {
        $this->addColumn(
            '{{%users}}',
            'role',
            $this->string(20)->notNull()->defaultValue('user')->after('auth_token')
        );

        $this->update('{{%users}}', ['role' => 'superadmin'], ['is_admin' => 1]);

        $this->dropColumn('{{%users}}', 'is_admin');
    }

    public function safeDown() {
        $this->addColumn(
            '{{%users}}',
            'is_admin',
            $this->tinyInteger(1)->defaultValue(0)->after('auth_token')
        );

        $this->update('{{%users}}', ['is_admin' => 1], ['role' => 'superadmin']);

        $this->dropColumn('{{%users}}', 'role');
    }
}
