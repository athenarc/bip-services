<?php

namespace app\models;

/**
 * Membership of a paper in a reading list.
 *
 * @property int $id
 * @property int $reading_list_id
 * @property int $paper_id
 * @property string $added_at
 * @property int $position
 */
class ReadingListPaper extends \yii\db\ActiveRecord {
    public static function tableName() {
        return 'reading_list_papers';
    }

    public function rules() {
        return [
            [['reading_list_id', 'paper_id'], 'required'],
            [['reading_list_id', 'paper_id', 'position'], 'integer'],
            [['added_at'], 'safe'],
            [['reading_list_id', 'paper_id'], 'unique', 'targetAttribute' => ['reading_list_id', 'paper_id']],
        ];
    }

    public function getReadingList() {
        return $this->hasOne(ReadingList::class, ['id' => 'reading_list_id']);
    }

    public static function addPaper(int $readingListId, int $paperId) {
        $existing = self::findOne([
            'reading_list_id' => $readingListId,
            'paper_id' => $paperId,
        ]);
        if ($existing) {
            return $existing;
        }

        $maxPosition = (int) self::find()
            ->where(['reading_list_id' => $readingListId])
            ->max('position');

        $row = new self();
        $row->reading_list_id = $readingListId;
        $row->paper_id = $paperId;
        $row->position = $maxPosition + 1;
        $row->save(false);

        return $row;
    }

    /**
     * Bulk-add papers to a list (skips IDs already present). Positions start after existing max.
     *
     * @param int[] $paperIds
     */
    public static function addPapers(int $readingListId, array $paperIds) {
        $paperIds = array_values(array_unique(array_filter(array_map('intval', $paperIds))));
        if (empty($paperIds)) {
            return;
        }

        $existing = array_map('intval', (new \yii\db\Query())
            ->select('paper_id')
            ->from(self::tableName())
            ->where(['reading_list_id' => $readingListId, 'paper_id' => $paperIds])
            ->column());
        $existingMap = array_fill_keys($existing, true);
        $toAdd = [];
        foreach ($paperIds as $pid) {
            if (! isset($existingMap[$pid])) {
                $toAdd[] = $pid;
            }
        }
        if (empty($toAdd)) {
            return;
        }

        $position = (int) self::find()
            ->where(['reading_list_id' => $readingListId])
            ->max('position');
        $now = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($toAdd as $pid) {
            $position++;
            $rows[] = [$readingListId, $pid, $now, $position];
        }

        \Yii::$app->db->createCommand()->batchInsert(
            self::tableName(),
            ['reading_list_id', 'paper_id', 'added_at', 'position'],
            $rows
        )->execute();
    }

    public static function removePaper(int $readingListId, int $paperId) {
        return self::deleteAll([
            'reading_list_id' => $readingListId,
            'paper_id' => $paperId,
        ]);
    }

    /**
     * @return int[] reading list ids that contain the paper and belong to $userId
     */
    public static function listIdsForPaperOwnedBy(int $paperId, int $userId) {
        return array_map('intval', (new \yii\db\Query())
            ->select('rlp.reading_list_id')
            ->from(['rlp' => self::tableName()])
            ->innerJoin(['rl' => 'reading_lists'], 'rl.id = rlp.reading_list_id')
            ->where(['rlp.paper_id' => $paperId, 'rl.user_id' => $userId])
            ->column());
    }

    /**
     * Update positions of papers in a reading list according to the given ordered array of paper IDs.
     *
     * @param int $readingListId
     * @param int[] $paperIds
     * @return bool
     */
    public static function updateOrder(int $readingListId, array $paperIds) {
        $paperIds = array_values(array_unique(array_filter(
            array_map('intval', $paperIds),
            static function ($pid) {
                return $pid > 0;
            }
        )));
        if (empty($paperIds)) {
            return false;
        }

        $db = \Yii::$app->db;
        $table = $db->quoteTableName(self::tableName());
        $positionCol = $db->quoteColumnName('position');
        $paperIdCol = $db->quoteColumnName('paper_id');
        $readingListIdCol = $db->quoteColumnName('reading_list_id');

        $params = [':reading_list_id' => $readingListId];
        $caseParts = [];
        $inParts = [];
        foreach ($paperIds as $i => $pid) {
            $pidParam = ':pid' . $i;
            $posParam = ':pos' . $i;
            $caseParts[] = "WHEN {$pidParam} THEN {$posParam}";
            $inParts[] = $pidParam;
            $params[$pidParam] = $pid;
            $params[$posParam] = $i + 1;
        }

        $sql = "UPDATE {$table}
            SET {$positionCol} = CASE {$paperIdCol}
                " . implode(' ', $caseParts) . "
            END
            WHERE {$readingListIdCol} = :reading_list_id
              AND {$paperIdCol} IN (" . implode(', ', $inParts) . ')';

        $db->createCommand($sql, $params)->execute();

        return true;
    }
}

