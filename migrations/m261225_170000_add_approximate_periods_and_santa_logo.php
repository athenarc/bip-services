<?php

use app\components\LogoSvg;
use yii\db\Migration;

/**
 * Lets the periods of a logo version be marked as approximate, and adds the Christmas logo of 2019
 * and 2020, whose exact dates are not known.
 */
class m261225_170000_add_approximate_periods_and_santa_logo extends Migration {
    private const NAME = 'Christmas 2019 & 2020';

    public function safeUp() {
        $this->addColumn(
            '{{%logo_version_periods}}',
            'is_approximate',
            $this->boolean()->notNull()->defaultValue(0)
        );

        $now = date('Y-m-d H:i:s');
        $this->insert('{{%logo_versions}}', [
            'type' => 'special',
            'name' => self::NAME,
            'creator' => 'Designed by Thanasis Vergoulis.',
            'svg' => LogoSvg::fromFile(dirname(__DIR__) . '/resources/logos/christmas-2019.svg'),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = $this->db->getLastInsertID();

        foreach ([['2019-12-13', '2020-01-10'], ['2020-12-10', '2021-01-10']] as [$start, $end]) {
            $this->insert('{{%logo_version_periods}}', [
                'logo_version_id' => $id,
                'starts_at' => $start . ' 00:00:00',
                'ends_at' => $end . ' 00:00:00',
                'is_approximate' => 1,
            ]);
        }
    }

    public function safeDown() {
        $ids = (new \yii\db\Query())
            ->select('id')
            ->from('{{%logo_versions}}')
            ->where(['type' => 'special', 'name' => self::NAME])
            ->column($this->db);
        $this->delete('{{%logo_version_periods}}', ['logo_version_id' => $ids]);
        $this->delete('{{%logo_versions}}', ['id' => $ids]);
        $this->dropColumn('{{%logo_version_periods}}', 'is_approximate');
    }
}
