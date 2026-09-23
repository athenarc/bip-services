<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use yii\db\Query;

/**
 * UserSearch for the admin users list.
 */
class UserSearch extends User {
    /** @var int|string|null */
    public $ai_attempts_today;

    /** @var int|string|null */
    public $ai_attempts_total;

    /** @var int|string|null null when user has no Scholar profile */
    public $scholar_is_public;

    /** @var int|string|null */
    public $bookmarks_count;

    /** @var int|string|null */
    public $lists_created;

    /** @var int|string|null */
    public $lists_saved;

    public function rules() {
        return [
            [['id'], 'integer'],
            [['username', 'email', 'role'], 'safe'],
        ];
    }

    public function scenarios() {
        return Model::scenarios();
    }

    public function attributeLabels() {
        return array_merge(parent::attributeLabels(), [
            'ai_attempts_today' => 'AI today',
            'ai_attempts_total' => 'AI total',
            'scholar_is_public' => 'Scholar profile',
            'bookmarks_count' => 'Bookmarks',
            'lists_created' => 'Lists created',
            'lists_saved' => 'Lists saved',
        ]);
    }

    public function search(array $params): ActiveDataProvider {
        $query = self::find()
            ->alias('u')
            ->select([
                'u.*',
                'ai_attempts_today' => $this->countSubquery(
                    SummaryUsage::tableName(),
                    'su',
                    'su.user_id = u.id AND DATE(su.created_at) = CURDATE()'
                ),
                'ai_attempts_total' => $this->countSubquery(
                    SummaryUsage::tableName(),
                    'su',
                    'su.user_id = u.id'
                ),
                'scholar_is_public' => (new Query())
                    ->select(['r.is_public'])
                    ->from(['r' => Researcher::tableName()])
                    ->where('r.user_id = u.id')
                    ->limit(1),
                'bookmarks_count' => $this->countSubquery(
                    UsersLikes::tableName(),
                    'ul',
                    'ul.user_id = u.id AND ul.showit = 1'
                ),
                'lists_created' => $this->countSubquery(
                    ReadingList::tableName(),
                    'rl',
                    'rl.user_id = u.id'
                ),
                'lists_saved' => $this->countSubquery(
                    SavedReadingList::tableName(),
                    'sr',
                    'sr.user_id = u.id'
                ),
            ]);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
            'sort' => [
                'defaultOrder' => ['registered_at' => SORT_DESC],
                'attributes' => [
                    'id' => [
                        'asc' => ['u.id' => SORT_ASC],
                        'desc' => ['u.id' => SORT_DESC],
                    ],
                    'username' => [
                        'asc' => ['u.username' => SORT_ASC],
                        'desc' => ['u.username' => SORT_DESC],
                    ],
                    'email' => [
                        'asc' => ['u.email' => SORT_ASC],
                        'desc' => ['u.email' => SORT_DESC],
                    ],
                    'role' => [
                        'asc' => ['u.role' => SORT_ASC],
                        'desc' => ['u.role' => SORT_DESC],
                    ],
                    'registered_at' => [
                        'asc' => ['u.registered_at' => SORT_ASC, 'u.id' => SORT_ASC],
                        'desc' => ['u.registered_at' => SORT_DESC, 'u.id' => SORT_DESC],
                    ],
                    'last_visited' => [
                        'asc' => ['u.last_visited' => SORT_ASC],
                        'desc' => ['u.last_visited' => SORT_DESC],
                    ],
                    'ai_attempts_today' => [
                        'asc' => [new Expression('[[ai_attempts_today]] ASC')],
                        'desc' => [new Expression('[[ai_attempts_today]] DESC')],
                    ],
                    'ai_attempts_total' => [
                        'asc' => [new Expression('[[ai_attempts_total]] ASC')],
                        'desc' => [new Expression('[[ai_attempts_total]] DESC')],
                    ],
                    'scholar_is_public' => [
                        'asc' => [new Expression('[[scholar_is_public]] ASC')],
                        'desc' => [new Expression('[[scholar_is_public]] DESC')],
                    ],
                    'bookmarks_count' => [
                        'asc' => [new Expression('[[bookmarks_count]] ASC')],
                        'desc' => [new Expression('[[bookmarks_count]] DESC')],
                    ],
                    'lists_created' => [
                        'asc' => [new Expression('[[lists_created]] ASC')],
                        'desc' => [new Expression('[[lists_created]] DESC')],
                    ],
                    'lists_saved' => [
                        'asc' => [new Expression('[[lists_saved]] ASC')],
                        'desc' => [new Expression('[[lists_saved]] DESC')],
                    ],
                ],
            ],
        ]);

        $this->load($params);

        if (! $this->validate()) {
            return $dataProvider;
        }

        $query->andFilterWhere([
            'u.id' => $this->id,
            'u.role' => $this->role,
        ]);

        $query->andFilterWhere(['like', 'u.username', $this->username])
            ->andFilterWhere(['like', 'u.email', $this->email]);

        return $dataProvider;
    }

    /**
     * Scholar profile status for grid display.
     */
    public function getScholarProfileLabel(): string {
        if ($this->scholar_is_public === null || $this->scholar_is_public === '') {
            return '—';
        }

        return ((int) $this->scholar_is_public === 1) ? 'public' : 'private';
    }

    private function countSubquery(string $table, string $alias, string $where): Query {
        return (new Query())
            ->select(new Expression('COUNT(*)'))
            ->from([$alias => $table])
            ->where(new Expression($where));
    }
}
