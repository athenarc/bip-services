<?php

namespace app\models;

class SavedReadingList extends \yii\db\ActiveRecord {
    public static function tableName() {
        return 'saved_reading_lists';
    }

    public function rules() {
        return [
            [['reading_list_id', 'user_id'], 'required'],
            [['reading_list_id', 'user_id', 'nav_order'], 'integer'],
            [['reading_list_id', 'user_id'], 'unique', 'targetAttribute' => ['reading_list_id', 'user_id']],
        ];
    }

    /**
     * @param int[] $reading_list_ids
     * @return array<int, int> reading_list_id => number of other users who saved the list
     */
    public static function countSaversByReadingListIds(array $reading_list_ids, int $owner_user_id) {
        if (empty($reading_list_ids)) {
            return [];
        }

        $rows = (new \yii\db\Query())
            ->select(['reading_list_id', 'COUNT(*) AS save_count'])
            ->from(self::tableName())
            ->where(['reading_list_id' => $reading_list_ids])
            ->andWhere(['<>', 'user_id', $owner_user_id])
            // members of a shared list are reported separately (sharing icon), not as "savers"
            ->andWhere(['not exists', (new \yii\db\Query())
                ->from(['rls' => ReadingListShare::tableName()])
                ->where('rls.reading_list_id = ' . self::tableName() . '.reading_list_id')
                ->andWhere('rls.user_id = ' . self::tableName() . '.user_id')
                ->andWhere(['rls.status' => ReadingListShare::STATUS_ACCEPTED]),
            ])
            ->groupBy('reading_list_id')
            ->all();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['reading_list_id']] = (int) $row['save_count'];
        }

        return $counts;
    }
}
