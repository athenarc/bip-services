<?php

namespace app\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use yii\db\Query;
use yii\helpers\Html;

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

    /** @var string|null ORCID for Scholar profile link */
    public $scholar_orcid;

    /** @var int|string|null */
    public $bookmarks_count;

    /** @var int|string|null */
    public $lists_created;

    /** @var int|string|null */
    public $lists_saved;

    public function rules() {
        return [
            [['id'], 'integer'],
            [['username', 'email', 'role', 'scholar_is_public'], 'safe'],
            [
                'scholar_is_public',
                'in',
                'range' => ['public', 'private', 'none'],
                'skipOnEmpty' => true,
            ],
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
                'scholar_orcid' => (new Query())
                    ->select(['r.orcid'])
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

        $this->applyScholarProfileFilter($query);

        return $dataProvider;
    }

    /**
     * Scholar profile status for grid display (HTML when public).
     */
    public function getScholarProfileLabelHtml(): string {
        if ($this->scholar_is_public === null || $this->scholar_is_public === '') {
            return '—';
        }

        if ((int) $this->scholar_is_public !== 1) {
            return 'private';
        }

        $label = 'public';
        $orcid = trim((string) ($this->scholar_orcid ?? ''));

        if ($orcid === '') {
            return $label;
        }

        return $label . ' '
            . Html::a(
                '<i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>',
                ['/scholar/profile', 'orcid' => $orcid],
                [
                    'class' => 'main-green',
                    'title' => 'Open public BIP! Scholar profile',
                    'target' => '_blank',
                    'rel' => 'noopener noreferrer',
                    'encode' => false,
                ]
            );
    }

    /**
     * Filter users by Scholar profile status: public, private, or none.
     */
    private function applyScholarProfileFilter(Query $query): void {
        $filter = (string) $this->scholar_is_public;

        if ($filter === '') {
            return;
        }

        $researcherExists = (new Query())
            ->from(['r' => Researcher::tableName()])
            ->where('r.user_id = u.id');

        if ($filter === 'none') {
            $query->andWhere(['not exists', $researcherExists]);

            return;
        }

        if ($filter === 'public') {
            $query->andWhere(['exists', (clone $researcherExists)->andWhere(['r.is_public' => 1])]);

            return;
        }

        if ($filter === 'private') {
            $query->andWhere([
                'exists',
                (clone $researcherExists)->andWhere(['or', ['r.is_public' => 0], ['r.is_public' => null]]),
            ]);
        }
    }

    private function countSubquery(string $table, string $alias, string $where): Query {
        return (new Query())
            ->select(new Expression('COUNT(*)'))
            ->from([$alias => $table])
            ->where(new Expression($where));
    }
}
