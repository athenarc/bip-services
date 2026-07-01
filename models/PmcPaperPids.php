<?php

namespace app\models;

/**
 * This is the model class for table "{{%pmc_paper_pids}}".
 *
 * @property int $paper_id
 * @property string $openaire_id
 * @property string $doi
 * @property string|null $pid_type
 */
class PmcPaperPids extends \yii\db\ActiveRecord {
    public static function tableName() {
        return '{{%pmc_paper_pids}}';
    }

    public function rules() {
        return [
            [['paper_id', 'openaire_id', 'doi'], 'required'],
            [['paper_id'], 'integer'],
            [['openaire_id'], 'string', 'max' => 60],
            [['doi'], 'string', 'max' => 100],
        ];
    }

    public function attributeLabels() {
        return [
            'paper_id' => 'Paper ID',
            'openaire_id' => 'Openaire ID',
            'doi' => 'Doi',
        ];
    }

    /**
     * Gets the related paper.
     * $pid = PmcPaperPids::find()->where(['doi' => '10.1000/example.doi'])->one();
     * $paper = $pid?->paper;
     * Each pid belongs to one paper.
     * @return \yii\db\ActiveQuery
     */
    public function getPaper() {
        return $this->hasOne(Article::class, ['internal_id' => 'paper_id']);
    }

    /**
     * Fetch all PIDs for the given papers, grouped by paper_id.
     *
     * @param int[] $paperIds
     * @return array<int, array<int, array{scheme: string, value: string}>>
     */
    public static function getGroupedByPaperIds(array $paperIds): array {
        $paperIds = array_values(array_filter(array_map('intval', $paperIds)));

        if (empty($paperIds)) {
            return [];
        }

        $rows = (new \yii\db\Query())
            ->select(['paper_id', 'pid_type', 'doi'])
            ->from(self::tableName())
            ->where(['in', 'paper_id', $paperIds])
            ->all();

        $grouped = [];

        foreach ($rows as $row) {
            $paperId = (int) $row['paper_id'];
            $grouped[$paperId][] = [
                'scheme' => $row['pid_type'],
                'value' => $row['doi'],
            ];
        }

        return $grouped;
    }
}
