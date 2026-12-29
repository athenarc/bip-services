<?php

use app\components\LogoSvg;
use yii\db\Migration;

/**
 * Adds the creator of each logo version, and the main logo versions before the minimal one.
 * Only extends the logo tables, which are not used by installations running older code.
 */
class m261225_150000_add_creator_and_main_logo_history extends Migration {
    private const DESIGNER = 'Designed by Thanasis Vergoulis.';
    private const INTERACTIVE = 'Designed by Thanasis Vergoulis. Physics and code implemented by Claude, '
        . 'based on the static images created by Thanasis Vergoulis.';

    /** name, package, displayed from, displayed until */
    private const MAIN_LOGOS = [
        // The exact launch date in 2016 is not known.
        ['Version 1', 'main-v1.svg', '2016-01-01', '2019-10-07'],
        ['Version 2', 'main-v2.svg', '2019-10-07', '2021-08-04'],
        ['Version 3', 'main-v3.svg', '2021-08-04', '2022-11-18'],
    ];

    public function safeUp() {
        $this->addColumn('{{%logo_versions}}', 'creator', $this->string(500));
        $this->update('{{%logo_versions}}', ['creator' => self::DESIGNER]);
        $this->update(
            '{{%logo_versions}}',
            ['creator' => self::INTERACTIVE],
            ['type' => 'special', 'name' => '10 years of BIP! Services']
        );

        $now = date('Y-m-d H:i:s');

        foreach (self::MAIN_LOGOS as [$name, $package, $start, $end]) {
            $this->insert('{{%logo_versions}}', [
                'type' => 'main',
                'name' => $name,
                'creator' => self::DESIGNER,
                'svg' => LogoSvg::fromFile(dirname(__DIR__) . '/resources/logos/' . $package),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->insert('{{%logo_version_periods}}', [
                'logo_version_id' => $this->db->getLastInsertID(),
                'starts_at' => $start . ' 00:00:00',
                'ends_at' => $end . ' 00:00:00',
            ]);
        }
    }

    public function safeDown() {
        $ids = (new \yii\db\Query())
            ->select('id')
            ->from('{{%logo_versions}}')
            ->where(['type' => 'main', 'name' => array_column(self::MAIN_LOGOS, 0)])
            ->column($this->db);
        $this->delete('{{%logo_version_periods}}', ['logo_version_id' => $ids]);
        $this->delete('{{%logo_versions}}', ['id' => $ids]);
        $this->dropColumn('{{%logo_versions}}', 'creator');
    }
}
