<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\Pagination;
use yii\helpers\ArrayHelper;

class Readings extends Model {
    public $user;

    public $indicators;

    public $missing_papers;

    public function __construct($user) {
        parent::__construct();
        $this->user = $user;
    }

    public function get($topics, $tags, $rd_status, $accesses, $types, $sort_field) {
        $impact_fields = Yii::$app->params['impact_fields'];

        if ($sort_field === 'bookmarked') {
            $orderByClause = ['users_likes.bookmarked_at' => SORT_DESC];
        } elseif (isset($impact_fields[$sort_field])) {
            $orderByClause = [$impact_fields[$sort_field] => SORT_DESC];
        } else {
            $orderByClause = ['year' => SORT_DESC];
        }

        $base_query = $this->libraryFilteredPaperIdsQuery($topics, $tags, $rd_status, $accesses, $types);
        $papers_num = (new \yii\db\Query())->from(['t' => $base_query])->count();

        // paginated query to retrieve all paper details
        $pagination = new Pagination([
            'pageSize' => 20,
            'totalCount' => $papers_num,
        ]);

        // fetch details (and order) for paper in current page
        $papers = (new \yii\db\Query())
            ->select('pmc_paper.*, pmc_paper_pids.doi, notes_to_papers.notes, users_likes.reading_status, GROUP_CONCAT(DISTINCT tags.name ORDER BY tags_to_papers.timestamp ASC) AS tags')
            ->from('users_likes')
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = users_likes.paper_id')
            ->innerJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->leftJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id
                AND tags_to_papers.user_id = ' . $this->user->id)
            ->leftJoin('tags', 'tags.id = tags_to_papers.tag_id')
            ->leftJoin('notes_to_papers', 'pmc_paper.internal_id = notes_to_papers.paper_id
                AND notes_to_papers.user_id = ' . $this->user->id)
            ->where(['internal_id' => $base_query])
            ->andWhere(['users_likes.showit' => true])
            ->andWhere(['users_likes.user_id' => $this->user->id])
            ->groupBy('internal_id')
            ->orderBy($orderByClause)
            ->offset($pagination->offset)
            ->limit($pagination->limit)
            ->all();

        $papers = Notes::decryptPapers($papers);

        // get impact scores
        $papers = SearchForm::get_impact_class($papers);
        // get concepts and scores
        $papers = Concepts::getConcepts($papers, 'internal_id');
        // get impact scores per concept
        $papers = SearchForm::get_concepts_impact_class($papers);

        return [
            'pagination' => $pagination,
            'papers' => $papers,
            'papers_num' => $papers_num,
        ];
    }

    /**
     * Paper IDs in My Library matching the current sidebar filters (all pages).
     *
     * @return int[]
     */
    public function getFilteredPaperIds($topics, $tags, $rd_status, $accesses, $types) {
        return array_map('intval', $this->libraryFilteredPaperIdsQuery($topics, $tags, $rd_status, $accesses, $types)->column());
    }

    /**
     * Base query of distinct paper_ids in the user's library after filters.
     * Only papers that still exist in the corpus (pmc_paper + pids) are included,
     * matching what the results list can actually render.
     */
    private function libraryFilteredPaperIdsQuery($topics, $tags, $rd_status, $accesses, $types) {
        $base_query = (new \yii\db\Query())
            ->select('users_likes.paper_id')
            ->from('users_likes')
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = users_likes.paper_id')
            ->innerJoin('pmc_paper_pids', 'pmc_paper_pids.paper_id = users_likes.paper_id')
            ->where(['users_likes.user_id' => $this->user->id])
            ->andWhere(['users_likes.showit' => true]);

        if (! empty($topics)) {
            $base_query->innerJoin('concepts_to_papers', 'concepts_to_papers.paper_id = users_likes.paper_id')
                ->andWhere(['concepts_to_papers.concept_id' => $topics]);
        }

        if (! empty($tags)) {
            $base_query->innerJoin('tags_to_papers', 'users_likes.paper_id = tags_to_papers.paper_id
            AND tags_to_papers.user_id = ' . $this->user->id)
                ->andWhere(['tags_to_papers.tag_id' => $tags]);
        }

        if (! empty($rd_status)) {
            $base_query->andWhere(['users_likes.reading_status' => $rd_status]);
        }

        if (! empty($accesses)) {
            $base_query->andWhere(['pmc_paper.is_oa' => $accesses]);
        }

        if (! empty($types)) {
            $base_query->andWhere(['pmc_paper.type' => $types]);
        }

        return $base_query->groupBy('paper_id');
    }

    /**
     * Papers assigned to a reading list (explicit membership), with optional sidebar filters.
     */
    public function getByReadingList($readingListId, $topics, $tags, $rd_status, $accesses, $types, $sort_field) {
        $impact_fields = Yii::$app->params['impact_fields'];
        $ownerId = (int) $this->user->id;

        if ($sort_field === 'bookmarked') {
            $orderByClause = ['users_likes.bookmarked_at' => SORT_DESC];
        } elseif (isset($impact_fields[$sort_field])) {
            $orderByClause = [$impact_fields[$sort_field] => SORT_DESC];
        } else {
            $orderByClause = ['year' => SORT_DESC];
        }

        $base_query = $this->readingListMembershipQuery($readingListId, $topics, $tags, $rd_status, $accesses, $types);

        $papers_num = (new \yii\db\Query())
            ->from(['t' => $base_query])
            ->count();

        $pagination = new Pagination([
            'pageSize' => 20,
            'totalCount' => $papers_num,
        ]);

        $papers = (new \yii\db\Query())
            ->select('pmc_paper.*, pmc_paper_pids.doi, notes_to_papers.notes, users_likes.reading_status, users_likes.user_id AS liked_by_user_id, GROUP_CONCAT(DISTINCT tags.name ORDER BY tags_to_papers.timestamp ASC) AS tags')
            ->from(['rlp' => 'reading_list_papers'])
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = rlp.paper_id')
            ->innerJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->leftJoin('users_likes', 'users_likes.paper_id = rlp.paper_id AND users_likes.user_id = ' . $ownerId . ' AND users_likes.showit = true')
            ->leftJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id AND tags_to_papers.user_id = ' . $ownerId)
            ->leftJoin('tags', 'tags.id = tags_to_papers.tag_id')
            ->leftJoin('notes_to_papers', 'pmc_paper.internal_id = notes_to_papers.paper_id AND notes_to_papers.user_id = ' . $ownerId)
            ->where(['rlp.paper_id' => $base_query])
            ->andWhere(['rlp.reading_list_id' => $readingListId])
            ->groupBy('pmc_paper.internal_id')
            ->orderBy($orderByClause)
            ->offset($pagination->offset)
            ->limit($pagination->limit)
            ->all();

        $papers = Notes::decryptPapers($papers);

        $papers = SearchForm::get_impact_class($papers);
        $papers = Concepts::getConcepts($papers, 'internal_id');
        $papers = SearchForm::get_concepts_impact_class($papers);

        return [
            'pagination' => $pagination,
            'papers' => $papers,
            'papers_num' => $papers_num,
        ];
    }

    /**
     * Facet counts for papers in a reading list (filters apply within the membership set).
     */
    public function getFacetsByReadingList($readingListId, $topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $ownerId = (int) $this->user->id;

        $topic_facets = $this->listTopicFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field);
        $tag_facets = $this->listTagFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field);
        $rd_status_facets = $this->listReadingStatusFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field);
        $access_facets = $this->listAccessFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field);
        $type_facets = $this->listTypeFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field);

        return [
            'topics' => [
                'options' => ArrayHelper::map($topic_facets, 'id', 'display_name'),
                'counts' => ArrayHelper::map($topic_facets, 'id', 'count'),
            ],
            'tags' => [
                'options' => ArrayHelper::map($tag_facets, 'id', 'name'),
                'counts' => ArrayHelper::map($tag_facets, 'id', 'count'),
            ],
            'rd_status' => [
                'options' => array_map(function ($var) { return Yii::$app->params['reading_fields'][$var]; }, ArrayHelper::map($rd_status_facets, 'reading_status', 'reading_status')),
                'counts' => ArrayHelper::map($rd_status_facets, 'reading_status', 'count'),
            ],
            'accesses' => [
                'options' => array_map(function ($var) { return Yii::$app->params['openness'][$var]; }, ArrayHelper::map($access_facets, 'is_oa', 'is_oa')),
                'counts' => ArrayHelper::map($access_facets, 'is_oa', 'count'),
            ],
            'types' => [
                'options' => array_map(function ($var) { return Yii::$app->params['work_types'][$var]; }, ArrayHelper::map($type_facets, 'type', 'type')),
                'counts' => ArrayHelper::map($type_facets, 'type', 'count'),
            ],
        ];
    }

    private function readingListMembershipQuery($readingListId, $topics, $tags, $rd_status, $accesses, $types, $excludeFacet = null) {
        $ownerId = (int) $this->user->id;

        $base_query = (new \yii\db\Query())
            ->select('rlp.paper_id')
            ->from(['rlp' => 'reading_list_papers'])
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = rlp.paper_id')
            ->innerJoin('pmc_paper_pids', 'pmc_paper_pids.paper_id = rlp.paper_id')
            ->where(['rlp.reading_list_id' => $readingListId]);

        if (! empty($topics) && $excludeFacet !== 'topic') {
            $base_query->innerJoin('concepts_to_papers', 'concepts_to_papers.paper_id = rlp.paper_id')
                ->andWhere(['concepts_to_papers.concept_id' => $topics]);
        }

        if (! empty($tags) && $excludeFacet !== 'tag') {
            $base_query->innerJoin(
                'tags_to_papers',
                'rlp.paper_id = tags_to_papers.paper_id AND tags_to_papers.user_id = :owner_tags',
                [':owner_tags' => $ownerId]
            )->andWhere(['tags_to_papers.tag_id' => $tags]);
        }

        if (! empty($rd_status) && $excludeFacet !== 'rd_status') {
            $base_query->innerJoin(
                'users_likes',
                'users_likes.paper_id = rlp.paper_id AND users_likes.user_id = :owner_rd AND users_likes.showit = true',
                [':owner_rd' => $ownerId]
            )->andWhere(['users_likes.reading_status' => $rd_status]);
        }

        if (! empty($accesses) && $excludeFacet !== 'access') {
            $base_query->andWhere(['pmc_paper.is_oa' => $accesses]);
        }
        if (! empty($types) && $excludeFacet !== 'type') {
            $base_query->andWhere(['pmc_paper.type' => $types]);
        }

        return $base_query->groupBy('rlp.paper_id');
    }

    private function listTopicFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $paperIds = $this->readingListMembershipQuery($readingListId, $topics, $tags, $rd_status, $accesses, $types, strcmp($facet_field, 'topic') ? null : 'topic');

        $query = (new \yii\db\Query())
            ->select('concepts.id, concepts.display_name, COUNT(concepts.id) as count')
            ->from(['rlp' => 'reading_list_papers'])
            ->innerJoin('concepts_to_papers', 'rlp.paper_id = concepts_to_papers.paper_id')
            ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
            ->where(['rlp.reading_list_id' => $readingListId])
            ->andWhere(['rlp.paper_id' => $paperIds]);

        if (! empty($topics) && strcmp($facet_field, 'topic')) {
            $query->andWhere(['concepts.id' => $topics]);
        }

        return $query->groupBy('concepts.id')->orderBy('count DESC')->all();
    }

    private function listTagFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $paperIds = $this->readingListMembershipQuery($readingListId, $topics, $tags, $rd_status, $accesses, $types, strcmp($facet_field, 'tag') ? null : 'tag');

        $query = (new \yii\db\Query())
            ->select('tags.id, tags.name, COUNT(tags.id) as count')
            ->from(['rlp' => 'reading_list_papers'])
            ->innerJoin('tags_to_papers', 'rlp.paper_id = tags_to_papers.paper_id AND tags_to_papers.user_id = ' . $ownerId)
            ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
            ->where(['rlp.reading_list_id' => $readingListId])
            ->andWhere(['rlp.paper_id' => $paperIds]);

        if (! empty($tags) && strcmp($facet_field, 'tag')) {
            $query->andWhere(['tags.id' => $tags]);
        }

        return $query->groupBy('tags.id')->orderBy('count DESC')->all();
    }

    private function listReadingStatusFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $paperIds = $this->readingListMembershipQuery($readingListId, $topics, $tags, $rd_status, $accesses, $types, strcmp($facet_field, 'rd_status') ? null : 'rd_status');

        $query = (new \yii\db\Query())
            ->select('users_likes.reading_status, COUNT(users_likes.reading_status) as count')
            ->from(['rlp' => 'reading_list_papers'])
            ->innerJoin('users_likes', 'users_likes.paper_id = rlp.paper_id AND users_likes.user_id = ' . $ownerId . ' AND users_likes.showit = true')
            ->where(['rlp.reading_list_id' => $readingListId])
            ->andWhere(['rlp.paper_id' => $paperIds]);

        if (! empty($rd_status) && strcmp($facet_field, 'rd_status')) {
            $query->andWhere(['users_likes.reading_status' => $rd_status]);
        }

        return $query->groupBy('users_likes.reading_status')->orderBy('count DESC')->all();
    }

    private function listAccessFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $paperIds = $this->readingListMembershipQuery($readingListId, $topics, $tags, $rd_status, $accesses, $types, strcmp($facet_field, 'access') ? null : 'access');

        $query = (new \yii\db\Query())
            ->select('pmc_paper.is_oa, COUNT(*) as count')
            ->from(['rlp' => 'reading_list_papers'])
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = rlp.paper_id')
            ->where(['rlp.reading_list_id' => $readingListId])
            ->andWhere(['rlp.paper_id' => $paperIds]);

        if (! empty($accesses) && strcmp($facet_field, 'access')) {
            $query->andWhere(['pmc_paper.is_oa' => $accesses]);
        }
        if (! empty($types)) {
            $query->andWhere(['pmc_paper.type' => $types]);
        }

        return $query->groupBy('pmc_paper.is_oa')->orderBy('count DESC')->all();
    }

    private function listTypeFacets($readingListId, $ownerId, $topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $paperIds = $this->readingListMembershipQuery($readingListId, $topics, $tags, $rd_status, $accesses, $types, strcmp($facet_field, 'type') ? null : 'type');

        $query = (new \yii\db\Query())
            ->select('pmc_paper.type, COUNT(*) as count')
            ->from(['rlp' => 'reading_list_papers'])
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = rlp.paper_id')
            ->where(['rlp.reading_list_id' => $readingListId])
            ->andWhere(['rlp.paper_id' => $paperIds]);

        if (! empty($types) && strcmp($facet_field, 'type')) {
            $query->andWhere(['pmc_paper.type' => $types]);
        }
        if (! empty($accesses)) {
            $query->andWhere(['pmc_paper.is_oa' => $accesses]);
        }

        return $query->groupBy('pmc_paper.type')->orderBy('count DESC')->all();
    }

    public function getTopicFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $topics_query = (new \yii\db\Query())
            ->select('concepts.id, concepts.display_name, COUNT(DISTINCT users_likes.paper_id) as count')
            ->from('users_likes')
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = users_likes.paper_id')
            ->innerJoin('pmc_paper_pids', 'pmc_paper_pids.paper_id = users_likes.paper_id')
            ->innerJoin('concepts_to_papers', 'users_likes.paper_id = concepts_to_papers.paper_id')
            ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
            ->where(['users_likes.user_id' => $this->user->id])
            ->andWhere(['users_likes.showit' => true]);

        if (! empty($topics) && strcmp($facet_field, 'topic')) {
            $topics_query->andWhere(['concepts.id' => $topics]);
        }

        if (! empty($rd_status)) {
            $topics_query->andWhere(['reading_status' => $rd_status]);
        }

        if (! empty($tags)) {
            $tags_subquery = (new \yii\db\Query())
                ->select('users_likes.paper_id')
                ->from('users_likes')
                ->innerJoin('tags_to_papers', 'users_likes.paper_id = tags_to_papers.paper_id
                            AND tags_to_papers.user_id = ' . $this->user->id)
                ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
                ->where(['users_likes.user_id' => $this->user->id])
                ->andWhere(['users_likes.showit' => true])
                ->andWhere(['tags.id' => $tags]);

            $topics_query->andWhere(['users_likes.paper_id' => $tags_subquery]);
        }

        if (! empty($accesses)) {
            $topics_query->andWhere(['pmc_paper.is_oa' => $accesses]);
        }

        if (! empty($types)) {
            $topics_query->andWhere(['pmc_paper.type' => $types]);
        }

        return $topics_query->groupBy('concepts.id')->orderBy('count DESC')->all();
    }

    public function getTagFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $tags_query = (new \yii\db\Query())
            ->select('tags.id, tags.name, COUNT(DISTINCT users_likes.paper_id) as count')
            ->from('users_likes')
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = users_likes.paper_id')
            ->innerJoin('pmc_paper_pids', 'pmc_paper_pids.paper_id = users_likes.paper_id')
            ->innerJoin('tags_to_papers', 'users_likes.paper_id = tags_to_papers.paper_id
                    AND tags_to_papers.user_id = ' . $this->user->id)
            ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
            ->where(['users_likes.user_id' => $this->user->id])
            ->andWhere(['users_likes.showit' => true]);

        if (! empty($tags) && strcmp($facet_field, 'tag')) {
            $tags_query->andWhere(['tags.id' => $tags]);
        }

        if (! empty($rd_status)) {
            $tags_query->andWhere(['reading_status' => $rd_status]);
        }

        if (! empty($topics)) {
            $topics_subquery = (new \yii\db\Query())
                ->select('users_likes.paper_id')
                ->from('users_likes')
                ->innerJoin('concepts_to_papers', 'users_likes.paper_id = concepts_to_papers.paper_id')
                ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
                ->where(['users_likes.user_id' => $this->user->id])
                ->andWhere(['users_likes.showit' => true])
                ->andWhere(['concepts.id' => $topics]);

            $tags_query->andWhere(['users_likes.paper_id' => $topics_subquery]);
        }

        if (! empty($accesses)) {
            $tags_query->andWhere(['pmc_paper.is_oa' => $accesses]);
        }

        if (! empty($types)) {
            $tags_query->andWhere(['pmc_paper.type' => $types]);
        }

        return $tags_query->groupBy('tags.id')->orderBy('count DESC')->all();
    }

    public function getReadingStatusFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $rd_status_query = (new \yii\db\Query())
            ->select('reading_status, COUNT(DISTINCT users_likes.paper_id) as count')
            ->from('users_likes')
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = users_likes.paper_id')
            ->innerJoin('pmc_paper_pids', 'pmc_paper_pids.paper_id = users_likes.paper_id')
            ->where(['users_likes.user_id' => $this->user->id])
            ->andWhere(['users_likes.showit' => true]);

        if (! empty($rd_status) && strcmp($facet_field, 'rd_status')) {
            $rd_status_query->andWhere(['reading_status' => $rd_status]);
        }

        if (! empty($topics)) {
            $topics_subquery = (new \yii\db\Query())
                ->select('users_likes.paper_id')
                ->from('users_likes')
                ->innerJoin('concepts_to_papers', 'users_likes.paper_id = concepts_to_papers.paper_id')
                ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
                ->where(['users_likes.user_id' => $this->user->id])
                ->andWhere(['users_likes.showit' => true])
                ->andWhere(['concepts.id' => $topics]);

            $rd_status_query->andWhere(['users_likes.paper_id' => $topics_subquery]);
        }

        if (! empty($tags)) {
            $tags_subquery = (new \yii\db\Query())
                ->select('users_likes.paper_id')
                ->from('users_likes')
                ->innerJoin('tags_to_papers', 'users_likes.paper_id = tags_to_papers.paper_id
                        AND tags_to_papers.user_id = ' . $this->user->id)
                ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
                ->where(['users_likes.user_id' => $this->user->id])
                ->andWhere(['users_likes.showit' => true])
                ->andWhere(['tags.id' => $tags]);

            $rd_status_query->andWhere(['users_likes.paper_id' => $tags_subquery]);
        }

        if (! empty($accesses)) {
            $rd_status_query->andWhere(['pmc_paper.is_oa' => $accesses]);
        }

        if (! empty($types)) {
            $rd_status_query->andWhere(['pmc_paper.type' => $types]);
        }

        return $rd_status_query->groupBy('reading_status')->orderBy('count DESC')->all();
    }

    public function getAccessFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $accesses_query = (new \yii\db\Query())
            ->select('pmc_paper.is_oa, COUNT(DISTINCT users_likes.paper_id) as count')
            ->from('users_likes')
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = users_likes.paper_id')
            ->innerJoin('pmc_paper_pids', 'pmc_paper_pids.paper_id = users_likes.paper_id')
            ->where(['users_likes.user_id' => $this->user->id])
            ->andWhere(['users_likes.showit' => true]);

        if (! empty($accesses) && strcmp($facet_field, 'access')) {
            $accesses_query->andWhere(['pmc_paper.is_oa' => $accesses]);
        }

        if (! empty($types)) {
            $accesses_query->andWhere(['pmc_paper.type' => $types]);
        }

        if (! empty($rd_status)) {
            $accesses_query->andWhere(['reading_status' => $rd_status]);
        }

        if (! empty($topics)) {
            $topics_subquery = (new \yii\db\Query())
                ->select('users_likes.paper_id')
                ->from('users_likes')
                ->innerJoin('concepts_to_papers', 'users_likes.paper_id = concepts_to_papers.paper_id')
                ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
                ->where(['users_likes.user_id' => $this->user->id])
                ->andWhere(['users_likes.showit' => true])
                ->andWhere(['concepts.id' => $topics]);

            $accesses_query->andWhere(['users_likes.paper_id' => $topics_subquery]);
        }

        if (! empty($tags)) {
            $tags_subquery = (new \yii\db\Query())
                ->select('users_likes.paper_id')
                ->from('users_likes')
                ->innerJoin('tags_to_papers', 'users_likes.paper_id = tags_to_papers.paper_id
                        AND tags_to_papers.user_id = ' . $this->user->id)
                ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
                ->where(['users_likes.user_id' => $this->user->id])
                ->andWhere(['users_likes.showit' => true])
                ->andWhere(['tags.id' => $tags]);

            $accesses_query->andWhere(['users_likes.paper_id' => $tags_subquery]);
        }

        return $accesses_query->groupBy('pmc_paper.is_oa')->orderBy('count DESC')->all();
    }

    public function getTypesFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $types_query = (new \yii\db\Query())
            ->select('pmc_paper.type, COUNT(DISTINCT users_likes.paper_id) as count')
            ->from('users_likes')
            ->innerJoin('pmc_paper', 'pmc_paper.internal_id = users_likes.paper_id')
            ->innerJoin('pmc_paper_pids', 'pmc_paper_pids.paper_id = users_likes.paper_id')
            ->where(['users_likes.user_id' => $this->user->id])
            ->andWhere(['users_likes.showit' => true]);

        if (! empty($types) && strcmp($facet_field, 'type')) {
            $types_query->andWhere(['pmc_paper.type' => $types]);
        }

        if (! empty($accesses)) {
            $types_query->andWhere(['pmc_paper.is_oa' => $accesses]);
        }

        if (! empty($rd_status)) {
            $types_query->andWhere(['reading_status' => $rd_status]);
        }

        if (! empty($topics)) {
            $topics_subquery = (new \yii\db\Query())
                ->select('users_likes.paper_id')
                ->from('users_likes')
                ->innerJoin('concepts_to_papers', 'users_likes.paper_id = concepts_to_papers.paper_id')
                ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
                ->where(['users_likes.user_id' => $this->user->id])
                ->andWhere(['users_likes.showit' => true])
                ->andWhere(['concepts.id' => $topics]);

            $types_query->andWhere(['users_likes.paper_id' => $topics_subquery]);
        }

        if (! empty($tags)) {
            $tags_subquery = (new \yii\db\Query())
                ->select('users_likes.paper_id')
                ->from('users_likes')
                ->innerJoin('tags_to_papers', 'users_likes.paper_id = tags_to_papers.paper_id
                        AND tags_to_papers.user_id = ' . $this->user->id)
                ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
                ->where(['users_likes.user_id' => $this->user->id])
                ->andWhere(['users_likes.showit' => true])
                ->andWhere(['tags.id' => $tags]);

            $types_query->andWhere(['users_likes.paper_id' => $tags_subquery]);
        }

        return $types_query->groupBy('pmc_paper.type')->orderBy('count DESC')->all();
    }

    public function getFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field) {
        $topic_facets = $this->getTopicFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field);
        $tag_facets = $this->getTagFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field);
        $rd_status_facets = $this->getReadingStatusFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field);
        $access_facets = $this->getAccessFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field);
        $type_facets = $this->getTypesFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field);

        return [
            'topics' => [
                'options' => ArrayHelper::map($topic_facets, 'id', 'display_name'),
                'counts' => ArrayHelper::map($topic_facets, 'id', 'count'),
            ],
            'tags' => [
                'options' => ArrayHelper::map($tag_facets, 'id', 'name'),
                'counts' => ArrayHelper::map($tag_facets, 'id', 'count'),
            ],
            'rd_status' => [
                'options' => array_map(function ($var) { return Yii::$app->params['reading_fields'][$var]; }, ArrayHelper::map($rd_status_facets, 'reading_status', 'reading_status')),
                'counts' => ArrayHelper::map($rd_status_facets, 'reading_status', 'count'),
            ],
            'accesses' => [
                'options' => array_map(function ($var) { return Yii::$app->params['openness'][$var]; }, ArrayHelper::map($access_facets, 'is_oa', 'is_oa')),
                'counts' => ArrayHelper::map($access_facets, 'is_oa', 'count'),
            ],
            'types' => [
                'options' => array_map(function ($var) { return Yii::$app->params['work_types'][$var]; }, ArrayHelper::map($type_facets, 'type', 'type')),
                'counts' => ArrayHelper::map($type_facets, 'type', 'count'),
            ],
        ];
    }
}
