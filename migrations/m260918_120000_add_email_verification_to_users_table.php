<?php

use yii\db\Migration;

/**
 * Adds email verification fields to users.
 */
class m260918_120000_add_email_verification_to_users_table extends Migration {
    public function safeUp() {
        $this->addColumn('{{%users}}', 'email_verified_at', $this->dateTime()->null()->after('email'));
        $this->addColumn('{{%users}}', 'email_verify_token', $this->string(255)->null()->after('email_verified_at'));
        $this->addColumn('{{%users}}', 'email_verify_expires', $this->dateTime()->null()->after('email_verify_token'));

        // Grandfather existing accounts as verified
        $this->execute('UPDATE {{%users}} SET email_verified_at = COALESCE(registered_at, NOW()) WHERE email_verified_at IS NULL');
    }

    public function safeDown() {
        $this->dropColumn('{{%users}}', 'email_verify_expires');
        $this->dropColumn('{{%users}}', 'email_verify_token');
        $this->dropColumn('{{%users}}', 'email_verified_at');
    }
}
