<?php

namespace app\models;

class ResponsibleAcadAge extends \yii\db\ActiveRecord {
    public const DESCRIPTIONS = [
        'Parental Leave',
        'Long-term Illness',
        'Career Change',
        'National Service',
        'Other',
        'I do not want to determine',
    ];

    public static function tableName() {
        return 'responsible_acad_age';
    }

    public function rules() {
        return [
            [['orcid', 'start_date', 'end_date', 'description'], 'required'],
            [['id'], 'integer'],
            [['orcid'], 'string'],
            [['description'], 'in', 'range' => self::DESCRIPTIONS],
            [['start_date', 'end_date'], 'date', 'format' => 'yyyy-MM-dd'],
        ];
    }

    public function attributeLabels() {
        return [
            'id' => 'Rag ID',
            'orcid' => 'Orcid',
            'start_date' => 'Start Date',
            'end_date' => 'End Date',
            'description' => 'Description',
        ];
    }

    public static function updateRag($user_orcid, $from_date, $to_date, $description) {
        $found = self::find()->where(['orcid' => $user_orcid, 'start_date' => $from_date, 'end_date' => $to_date])->exists();
        $saved_row = [];

        if (! $found) {
            $new_rag = new self();
            $new_rag->orcid = $user_orcid;
            $new_rag->start_date = $from_date;
            $new_rag->end_date = $to_date;
            $new_rag->description = $description;

            if (! $new_rag->save()) {
                return [
                    'found' => false,
                    'saved_row' => [],
                    'errors' => $new_rag->getErrors(),
                ];
            }

            $saved_row = [
                'id' => $new_rag->id,
                'from_date' => $new_rag->start_date,
                'to_date' => $new_rag->end_date,
                'description' => $new_rag->description,
            ];
        }

        return [
            'found' => $found,
            'saved_row' => $saved_row,
        ];
    }

    public static function removeRag($rag_id) {
        $old_rag = self::find()->where(['id' => $rag_id])->one();

        if ($old_rag) {
            $old_rag->delete();
        }
    }

    public static function get_responsible_academic_age_data($user_orcid) {
        $rag_data = (new \yii\db\Query())
            ->select('*')
            ->from('responsible_acad_age')
            ->where(['orcid' => $user_orcid])
            ->all();

        return $rag_data;
    }
}
