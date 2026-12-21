<?php

namespace app\models;

use Yii;
use yii\base\Model;
use yii\data\Pagination;
use yii\helpers\ArrayHelper;

class Scholar extends Model {
    public $researcher;

    public $dois;

    /** BIP paper ids matched to the ORCID profile, including software matched by repository URL. */
    public $paper_ids = [];

    public $found_ids_dois;

    public $indicators;

    public $missing_papers;

    /** Missing works flagged as hidden by the profile owner (only meant to be shown to the owner). */
    public $hidden_missing_papers = [];

    /** Put-codes of all works in the last ORCID response (null if the response was invalid). */
    public $orcid_put_codes;

    public function __construct($researcher) {
        parent::__construct();
        $this->researcher = $researcher;
    }

    public function fetchWorksLimited($sort_field, $top_k = null) {
        $orcid_works = Orcid::get_works($this->researcher->orcid, $this->researcher->access_token);
        $this->orcid_put_codes = Orcid::$last_put_codes;

        $all_orcid_dois = array_filter(array_map(function ($w) { return $w['doi'] ?? null; }, $orcid_works));

        // get dois in db
        $this->found_ids_dois = (new \yii\db\Query())
            ->select('p.internal_id, pd.doi')
            ->from('pmc_paper p')
            ->leftJoin('pmc_paper_pids pd', 'p.internal_id = pd.paper_id')
            ->where(['doi' => $all_orcid_dois])
            ->all();

        // contains all dois, all versions of all papers.
        $found_dois = array_map(function ($r) { return ['doi' => $r['doi']]; }, $this->found_ids_dois);

        // contains one doi per paper
        $dois_query = (new \yii\db\Query())
            ->select('pmc_paper_pids.doi')
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->where(['doi' => $all_orcid_dois])
            ->groupBy('internal_id');

        // Apply ordering and limit if $top_k_config is set
        if ($top_k !== null) {
            $dois_query->orderBy([
            Yii::$app->params['impact_fields'][$sort_field] => SORT_DESC])
                ->limit($top_k);
        }

        $this->dois = array_column($dois_query->all(), 'doi');
        $this->paper_ids = array_values(array_unique(array_map('intval', array_column($this->found_ids_dois, 'internal_id'))));

        // ORCID works that could not be matched to a BIP! entry by DOI
        $found_dois_lower = array_flip(array_map('strtolower', array_filter(array_column($this->found_ids_dois, 'doi'))));

        $unmatched = [];
        $matchedPutCodes = [];

        foreach ($orcid_works as $work) {
            $doi = strtolower((string) ($work['doi'] ?? ''));

            if ($doi !== '' && isset($found_dois_lower[$doi])) {
                if (isset($work['put_code'])) {
                    $matchedPutCodes[(int) $work['put_code']] = true;
                }
                continue;
            }

            $unmatched[] = $work;
        }

        $repoMatchedIds = $this->matchSoftwareWorksByRepo($unmatched);

        if (! empty($repoMatchedIds)) {
            $this->paper_ids = array_values(array_unique(array_merge($this->paper_ids, $repoMatchedIds['paper_ids'])));
            $matchedPutCodes += $repoMatchedIds['put_codes'];

            $repoDois = (new \yii\db\Query())
                ->select('doi')
                ->from('pmc_paper_pids')
                ->where(['paper_id' => $repoMatchedIds['paper_ids']])
                ->column();

            if (! empty($repoDois)) {
                $this->dois = array_values(array_unique(array_merge($this->dois, array_filter($repoDois))));
            }
        }

        if ($top_k !== null && ! empty($this->paper_ids)) {
            $this->paper_ids = array_map('intval', (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->where(['internal_id' => $this->paper_ids])
                ->orderBy([Yii::$app->params['impact_fields'][$sort_field] => SORT_DESC])
                ->limit($top_k)
                ->column());
        }

        $this->missing_papers = array_values(array_filter($orcid_works, function ($w) use ($matchedPutCodes) {
            $putCode = isset($w['put_code']) ? (int) $w['put_code'] : null;

            return $putCode === null || ! isset($matchedPutCodes[$putCode]);
        }));
    }

    /**
     * Match software works that had no DOI join to BIP software records by repository URL.
     * The repository may be the ORCID work URL or an external identifier.
     *
     * @param array $works
     * @return array{paper_ids: int[], put_codes: array<int, true>}
     */
    private function matchSoftwareWorksByRepo(array $works): array {
        $repoUrls = [];
        $softwareWorks = [];

        foreach ($works as $work) {
            if (($work['type'] ?? null) !== 'software' || empty($work['repo_urls']) || ! is_array($work['repo_urls'])) {
                continue;
            }

            $softwareWorks[] = $work;

            foreach ($work['repo_urls'] as $repoUrl) {
                $repoUrls[] = $repoUrl;
            }
        }

        if (empty($softwareWorks)) {
            return ['paper_ids' => [], 'put_codes' => []];
        }

        $papersByKey = Article::softwarePapersByRepoUrls($repoUrls);
        $paperIds = [];
        $putCodes = [];

        foreach ($softwareWorks as $work) {
            $matchedIds = [];

            foreach ($work['repo_urls'] as $repoUrl) {
                $key = Article::repositoryMatchKey($repoUrl);

                if ($key === null || empty($papersByKey[$key])) {
                    continue;
                }

                foreach ($this->selectRepoMatches($papersByKey[$key]) as $paperId) {
                    $matchedIds[$paperId] = true;
                }
            }

            if (empty($matchedIds)) {
                continue;
            }

            foreach (array_keys($matchedIds) as $paperId) {
                $paperIds[] = (int) $paperId;
            }

            if (isset($work['put_code'])) {
                $putCodes[(int) $work['put_code']] = true;
            }
        }

        return [
            'paper_ids' => array_values(array_unique($paperIds)),
            'put_codes' => $putCodes,
        ];
    }

    /**
     * Prefer a single repository match. When several BIP software records share
     * the repository, keep the records that have no PID.
     *
     * @param array<int, array{internal_id:int, dois_num:int}> $papers
     * @return int[]
     */
    private function selectRepoMatches(array $papers): array {
        if (count($papers) === 1) {
            return [(int) $papers[0]['internal_id']];
        }

        $pidless = [];

        foreach ($papers as $paper) {
            if ((int) ($paper['dois_num'] ?? 0) === 0) {
                $pidless[] = (int) $paper['internal_id'];
            }
        }

        return $pidless;
    }

    /**
     * Pushes the currently missing ORCID works into the missing_works table
     * (insert new put-codes, update changed ones) and then replaces
     * $this->missing_papers with the records of that table for this researcher.
     */
    public function persistMissingWorks() {
        $researcher_id = $this->researcher->id;
        $orcid_missing = $this->missing_papers ?: [];

        MissingWork::sync($researcher_id, $orcid_missing);

        // remove records whose put-code no longer exists in the ORCID profile
        // (skipped when the ORCID response was not valid, to avoid wiping data on API failures)
        if ($this->orcid_put_codes !== null) {
            MissingWork::deleteRemoved($researcher_id, $this->orcid_put_codes);
        }

        // forward non-hidden missing works that match a BIP! paper (title, year, author last name)
        MissingWork::linkToPapers($researcher_id, $this->researcher->name);

        // only list works that still exist in the ORCID profile
        $put_codes = array_values(array_filter(array_map(function ($w) {
            return isset($w['put_code']) ? (int) $w['put_code'] : null;
        }, $orcid_missing)));

        $to_array = function ($row) {
            // alias kept for components that expect the 'journal' key
            $row['journal'] = $row['journal_title'];

            return $row;
        };

        $records = array_map($to_array, MissingWork::findForResearcher($researcher_id, $put_codes));

        // extract forwarded IDs to add to normal lists
        $forwarded_ids = [];

        foreach ($records as $r) {
            if (! empty($r['intid_fwd']) && ! $r['is_hidden']) {
                $forwarded_ids[] = (int) $r['intid_fwd'];
            }
        }

        if (! empty($forwarded_ids)) {
            $forwarded_dois = (new \yii\db\Query())
                ->select('doi')
                ->from('pmc_paper_pids')
                ->where(['paper_id' => $forwarded_ids])
                ->column();

            if (! empty($forwarded_dois)) {
                $this->dois = array_unique(array_merge($this->dois, array_filter($forwarded_dois)));
            }

            $this->paper_ids = array_values(array_unique(array_merge($this->paper_ids, $forwarded_ids)));
        }

        // hidden works, or forwarded works, are never counted as missing
        $this->missing_papers = array_values(array_filter($records, function ($r) {
            return ! $r['is_hidden'] && empty($r['intid_fwd']);
        }));

        $this->hidden_missing_papers = array_values(array_filter($records, function ($r) {
            // owner sees hidden works AND mapped works here
            return (bool) $r['is_hidden'] || ! empty($r['intid_fwd']);
        }));
    }

    public function fetchCvNarrativeDois($cv_narrative_ids) {
        $matching_ids = array_values(array_intersect($this->paper_ids, $cv_narrative_ids));
        $this->paper_ids = array_map('intval', $matching_ids);

        $found_ids = array_column($this->found_ids_dois, 'internal_id');
        $array_tmp = [];

        foreach ($matching_ids as $id) {
            $key = array_search($id, $found_ids);
            if ($key !== false && ! empty($this->found_ids_dois[$key]['doi'])) {
                $array_tmp[] = $this->found_ids_dois[$key]['doi'];
            }
        }
        $this->dois = $array_tmp;
    }

    public function getOnlyAllArticlesInPage() {
        // fetch all papers in current page
        $papers = (new \yii\db\Query())
            ->select('internal_id, doi, year, title, journal')
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->where(['pmc_paper.internal_id' => $this->paper_ids])
            ->groupBy('internal_id')
            ->all();

        return $papers;
    }

    public function getArticlesInPage($topics, $tags, $roles, $accesses, $types, $sort_field, $show_pagination_config, $page_size_config, $top_k = null, $page_param = 'page', $page_size_param = 'per-page') {
        Yii::debug('TOP_K received in getArticlesInPage(): ' . var_export($top_k, true), __METHOD__);
        $impact_fields = Yii::$app->params['impact_fields'];
        $orderByClause = [
            $impact_fields[$sort_field] => SORT_DESC
        ];

        // build base query, filter user and dois
        $base_query = (new \yii\db\Query())
            ->select('internal_id')
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->where(['pmc_paper.internal_id' => $this->paper_ids]);

        // add applied filters
        if (! empty($topics)) {
            $base_query->innerJoin('concepts_to_papers', 'pmc_paper.internal_id = concepts_to_papers.paper_id')
                ->andWhere(['concepts_to_papers.concept_id' => $topics]);

            // Exclude paper-topic pairs reported as irrelevant by the profile owner.
            $reported_topics_user_id = (int) ($this->researcher->user_id ?? 0);

            if ($reported_topics_user_id > 0) {
                $base_query->leftJoin(
                    'reported_scholar_topics rpt_topic_filter',
                    'rpt_topic_filter.paper_id = pmc_paper.internal_id
                    AND rpt_topic_filter.topic_id = concepts_to_papers.concept_id
                    AND rpt_topic_filter.user_id = ' . $reported_topics_user_id
                )->andWhere(['rpt_topic_filter.id' => null]);
            }
        }

        if (! empty($tags)) {
            $base_query->innerJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id
            AND tags_to_papers.user_id = ' . $this->researcher->user_id)
                ->andWhere(['tags_to_papers.tag_id' => $tags]);
        }

        if (! empty($roles)) {
            $base_query->innerJoin('involvement_to_papers', 'pmc_paper.internal_id = involvement_to_papers.paper_id
            AND involvement_to_papers.user_id = ' . $this->researcher->user_id)
                ->andWhere(['involvement_to_papers.involvement' => $roles]);
        }

        if (! empty($accesses)) {
            $base_query->andWhere(['is_oa' => $accesses]);
        }

        if (! empty($types)) {
            $base_query->andWhere(['type' => $types]);
        }

        // count unique papers in the result set
        $base_query->groupBy('internal_id');
        $papers_num = $base_query->count();

        // subquery to get internal_ids of papers in result set
        $ids_subquery = (new \yii\db\Query())
            ->from(['bq' => $base_query])
            ->select('internal_id');

        // fetch impact scores for papers in result set
        $select_clause = 'doi, is_oa, type, '
            . $impact_fields['popularity'] . ', '
            . $impact_fields['influence'] . ', '
            . $impact_fields['impulse'] . ', '
            . $impact_fields['citation_count'] . ', '
            . $impact_fields['year'];

        $impact_data = (new \yii\db\Query())
            ->select($select_clause)
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->where(['internal_id' => $ids_subquery])
            ->groupBy('internal_id')
            ->all();

        // add impact classes
        $impact_data = SearchForm::get_impact_class($impact_data);

        // transform work types as needed by the component
        $work_types = array_flip(array_map(function ($val) {
            return strtolower($val['name']);
        }, Yii::$app->params['work_types']));

        $this->indicators = new ScholarIndicators(
            Yii::$app->params['impact_fields'],
            array_keys(Yii::$app->params['impact_classes']),
            $work_types,
            $impact_data
        );

        // paginated query to retrieve all paper details
        // if page_size_config is not set, default to one page
        // paginated query to retrieve all paper details
        $pagination = null;
        $offset = 0;

        if ($show_pagination_config) {
            $effective_page_size = ($page_size_config !== null)
                ? max(1, (int) $page_size_config)
                : $papers_num;

            $total_for_pagination = ($top_k !== null)
                ? min($papers_num, (int) $top_k)
                : $papers_num;

            $pagination = new Pagination([
                'pageSize' => $effective_page_size,
                'totalCount' => $total_for_pagination,
                'pageParam' => $page_param,
                'pageSizeParam' => $page_size_param,
                'validatePage' => true,
            ]);

            $cleanParams = Yii::$app->request->get();
            unset($cleanParams['page'], $cleanParams['per-page']);
            $pagination->params = $cleanParams;

            $offset = $pagination->offset;
            $limit = $pagination->limit;
        } else {
            $offset = 0;
            $limit = ($top_k !== null) ? (int) $top_k : null;
        }

        // fetch details (and order) for paper in current page
        $papers_query = (new \yii\db\Query())
            ->select('pmc_paper.*, pmc_paper_pids.doi, notes_to_papers.notes, GROUP_CONCAT(tags.name ORDER BY tags_to_papers.timestamp ASC) AS tags')
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->leftJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id
                AND tags_to_papers.user_id = ' . $this->researcher->user_id)
            ->leftJoin('tags', 'tags.id = tags_to_papers.tag_id')
            ->leftJoin('notes_to_papers', 'pmc_paper.internal_id = notes_to_papers.paper_id
                AND notes_to_papers.user_id = ' . $this->researcher->user_id)
            ->where(['internal_id' => $ids_subquery])
            ->groupBy('internal_id')
            ->orderBy($orderByClause)
            ->offset($offset)
            ->limit($limit);

        $papers = $papers_query->all();

        // get impact scores
        $papers = SearchForm::get_impact_class($papers);
        // get concepts and scores
        $papers = Concepts::getConcepts($papers, 'internal_id');
        // mark user-reported irrelevant topics on products
        $papers = $this->markReportedTopicsForUser($papers);
        // get impact scores per concept
        $papers = SearchForm::get_concepts_impact_class($papers);
        // get relations
        $papers = Relations::getRelations($papers);
        // attach software metadata (code_repo, license, version)
        $papers = Article::getCodeRepoUrls($papers);

        if ($top_k !== null && ! $show_pagination_config) {
            $papers = array_slice($papers, 0, $top_k);
        }

        return [
            'pagination' => $pagination,
            'papers' => $papers,
            'papers_num' => $show_pagination_config
                ? ($top_k !== null ? min($papers_num, (int) $top_k) : $papers_num)
                : count($papers),
        ];
    }

    public function getTopicFacets($topics, $tags, $roles, $accesses, $types, $facet_field) {
        $topics_query = (new \yii\db\Query())
            ->select('concepts.id, concepts.display_name, COUNT(concepts.id) as count')
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->innerJoin('concepts_to_papers', 'pmc_paper.internal_id = concepts_to_papers.paper_id')
            ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
            ->where(['pmc_paper.internal_id' => $this->paper_ids]);

        // if (!empty($topics) && strcmp($facet_field, "topic")) {
        //     $topics_query->andWhere([ 'concepts.id' => $topics]);
        // }
        if (! empty($topics) && ! in_array($facet_field, ['topic', 'topics'], true)) {
            $topics_query->andWhere(['concepts.id' => $topics]);
        }

        if (! empty($tags)) {
            $tags_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id
                            AND tags_to_papers.user_id = ' . $this->researcher->user_id)
                ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['tags.id' => $tags]);

            $topics_query->andWhere(['internal_id' => $tags_subquery]);
        }

        if (! empty($roles)) {
            $roles_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('involvement_to_papers', 'pmc_paper.internal_id = involvement_to_papers.paper_id
                            AND involvement_to_papers.user_id = ' . $this->researcher->user_id)
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['involvement' => $roles]);

            $topics_query->andWhere(['internal_id' => $roles_subquery]);
        }

        if (! empty($accesses)) {
            $topics_query->andWhere(['is_oa' => $accesses]);
        }

        if (! empty($types)) {
            $topics_query->andWhere(['type' => $types]);
        }

        $reported_topics_user_id = (int) ($this->researcher->user_id ?? 0);

        if ($reported_topics_user_id > 0) {
            $topics_query->leftJoin(
                'reported_scholar_topics rpt',
                'rpt.paper_id = pmc_paper.internal_id AND rpt.topic_id = concepts.id AND rpt.user_id = ' . $reported_topics_user_id
            )->andWhere(['rpt.id' => null]);
        }

        return $topics_query->groupBy('concepts.id')->orderBy('count DESC')->all();
    }

    /**
     * Remove concepts the profile owner reported as irrelevant (same as non-owner path in markReportedTopicsForUser).
     * Use when building payloads that should match what public visitors see.
     *
     * @param array $papers list of paper rows with `internal_id` and `concepts`
     */
    public static function excludeReportedScholarTopicsFromConcepts(array $papers, int $profileOwnerUserId): array {
        if ($profileOwnerUserId <= 0 || empty($papers)) {
            return $papers;
        }
        $paperIds = array_column($papers, 'internal_id');

        if (empty($paperIds)) {
            return $papers;
        }
        $reportedRows = (new \yii\db\Query())
            ->select(['paper_id', 'topic_id'])
            ->from('reported_scholar_topics')
            ->where(['user_id' => $profileOwnerUserId, 'paper_id' => $paperIds])
            ->all();

        if (empty($reportedRows)) {
            return $papers;
        }
        $reportedMap = [];

        foreach ($reportedRows as $row) {
            $reportedMap[(int) $row['paper_id']][(string) $row['topic_id']] = true;
        }

        return self::stripReportedConceptsFromPapersByMap($papers, $reportedMap);
    }

    public function getTagFacets($topics, $tags, $roles, $accesses, $types, $facet_field) {
        $tags_query = (new \yii\db\Query())
            ->select('tags.id, tags.name, COUNT(tags.id) as count')
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->innerJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id
                    AND tags_to_papers.user_id = ' . $this->researcher->user_id)
            ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
            ->where(['pmc_paper.internal_id' => $this->paper_ids]);

        if (! empty($tags) && ! in_array($facet_field, ['tag', 'tags'], true)) {
            $tags_query->andWhere(['tags.id' => $tags]);
        }

        if (! empty($topics)) {
            $topics_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('concepts_to_papers', 'pmc_paper.internal_id = concepts_to_papers.paper_id')
                ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['concepts.id' => $topics]);

            $tags_query->andWhere(['internal_id' => $topics_subquery]);
        }

        if (! empty($roles)) {
            $roles_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('involvement_to_papers', 'pmc_paper.internal_id = involvement_to_papers.paper_id
                            AND involvement_to_papers.user_id = ' . $this->researcher->user_id)
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['involvement' => $roles]);

            $tags_query->andWhere(['internal_id' => $roles_subquery]);
        }

        if (! empty($accesses)) {
            $tags_query->andWhere(['is_oa' => $accesses]);
        }

        if (! empty($types)) {
            $tags_query->andWhere(['type' => $types]);
        }

        return $tags_query->groupBy('tags.id')->orderBy('count DESC')->all();
    }

    public function getRoleFacets($topics, $tags, $roles, $accesses, $types, $facet_field) {
        $roles_query = (new \yii\db\Query())
            ->select('involvement, COUNT(involvement) as count')
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->innerJoin('involvement_to_papers', 'pmc_paper.internal_id = involvement_to_papers.paper_id
                    AND involvement_to_papers.user_id = ' . $this->researcher->user_id)
            ->where(['pmc_paper.internal_id' => $this->paper_ids]);

        if (! empty($roles) && ! in_array($facet_field, ['role', 'roles', 'credit', 'credit_roles'], true)) {
            $roles_query->andWhere(['involvement' => $roles]);
        }

        if (! empty($topics)) {
            $topics_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('concepts_to_papers', 'pmc_paper.internal_id = concepts_to_papers.paper_id')
                ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['concepts.id' => $topics]);

            $roles_query->andWhere(['internal_id' => $topics_subquery]);
        }

        if (! empty($tags)) {
            $tags_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id
                        AND tags_to_papers.user_id = ' . $this->researcher->user_id)
                ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['tags.id' => $tags]);

            $roles_query->andWhere(['internal_id' => $tags_subquery]);
        }

        if (! empty($accesses)) {
            $roles_query->andWhere(['is_oa' => $accesses]);
        }

        if (! empty($types)) {
            $roles_query->andWhere(['type' => $types]);
        }

        return $roles_query->groupBy('involvement')->orderBy('count DESC')->all();
    }

    public function getAccessFacets($topics, $tags, $roles, $accesses, $types, $facet_field) {
        $accesses_query = (new \yii\db\Query())
            ->select('is_oa, COUNT(*) as count')
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->where(['pmc_paper.internal_id' => $this->paper_ids]);

        if (! empty($accesses) && ! in_array($facet_field, ['access', 'accesses', 'availability', 'open_access', 'oa'], true)) {
            $accesses_query->andWhere(['is_oa' => $accesses]);
        }

        if (! empty($topics)) {
            $topics_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('concepts_to_papers', 'pmc_paper.internal_id = concepts_to_papers.paper_id')
                ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['concepts.id' => $topics]);

            $accesses_query->andWhere(['internal_id' => $topics_subquery]);
        }

        if (! empty($tags)) {
            $tags_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id
                        AND tags_to_papers.user_id = ' . $this->researcher->user_id)
                ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['tags.id' => $tags]);

            $accesses_query->andWhere(['internal_id' => $tags_subquery]);
        }

        if (! empty($roles)) {
            $roles_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('involvement_to_papers', 'pmc_paper.internal_id = involvement_to_papers.paper_id
                        AND involvement_to_papers.user_id = ' . $this->researcher->user_id)
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['involvement' => $roles]);

            $accesses_query->andWhere(['internal_id' => $roles_subquery]);
        }

        if (! empty($types)) {
            $accesses_query->andWhere(['type' => $types]);
        }

        return $accesses_query->groupBy('is_oa')->orderBy('count DESC')->all();
    }

    public function getTypeFacets($topics, $tags, $roles, $accesses, $types, $facet_field) {
        $types_query = (new \yii\db\Query())
            ->select('type, COUNT(*) as count')
            ->from('pmc_paper')
            ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
            ->where(['pmc_paper.internal_id' => $this->paper_ids]);

        if (! empty($types) && ! in_array($facet_field, ['type', 'types', 'work_type', 'work', 'publication', 'publications'], true)) {
            $types_query->andWhere(['type' => $types]);
        }

        if (! empty($accesses)) {
            $types_query->andWhere(['is_oa' => $accesses]);
        }

        if (! empty($topics)) {
            $topics_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('concepts_to_papers', 'pmc_paper.internal_id = concepts_to_papers.paper_id')
                ->innerJoin('concepts', 'concepts.id = concepts_to_papers.concept_id')
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['concepts.id' => $topics]);

            $types_query->andWhere(['internal_id' => $topics_subquery]);
        }

        if (! empty($tags)) {
            $tags_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('tags_to_papers', 'pmc_paper.internal_id = tags_to_papers.paper_id
                        AND tags_to_papers.user_id = ' . $this->researcher->user_id)
                ->innerJoin('tags', 'tags.id = tags_to_papers.tag_id')
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['tags.id' => $tags]);

            $types_query->andWhere(['internal_id' => $tags_subquery]);
        }

        if (! empty($roles)) {
            $roles_subquery = (new \yii\db\Query())
                ->select('internal_id')
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('involvement_to_papers', 'pmc_paper.internal_id = involvement_to_papers.paper_id
                        AND involvement_to_papers.user_id = ' . $this->researcher->user_id)
                ->where(['pmc_paper.internal_id' => $this->paper_ids])
                ->andWhere(['involvement' => $roles]);

            $types_query->andWhere(['internal_id' => $roles_subquery]);
        }

        return $types_query->groupBy('type')->orderBy('count DESC')->all();
    }

    public function getFacets($topics, $tags, $roles, $accesses, $types, $facet_field) {
        $topic_facets = $this->getTopicFacets($topics, $tags, $roles, $accesses, $types, $facet_field);
        $tag_facets = $this->getTagFacets($topics, $tags, $roles, $accesses, $types, $facet_field);
        $role_facets = $this->getRoleFacets($topics, $tags, $roles, $accesses, $types, $facet_field);
        $access_facets = $this->getAccessFacets($topics, $tags, $roles, $accesses, $types, $facet_field);
        $type_facets = $this->getTypeFacets($topics, $tags, $roles, $accesses, $types, $facet_field);

        return [
            'topics' => [
                'options' => ArrayHelper::map($topic_facets, 'id', 'display_name'),
                'counts' => ArrayHelper::map($topic_facets, 'id', 'count'),
            ],
            'tags' => [
                'options' => ArrayHelper::map($tag_facets, 'id', 'name'),
                'counts' => ArrayHelper::map($tag_facets, 'id', 'count'),
            ],
            'roles' => [
                'options' => array_map(function ($var) { return Involvement::getAllInvolvementFields()[$var]; }, ArrayHelper::map($role_facets, 'involvement', 'involvement')),
                'counts' => ArrayHelper::map($role_facets, 'involvement', 'count'),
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

    public static function getSelectedPapersForList($list_id) {
        $list_id = (int) $list_id;

        $json_ids = Yii::$app->db->createCommand('
            SELECT selected_papers
            FROM contributions_list_selections
            WHERE list_id = :lid
            LIMIT 1
        ')
            ->bindValue(':lid', $list_id)
            ->queryScalar();

        if (! $json_ids) {
            return [];
        }

        $arr = json_decode($json_ids, true);

        if (! is_array($arr)) {
            return [];
        }

        return array_map('intval', $arr);
    }

    public static function saveSelectedPapersForList($list_id, $paper_ids) {
        $list_id = (int) $list_id;
        $paper_ids = array_values(array_unique(array_map('intval', (array) $paper_ids)));

        if (empty($paper_ids)) {
            $json_ids = json_encode([]);
        } else {
            $json_ids = json_encode($paper_ids);
        }

        try {
            return Yii::$app->db->createCommand('
                INSERT INTO contributions_list_selections (list_id, selected_papers, created_by)
                VALUES (:lid, :json, :uid)
                ON DUPLICATE KEY UPDATE
                    selected_papers = VALUES(selected_papers),
                    created_by      = VALUES(created_by),
                    updated_at      = CURRENT_TIMESTAMP()
            ')
                ->bindValues([
                ':lid' => $list_id,
                ':json' => $json_ids,
                ':uid' => Yii::$app->user->id ?? null,
            ])
                ->execute();
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), __METHOD__);

            return 0;
        }
    }

    /**
     * @param array $reportedMap paper_id => [ topic_id string => true, ... ]
     */
    private static function stripReportedConceptsFromPapersByMap(array $papers, array $reportedMap): array {
        foreach ($papers as &$paper) {
            if (empty($paper['concepts']) || empty($reportedMap[(int) $paper['internal_id']])) {
                continue;
            }
            $paperReported = $reportedMap[(int) $paper['internal_id']];
            $paper['concepts'] = array_values(array_filter(
                $paper['concepts'],
                static function ($concept) use ($paperReported) {
                    return ! isset($paperReported[(string) ($concept['id'] ?? '')]);
                }
            ));
        }
        unset($paper);

        return $papers;
    }

    private function markReportedTopicsForUser(array $papers) {
        $viewer_user_id = (int) (Yii::$app->user->id ?? 0);
        $reported_topics_user_id = (int) ($this->researcher->user_id ?? 0);

        if ($reported_topics_user_id <= 0 || empty($papers)) {
            return $papers;
        }
        $is_owner_view = ($viewer_user_id > 0 && $viewer_user_id === $reported_topics_user_id);

        $paper_ids = array_column($papers, 'internal_id');

        if (empty($paper_ids)) {
            return $papers;
        }

        $reported_rows = (new \yii\db\Query())
            ->select(['paper_id', 'topic_id'])
            ->from('reported_scholar_topics')
            ->where([
                'user_id' => $reported_topics_user_id,
                'paper_id' => $paper_ids,
            ])
            ->all();

        if (empty($reported_rows)) {
            return $papers;
        }

        $reported_map = [];

        foreach ($reported_rows as $row) {
            $reported_map[(int) $row['paper_id']][(string) $row['topic_id']] = true;
        }

        if (! $is_owner_view) {
            return self::stripReportedConceptsFromPapersByMap($papers, $reported_map);
        }

        foreach ($papers as &$paper) {
            if (empty($paper['concepts']) || empty($reported_map[(int) $paper['internal_id']])) {
                continue;
            }
            $paper_reported_topics = $reported_map[(int) $paper['internal_id']];

            foreach ($paper['concepts'] as &$concept) {
                $concept['reported_irrelevant'] = isset($paper_reported_topics[(string) ($concept['id'] ?? '')]);
            }
            unset($concept);
        }
        unset($paper);

        return $papers;
    }
}
