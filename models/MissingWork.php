<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * A work of a researcher's ORCID profile that could not be mapped to a BIP! entry.
 *
 * @property int $id
 * @property int $researcher_id
 * @property int $put_code
 * @property string|null $title
 * @property string|null $type
 * @property string|null $journal_title
 * @property int|null $year
 * @property int|null $intid_fwd
 * @property string $created_at
 * @property string $updated_at
 */
class MissingWork extends ActiveRecord {
    public static function tableName() {
        return '{{%missing_works}}';
    }

    public function getResearcher() {
        return $this->hasOne(Researcher::class, ['id' => 'researcher_id']);
    }

    /**
     * Pushes the given missing ORCID works into the table for a researcher.
     * A work is identified by its put-code: new works are inserted, existing
     * ones are updated only if their metadata changed.
     *
     * @param int $researcher_id
     * @param array $works ORCID works (keys: put_code, title, type, journal, year)
     */
    public static function sync($researcher_id, array $works) {
        $put_codes = [];

        foreach ($works as $work) {
            if (! isset($work['put_code'])) {
                continue;
            }
            $put_codes[] = (int) $work['put_code'];
        }

        if (empty($put_codes)) {
            return;
        }

        $existing = self::find()
            ->where(['researcher_id' => $researcher_id, 'put_code' => $put_codes])
            ->indexBy('put_code')
            ->all();

        foreach ($works as $work) {
            if (! isset($work['put_code'])) {
                continue;
            }

            $attributes = [
                'title' => $work['title'] ?? null,
                'type' => $work['type'] ?? null,
                'journal_title' => $work['journal'] ?? null,
                'year' => isset($work['year']) && is_numeric($work['year']) ? (int) $work['year'] : null,
            ];

            $put_code = (int) $work['put_code'];

            if (isset($existing[$put_code])) {
                $record = $existing[$put_code];
                $record->setAttributes($attributes, false);

                if ($record->getDirtyAttributes()) {
                    $record->updated_at = date('Y-m-d H:i:s');
                    $record->save(false);
                }
            } else {
                $record = new self();
                $record->researcher_id = $researcher_id;
                $record->put_code = $put_code;
                $record->setAttributes($attributes, false);
                $record->save(false);
            }
        }
    }

    /**
     * For each non-hidden missing work that is not yet linked, looks for a pmc_paper
     * with the same title and year whose authors list contains the researcher's last
     * name, and stores its internal_id in intid_fwd.
     *
     * @param int $researcher_id
     * @param string|null $researcher_name full name of the researcher (last name = last word)
     */
    public static function linkToPapers($researcher_id, $researcher_name) {
        $parts = preg_split('/\s+/', trim((string) $researcher_name), -1, PREG_SPLIT_NO_EMPTY);

        if (empty($parts)) {
            return;
        }

        $last_name = end($parts);

        $records = self::find()
            ->where(['researcher_id' => $researcher_id, 'is_hidden' => 0, 'intid_fwd' => null])
            ->all();

        foreach ($records as $record) {
            $title = trim((string) $record->title);

            if ($title === '' || empty($record->year)) {
                continue;
            }

            try {
                // Use Solr index for fast title and author matching
                $query = \Yii::$app->solr->createSelect();
                $helper = $query->getHelper();

                $q = 'title:' . $helper->escapePhrase($title) . ' AND authors:' . $helper->escapePhrase($last_name);
                $query->setQuery($q);

                // filter by year
                $query->createFilterQuery('year_filter')->setQuery('year:' . (int) $record->year);

                // return internal_id and year
                $query->setFields(['internal_id', 'year']);
                $query->setRows(1);

                $result = \Yii::$app->solr->select($query);
                $response = $result->getData()['response'];

                $is_year_mismatch = 0;
                $matched_internal_id = null;

                if (!empty($response['docs'])) {
                    $matched_internal_id = $response['docs'][0]['internal_id'];
                } else {
                    // Try without year filter
                    $query->removeFilterQuery('year_filter');
                    $result = \Yii::$app->solr->select($query);
                    $response = $result->getData()['response'];
                    
                    if (!empty($response['docs'])) {
                        $solr_year = isset($response['docs'][0]['year']) ? (int) $response['docs'][0]['year'] : 0;
                        if ($solr_year > 0 && abs($solr_year - (int) $record->year) <= 1) {
                            $matched_internal_id = $response['docs'][0]['internal_id'];
                            $is_year_mismatch = 1;
                        }
                    }
                }

                if ($matched_internal_id !== null) {
                    // only the forward id is written; other fields and updated_at stay untouched
                    $record->intid_fwd = (int) $matched_internal_id;
                    $record->is_year_mismatch = $is_year_mismatch;
                    $record->save(false, ['intid_fwd', 'is_year_mismatch']);
                }
            } catch (\Exception $e) {
                // Skip on Solr error and continue with the next record
                continue;
            }
        }
    }

    /**
     * Deletes the records of a researcher whose put-code is not among the
     * put-codes currently present in the researcher's ORCID profile.
     *
     * @param int $researcher_id
     * @param int[] $current_put_codes all put-codes found in the current ORCID response
     *
     * @return int number of deleted records
     */
    public static function deleteRemoved($researcher_id, array $current_put_codes) {
        $condition = ['and', ['researcher_id' => $researcher_id]];

        if (! empty($current_put_codes)) {
            $condition[] = ['not in', 'put_code', array_map('intval', $current_put_codes)];
        }

        return self::deleteAll($condition);
    }

    /**
     * Returns the missing works of a researcher currently listed in the ORCID
     * profile (as arrays), most recent first.
     *
     * @param int $researcher_id
     * @param array|null $put_codes if given, restricts the result to these put-codes
     *
     * @return array
     */
    public static function findForResearcher($researcher_id, $put_codes = null) {
        $query = self::find()->where(['researcher_id' => $researcher_id]);

        if ($put_codes !== null) {
            if (empty($put_codes)) {
                return [];
            }
            $query->andWhere(['put_code' => $put_codes]);
        }

        return $query->orderBy(['year' => SORT_DESC, 'title' => SORT_ASC])->asArray()->all();
    }
}
