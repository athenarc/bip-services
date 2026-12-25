<?php

use app\components\LogoSvg;
use yii\db\Migration;

/**
 * Versions of the BIP! logo (main logo and special editions) and the periods they were displayed.
 * Only adds tables, so installations running older code on the same database are not affected.
 * The initial periods come from the git history and can be corrected in Admin > Logos.
 */
class m261225_120000_create_logo_versions_tables extends Migration {
    public function safeUp() {
        $options = $this->db->driverName === 'mysql'
            ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB'
            : null;

        $this->createTable('{{%logo_versions}}', [
            'id' => $this->primaryKey(),
            'type' => $this->string(16)->notNull(),
            'name' => $this->string(255)->notNull(),
            'description' => $this->text(),
            'tooltip' => $this->string(255),
            'link_url' => $this->string(255),
            'svg' => 'mediumtext NOT NULL',
            'is_public' => $this->boolean()->notNull()->defaultValue(1),
            'created_by_user_id' => $this->integer(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime()->notNull(),
        ], $options);

        $this->createTable('{{%logo_version_periods}}', [
            'id' => $this->primaryKey(),
            'logo_version_id' => $this->integer()->notNull(),
            'starts_at' => $this->dateTime()->notNull(),
            'ends_at' => $this->dateTime(),
            'created_by_user_id' => $this->integer(),
            'FOREIGN KEY ([[logo_version_id]]) REFERENCES {{%logo_versions}} ([[id]]) ON DELETE CASCADE',
        ], $options);
        $this->createIndex('idx_logo_version_periods_starts_at', '{{%logo_version_periods}}', 'starts_at');

        $this->addLogo('main', 'Minimal logo', null, null, 'resources/logos/regular.svg', '2022-11-18', null);
        $this->addLogo('special', 'Christmas 2025', null, null, 'web/img/bip-minimal-xmas.png', '2025-12-11', '2026-01-12');
        $this->addLogo(
            'special',
            '10 years of BIP! Services (static)',
            'Celebrating 10 years of BIP! Services',
            '/blog/1',
            'web/img/bip-minimal-10-years.png',
            '2026-04-15',
            '2026-08-26'
        );
        $this->addLogo(
            'special',
            '10 years of BIP! Services',
            'Celebrating 10 years of BIP! Services',
            '/blog/1',
            'resources/logos/10-years.svg',
            '2026-08-26',
            null
        );
    }

    public function safeDown() {
        $this->dropTable('{{%logo_version_periods}}');
        $this->dropTable('{{%logo_versions}}');
    }

    private function addLogo($type, $name, $tooltip, $link, $file, $start, $end) {
        $now = date('Y-m-d H:i:s');
        $this->insert('{{%logo_versions}}', [
            'type' => $type,
            'name' => $name,
            'tooltip' => $tooltip,
            'link_url' => $link,
            'svg' => LogoSvg::fromFile(dirname(__DIR__) . '/' . $file),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->insert('{{%logo_version_periods}}', [
            'logo_version_id' => $this->db->getLastInsertID(),
            'starts_at' => $start . ' 00:00:00',
            'ends_at' => $end === null ? null : $end . ' 00:00:00',
        ]);
    }
}
