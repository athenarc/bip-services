<?php

namespace app\models;

    use Yii;
    use yii\helpers\Html;
    use yii\httpclient\Client;

    /**
     * The model of pmc_papers.
     *
     * @author Thanasis Vergoulis
     */
    class Article extends \yii\db\ActiveRecord {
        /**
         * The following properties might be set if we need to know
         * the paper's position in the top-k most popular/influential
         * papers overall, or in the journal.
         */
        public $doi;

        public $pop_journal;

        public $pop_journal_class;

        public $pop_total;

        public $inf_journal;

        public $inf_journal_class;

        public $inf_total;

        public $imp_journal;

        public $imp_journal_class;

        public $cc_journal;

        public $cc_journal_class;

        public $citation_history;

        public $bibtex;

        public $pdf_link;

        public $views;

        public $likes;

        public $readers;

        public $pop_class;

        public $inf_class;

        public $imp_class;

        public $cc_class;

        public $concepts;

        public $relations;

        public $has_dataset;

        public $has_software;

        public $annotations;

        public $chart_data = [];

        public $repo_url;

        public $software_metadata;

        /**
         * It returns the minimum percentile in which the paper belongs (based on its score).
         *
         * @param $num_ranked_higher The number of papers ranked higher than the current paper
         * @param $num_overall The total number of papers.
         *
         * @author Ilias Kanellos, Thanasis Vergoulis
         */
        public static function getTopPercentage($num_ranked_higher, $num_overall) {
            $percentage = ($num_ranked_higher / $num_overall);

            return $percentage;
        }

        public static function tableName() {
            return 'pmc_paper';
        }

        public function attributeLabels() {
            return [
                'internal_id' => 'Internal Id',
                'openaire_id' => 'Openaire Id',
                'journal' => 'Venue',
                'title' => 'Title',
                'pmc' => 'PMC id',
                'authors' => 'Authors',
                'type' => 'Type',
                'doi' => 'Persistent identifier',
                'references' => 'References',
                'abstract_score' => 'Readability score',
                'pdf_link' => 'PDF Link'
            ];
        }

        /**
         * Gets all related DOIs from pmc_paper_pids.
         * One paper has many pids.
         * @return \yii\db\ActiveQuery
         */
        public function getPids() {
            return $this->hasMany(PmcPaperPids::class, ['paper_id' => 'internal_id']);
        }

        /*
         * Declare a relation to user_likes (there will be an article id in the likes)
         */
        public function getUsersLikes() {
            return $this->hasMany(UsersLikes::className(), ['paper_id' => 'internal_id']);
        }

        public function getNumLikes() {
            return $this->hasMany(UsersLikes::className(), ['paper_id' => 'internal_id'])->andOnCondition(['showit' => true])->count();
        }

        /*
         * Added by Ilias (October 2017)
         *
         * Connects paper record with citation history record.
         */
        public function getCitationHistory() {
            return $this->hasMany(PaperCitationHistories::className(), ['internal_id' => 'internal_id']);
        }

        /*
         * Functions to return number of guest/user views for article
         *
         * @author: Hlias
         *
         * each paper has many records for users and guest that viewed its details
         */
        public function getGuestViews() {
            return $this->hasMany(GuestViews::className(), ['paper_id' => 'internal_id'])->count();
        }

        public function getUserViews() {
            return $this->hasMany(UserViews::className(), ['paper_id' => 'internal_id'])->count();
        }

        /*
         * Get the sum of user + guest views for all papers.
         * Get the paper with the maximum sum of those
         */
        public static function getMostViewedPaper() {
            //Statement to get paper views from guests
            $guest_views = (new \yii\db\Query())
                ->select('paper_id')
                ->from('guest_views')
                ->createCommand()
                ->sql;

            /*
            $user_views = (new \yii\db\Query())
            ->select("paper_id")
            ->from('user_views')
            ->createCommand()->sql;
            */

            //Statement to combine guest + user views
            $total_views_union = (new \yii\db\Query())
                ->select('paper_id')
                ->from('user_views')
                ->union($guest_views, true)
                ->createCommand()->sql;

            $total_views = (new \yii\db\Query())
                ->select('paper_id, count(paper_id) as views')
                ->from('(' . $total_views_union . ') as union_table')
                ->groupBy('paper_id')
                ->createCommand()->sql;

            $max_view = (new \yii\db\Query())
                ->select('paper_id, views')
                ->from('(' . $total_views . ') as paper_views')
                ->orderBy(['views' => SORT_DESC])
                ->one();

            return $max_view;
        }

        // DEPRECATED
        // public static function getMaxPaperViews() {
        //     $duration_expiry = 86400; // cache gets invalided every day

        //     $max_paper_views = Yii::$app->cache->getOrSet('max_paper_views', function () {

        //         $user_max_views = (new \yii\db\Query())
        //           ->select('paper_id, count(*) as max_views')
        //           ->from('user_views')
        //           ->groupBy('paper_id')
        //           ->orderBy(['max_views' => SORT_DESC])
        //           ->one();

        //         $guest_max_views = (new \yii\db\Query())
        //           ->select('paper_id, count(*) as max_views')
        //           ->from('guest_views')
        //           ->groupBy('paper_id')
        //           ->orderBy(['max_views' => SORT_DESC])
        //           ->one();

        //         $max_paper_views = $user_max_views['max_views'] + $guest_max_views['max_views'];

        //         return ($max_paper_views == 0) ? 1 : $max_paper_views;
        //     }, $duration_expiry);

        //     return $max_paper_views;
        // }

        /*
         * Find the total views of all papers and return the % for a particular one
         */
        public static function getPaperViewPercentage($internal_id) {
            $article = self::find()->where(['internal_id' => $internal_id])->one();
            $guest_views = $article->getGuestViews();
            $user_views = $article->getUserViews();

            $paper_views = $guest_views + $user_views;

            return $paper_views;
        }

        // public static function getCitationCount($pmc_id){
        // 	$result = (new \yii\db\Query())
        // 		->select('citation_count')
        // 		->from('pmc_paper')
        // 		->where(['pmc' => $pmc_id])
        // 		->one();

        // 	return $result['citation_count'];
        // }
        /*
           Find all references of this pmc id
           @author: Serafeim Chatzopoulos
        */
        public static function getReferences($paper_id) {
            $cited = (new \yii\db\Query())
                ->select('cited')
                ->from('citation_graph')
                ->where(['citing' => $paper_id])
                ->orderBy(['cited' => SORT_ASC]);

            $current_user = (Yii::$app->user->id ? Yii::$app->user->id : 0);

            return (new \yii\db\Query())
                ->select('internal_id, doi, pmc_paper.openaire_id, title, authors, journal, year, user_id, attrank, pagerank, 3y_cc, citation_count')
                ->from('pmc_paper')
            // needed to show if already bookmarked
                ->leftJoin('users_likes', 'users_likes.paper_id = pmc_paper.internal_id AND users_likes.user_id = ' . addslashes($current_user) . ' AND showit = true')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->where(['internal_id' => $cited])
                ->groupBy('internal_id')
                ->all();
        }

        public static function getVersions($openaire_id) {
            $current_user = (Yii::$app->user->id ? Yii::$app->user->id : 0);

            return (new \yii\db\Query())
                ->select('internal_id, pmc_paper_pids.doi, pmc_paper.openaire_id, title, authors, journal, year, user_id, attrank, pagerank, 3y_cc, citation_count')
                ->from('pmc_paper')
            // needed to show if already bookmarked
                ->leftJoin('users_likes', 'users_likes.paper_id = pmc_paper.internal_id AND users_likes.user_id = ' . addslashes($current_user) . ' AND showit = true')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->where(['pmc_paper.openaire_id' => $openaire_id])
                ->orderBy(['internal_id' => SORT_ASC])
                ->all();
        }

        public static function getRelationsData($target_dois, $source_internal_id) {
            $current_user = (Yii::$app->user->id ? Yii::$app->user->id : 0);

            return (new \yii\db\Query())
                ->select('internal_id, pmc_paper_pids.doi, pmc_paper.openaire_id, title, authors, journal, year, user_id, attrank, pagerank, 3y_cc, citation_count, relations.relation_name')
                ->from('pmc_paper')
            // needed to show if already bookmarked
                ->leftJoin('users_likes', 'users_likes.paper_id = pmc_paper.internal_id AND users_likes.user_id = ' . addslashes($current_user) . ' AND showit = true')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->innerJoin('relations', 'relations.target = pmc_paper.internal_id')
                ->where(['or', ['pmc_paper_pids.doi' => $target_dois], ['pmc_paper.openaire_id' => $target_dois]])
                ->andWhere(['relations.source' => $source_internal_id])
                ->groupBy('internal_id')
                ->orderBy(['internal_id' => SORT_ASC])
                ->all();
        }

        /*
           Find all citations of this pmc id
           @author: Serafeim Chatzopoulos
        */
        public static function getCitations($paper_id) {
            $citations = (new \yii\db\Query())
                ->select('citing')
                ->from('citation_graph')
                ->where(['cited' => $paper_id])
                ->orderBy(['citing' => SORT_ASC]);

            $current_user = (Yii::$app->user->id ? Yii::$app->user->id : 0);

            return (new \yii\db\Query())
                ->select('internal_id, doi, pmc_paper.openaire_id, title, authors, journal, year, user_id, attrank, pagerank, 3y_cc, citation_count')
                ->from('pmc_paper')
            // needed to show if already bookmarked
                ->leftJoin('users_likes', 'users_likes.paper_id = pmc_paper.internal_id AND users_likes.user_id = ' . addslashes($current_user) . ' AND showit = true')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->where(['internal_id' => $citations])
                ->groupBy('internal_id')
                ->all();
        }

        public function calculatePyramidStatisticsTotal() {
            // count all articles
            $articles_total = self::find()->count();

            // COUNT PYRAMID STATICS WITH MySQL
            // $more_popular_total = Article::find()->where(['>=', 'attrank', $this->attrank])->count();
            // $more_influential_total = Article::find()->where(['>=', 'pagerank', $this->pagerank])->count();

            // COUNT PYRAMID STATICS WITH SOLR
            $query = Yii::$app->solr->createSelect();
            $query->createFilterQuery('pop_filter')->setQuery('popularity:[' . $this->attrank . ' TO *]');
            $query->setRows(0);
            $result = Yii::$app->solr->select($query);
            $more_popular_total = $result->getData()['response']['numFound'];

            $query = Yii::$app->solr->createSelect();
            $query->createFilterQuery('infl_filter')->setQuery('influence:[' . $this->pagerank . ' TO *]');
            $query->setRows(0);
            $result = Yii::$app->solr->select($query);
            $more_influential_total = $result->getData()['response']['numFound'];

            // calculate percentages
            $this->pop_total = self::getTopPercentage($more_popular_total, $articles_total);
            $this->inf_total = self::getTopPercentage($more_influential_total, $articles_total);
        }

        public function calculatePyramidStatisticsJournal() {
            // COUNT PYRAMID STATICS WITH MySQL
            // // count all articles in the same journal
            // $articles_in_journal = Article::find()->where(['journal' => $this->journal])->count();
            // $more_popular_in_journal = Article::find()->where(['journal' => $this->journal])->andWhere(['>=','attrank', $this->attrank])->count();
            // $more_influential_in_journal = Article::find()->where(['journal' => $this->journal])->andWhere(['>=','pagerank', $this->pagerank])->count();

            if ($this->journal) {
                $query = Yii::$app->solr->createSelect();
                $query->createFilterQuery('journal_filter')->setQuery('journal:' . $query->getHelper()->escapePhrase($this->journal));
                $query->setRows(0);
                $result = Yii::$app->solr->select($query);
                $articles_in_journal = $result->getData()['response']['numFound'];

                $query = Yii::$app->solr->createSelect();
                $query->createFilterQuery('pop_filter')->setQuery('popularity:[' . $this->attrank . ' TO *]');
                $query->createFilterQuery('journal_filter')->setQuery('journal:' . $query->getHelper()->escapePhrase($this->journal));
                $query->setRows(0);
                $result = Yii::$app->solr->select($query);
                $more_popular_in_journal = $result->getData()['response']['numFound'];

                $query = Yii::$app->solr->createSelect();
                $query->createFilterQuery('infl_filter')->setQuery('influence:[' . $this->pagerank . ' TO *]');
                $query->createFilterQuery('journal_filter')->setQuery('journal:' . $query->getHelper()->escapePhrase($this->journal));
                $query->setRows(0);
                $result = Yii::$app->solr->select($query);
                $more_influential_in_journal = $result->getData()['response']['numFound'];

                $query = Yii::$app->solr->createSelect();
                $query->createFilterQuery('imp_filter')->setQuery('impulse:[' . $this->{'3y_cc'} . ' TO *]');
                $query->createFilterQuery('journal_filter')->setQuery('journal:' . $query->getHelper()->escapePhrase($this->journal));
                $query->setRows(0);
                $result = Yii::$app->solr->select($query);
                $more_impulsive_in_journal = $result->getData()['response']['numFound'];

                $query = Yii::$app->solr->createSelect();
                $query->createFilterQuery('cc_filter')->setQuery('citation_count:[' . $this->{'citation_count'} . ' TO *]');
                $query->createFilterQuery('journal_filter')->setQuery('journal:' . $query->getHelper()->escapePhrase($this->journal));
                $query->setRows(0);
                $result = Yii::$app->solr->select($query);
                $more_cc_in_journal = $result->getData()['response']['numFound'];

                // calculate percentages
                $this->inf_journal = self::getTopPercentage($more_influential_in_journal, $articles_in_journal);
                $this->pop_journal = self::getTopPercentage($more_popular_in_journal, $articles_in_journal);
                $this->imp_journal = self::getTopPercentage($more_impulsive_in_journal, $articles_in_journal);
                $this->cc_journal = self::getTopPercentage($more_cc_in_journal, $articles_in_journal);
            }
        }

        public function calculateJournalClasses() {
            $this->calculatePyramidStatisticsJournal();

            if ($this->journal) {
                // calculate classes
                $this->inf_journal_class = SearchForm::transformPercentageToClass($this->inf_journal);
                $this->pop_journal_class = SearchForm::transformPercentageToClass($this->pop_journal);
                $this->imp_journal_class = SearchForm::transformPercentageToClass($this->imp_journal);
                $this->cc_journal_class = SearchForm::transformPercentageToClass($this->cc_journal);
            }
        }

        public function calculateCitationHistory() {
            $article_citation_history = self::findOne($this->internal_id)->getCitationHistory()->asArray()->all();

            // if we do not have the publication year && the article has citations
            // then we remove the fist year (year = 0) from the citation history
            // and display the citation history normally, starting from the first year that has citations
            if (empty($this->year) && sizeof($article_citation_history) > 1) {
                array_shift($article_citation_history);
            }

            $article_years = array_column($article_citation_history, 'year');
            $article_citations = array_column($article_citation_history, 'cc');

            $domain_min_x = min($article_years);
            $domain_max_x = max($article_years);
            $domain_max_y = max($article_citations);

            //Fix up the citation history array of the article to be correctly displayed.
            //a. add zero cc on starting and final year
            //b. add zero cc's on missing years
            //Create an array with the range of years for the particular article
            $years_range = range($domain_min_x, $domain_max_x);
            //Years that are in the range, and DO have cc values
            $years_in_range = [];
            //Record the years that DO have values
            foreach ($article_citation_history as $entry) {
                $year = $entry['year'];
                array_push($years_in_range, $year);
            }
            //Find the missing years
            $years_missing = array_diff($years_range, $years_in_range);
            //Add a record with zero CC at each missing year
            foreach ($years_missing as $missing_year) {
                $missing_year_offset = array_search($missing_year, $years_range);
                array_splice($article_citation_history, $missing_year_offset, 0, [['year' => $missing_year, 'cc' => 0]]);
            }

            //Add first record at cc = 0 regardless of other values, to correctly close the area
            $first_record = $article_citation_history[0];
            $first_record['cc'] = 0;
            array_unshift($article_citation_history, $first_record);

            //Add final record at cc = 0 regardless of others to correctly close the line area
            array_push($article_citation_history, ['year' => $domain_max_x, 'cc' => 0]);

            //Dummy array of paper citation histories. Will only contain one history
            $this->citation_history = [$this->internal_id => $article_citation_history];

            //See how many years (age) we need to compare to avg influential paper
            $paper_age = count($article_citation_history);
            //Get avg influential paper history
            $avg_exceptional_paper_history = PaperCitationHistories::find()->select(['internal_id', 'cc', "(year + ${domain_min_x}) as year"])->where(['internal_id' => -1])->orderBy('year ASC')->limit($paper_age - 2)->asArray()->all();
            array_push($avg_exceptional_paper_history, ['year' => $avg_exceptional_paper_history[count($avg_exceptional_paper_history) - 1]['year'], 'cc' => 0]);
            array_unshift($avg_exceptional_paper_history, ['year' => $domain_min_x, 'cc' => 0]);
            //Get max of avg influential paper
            $max_y_inf = max(array_column($avg_exceptional_paper_history, 'cc'));
            $domain_max_y = $max_y_inf > $domain_max_y ? $max_y_inf : $domain_max_y;

            $avg_substantial_paper_history = PaperCitationHistories::find()->select(['internal_id', 'cc', "(year + ${domain_min_x}) as year"])->where(['internal_id' => -10])->orderBy('year ASC')->limit($paper_age - 2)->asArray()->all();
            array_push($avg_substantial_paper_history, ['year' => $avg_substantial_paper_history[count($avg_substantial_paper_history) - 1]['year'], 'cc' => 0]);
            array_unshift($avg_substantial_paper_history, ['year' => $domain_min_x, 'cc' => 0]);
            //Get max of avg influential paper
            $max_y_inf = max(array_column($avg_substantial_paper_history, 'cc'));
            $domain_max_y = $max_y_inf > $domain_max_y ? $max_y_inf : $domain_max_y;
            //echo "New max = $domain_max_y<br>";
            //echo "Max inf: $max_y_inf<br>";

            //Add to examined histories
            $this->citation_history['avg_exceptional'] = $avg_exceptional_paper_history;
            $this->citation_history['avg_substantial'] = $avg_substantial_paper_history;

            // $this->citation_history = json_encode($this->citation_history);
            //print_r($this->paper_citation_histories);

            return [
            'xmin' => $domain_min_x,
            'xmax' => $domain_max_x,
            'ymax' => $domain_max_y,
        ];
        }

        public function formatDetails() {
            // authors
            if (substr($this->authors, 0, 7) == 'unknown' || trim($this->authors) == '') {
                $this->authors = 'N/A';
            }

            // abstract
            if (trim($this->abstract) == '') {
                $this->abstract = 'N/A';
            } elseif (strlen($this->abstract) > 550) {
                $more = ! empty($this->doi)
                    ? '... <a href="https://doi.org/' . $this->doi . '" target="_blank" class="text-custom-color">(read more)</a>'
                    : '...';
                $this->abstract = substr($this->abstract, 0, 550) . $more;
            }
        }

        public function getTopics() {
            // get topics and their weights for topics chart
            $weights = (new \yii\db\Query())
                ->select(['topic_id AS label', 'weight AS value'])
                ->from('papers_to_topics_new')
                ->where(['paper_id' => $this->internal_id])
                ->orderBy(['weight' => SORT_DESC])
                ->all();

            // keep topic ids for second query
            $topic_ids = array_column($weights, 'label');

            $colors = ['#94d194', '#bce8f1', '#f2dede', '#B0B0B0'];
            $weights_sum = 0;

            foreach ($weights as $key => $value) {
                $weights[$key]['label'] = 'Topic ' . $weights[$key]['label'];
                $weights[$key]['color'] = $colors[$key];
                $weights[$key]['value'] = doubleval($weights[$key]['value']);
                $weights_sum += $value['value'];
            }

            array_push($weights, ['label' => 'Other', 'value' => (1 - $weights_sum), 'color' => $colors[3]]);

            // get topic terms and their weights for tag clouds

            $tags_arr = (new \yii\db\Query())
                ->select(['topic_id', 'token', 'weight'])
                ->from('topics_to_tokens_new')
                ->where(['topic_id' => $topic_ids])
                ->all();

            $begin_colors = ['449D44', '31708f', 'a94442'];
            $end_colors = ['94d194', 'bce8f1', 'f2dede'];
            $panel_class = ['panel-success', 'panel-info', 'panel-danger'];
            $btn_class = ['btn-success', 'btn-info', 'btn-danger'];

            $tags = [];

            foreach ($topic_ids as $index => $topic_id) {
                $tags[$topic_id]['beginColor'] = $begin_colors[$index];
                $tags[$topic_id]['endColor'] = $end_colors[$index];
                $tags[$topic_id]['panelClass'] = $panel_class[$index];
                $tags[$topic_id]['btnClass'] = $btn_class[$index];
                $tags[$topic_id]['tags'] = [];
            }

            foreach ($tags_arr as $row) {
                $tags[$row['topic_id']]['tags'][$row['token']] = ['weight' => $row['weight']];
            }

            return [
            'ids' => $topic_ids,
            'weights' => $weights,
            'tags' => $tags,
        ];
        }

        private static function bibtexCacheKey(string $doi): string {
            return 'bibtex_v1_' . md5(strtolower(trim($doi)));
        }

        public static function getBibtex($doi) {
            $doiStr = trim((string) $doi);
            $cache = Yii::$app ? Yii::$app->cache : null;
            if ($cache !== null && $doiStr !== '') {
                $cached = $cache->get(self::bibtexCacheKey($doiStr));
                if (is_string($cached) && $cached !== '') {
                    return $cached;
                }
            }

            $headers = [
                'Accept: application/x-bibtex; charset=utf-8',
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://doi.org/' . $doi);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_ENCODING, '');
            if (defined('CURL_HTTP_VERSION_2TLS')) {
                curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2TLS);
            }
            $server_output = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($server_output === false || $server_output === '') {
                return 'BibTeX not available for this DOI.';
            }

            $trimmed = trim((string) $server_output);
            if ($cache !== null && $doiStr !== '' && $httpCode >= 200 && $httpCode < 300 && strpos($trimmed, '@') === 0) {
                $cache->set(self::bibtexCacheKey($doiStr), $server_output, 2592000);
            }

            return $server_output;
        }

        public static function formatBibtexHtml($bibtex) {
            // Escape first so modal .html() injection cannot run untrusted markup.
            $bibtex = Html::encode((string) $bibtex);

            // add new line before each comma
            $bibtex = str_replace(',', ',<br/><span class="tab"></span>', $bibtex);

            // if last char is '}', add a new line before it
            $last_char = substr($bibtex, -1);

            if ($last_char === '}') {
                $bibtex = substr($bibtex, 0, -1) . '<br/>}';
            }

            return $bibtex;
        }

        public static function getBibtexBatch(array $dois, int $concurrency = 25): array {
            $uniqueDois = array_values(array_unique(array_filter(array_map('strval', $dois), static function ($d) {
                return trim($d) !== '';
            })));
            if (empty($uniqueDois)) {
                return [];
            }

            $cache = Yii::$app ? Yii::$app->cache : null;
            $results = [];
            $uncachedDois = [];

            foreach ($uniqueDois as $doi) {
                if ($cache !== null) {
                    $cached = $cache->get(self::bibtexCacheKey($doi));
                    if (is_string($cached) && $cached !== '') {
                        $results[$doi] = trim($cached);
                        continue;
                    }
                }
                $uncachedDois[] = $doi;
            }

            if (empty($uncachedDois)) {
                return $results;
            }

            $headers = [
                'Accept: application/x-bibtex; charset=utf-8',
            ];
            $mh = curl_multi_init();
            if (defined('CURLMOPT_PIPELINING') && defined('CURLPIPE_MULTIPLEX')) {
                curl_multi_setopt($mh, CURLMOPT_PIPELINING, CURLPIPE_MULTIPLEX);
            }

            $activeHandles = [];
            $queue = $uncachedDois;
            $maxConcurrent = max(1, $concurrency);

            $addNext = static function () use (&$queue, &$activeHandles, $mh, $headers, $maxConcurrent) {
                while (count($activeHandles) < $maxConcurrent && ! empty($queue)) {
                    $doi = array_shift($queue);
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, 'https://doi.org/' . $doi);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                    curl_setopt($ch, CURLOPT_ENCODING, '');
                    if (defined('CURL_HTTP_VERSION_2TLS')) {
                        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2TLS);
                    }
                    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                    curl_multi_add_handle($mh, $ch);
                    $activeHandles[(int) $ch] = ['ch' => $ch, 'doi' => $doi];
                }
            };

            $addNext();

            do {
                do {
                    $status = curl_multi_exec($mh, $running);
                } while ($status === CURLM_CALL_MULTI_PERFORM);

                while ($info = curl_multi_info_read($mh)) {
                    $ch = $info['handle'];
                    $key = (int) $ch;
                    $doi = $activeHandles[$key]['doi'] ?? null;
                    $output = curl_multi_getcontent($ch);
                    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_multi_remove_handle($mh, $ch);
                    curl_close($ch);
                    unset($activeHandles[$key]);

                    if ($doi !== null) {
                        $trimmed = is_string($output) ? trim($output) : '';
                        if ($httpCode >= 200 && $httpCode < 300 && $trimmed !== '' && strpos($trimmed, '@') === 0) {
                            $results[$doi] = $trimmed;
                            if ($cache !== null) {
                                $cache->set(self::bibtexCacheKey($doi), $trimmed, 2592000);
                            }
                        } else {
                            $results[$doi] = null;
                        }
                    }

                    $addNext();
                }

                if ($running) {
                    curl_multi_select($mh, 0.05);
                }
            } while ($running || ! empty($activeHandles));

            curl_multi_close($mh);

            return $results;
        }

        /**
         * Escape braces so fallback field values stay valid BibTeX.
         */
        private static function escapeBibtexValue(string $value): string {
            return str_replace(['{', '}'], ['\\{', '\\}'], $value);
        }

        public static function buildFallbackBibtex(array $paper): string {
            $id = (int) ($paper['paper_id'] ?? $paper['internal_id'] ?? 0);
            $year = ! empty($paper['year']) ? (string) $paper['year'] : '';
            $key = 'bip_' . ($id > 0 ? $id : uniqid());
            $fields = [];
            if (! empty($paper['title'])) {
                $fields[] = 'title = {' . self::escapeBibtexValue(trim((string) $paper['title'])) . '}';
            }
            if (! empty($paper['authors'])) {
                $authors = implode(' and ', array_filter(array_map('trim', preg_split('/\s*;\s*/', (string) $paper['authors']))));
                if ($authors !== '') {
                    $fields[] = 'author = {' . self::escapeBibtexValue($authors) . '}';
                }
            }
            if (! empty($paper['journal'])) {
                $fields[] = 'journal = {' . self::escapeBibtexValue(trim((string) $paper['journal'])) . '}';
            }
            if ($year !== '') {
                $fields[] = 'year = {' . self::escapeBibtexValue($year) . '}';
            }
            if (! empty($paper['resolved_doi'])) {
                $fields[] = 'doi = {' . self::escapeBibtexValue(trim((string) $paper['resolved_doi'])) . '}';
            }

            return '@article{' . $key . ', ' . implode(', ', $fields) . '}';
        }

        public static function getPDFLink($doi) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.unpaywall.org/v2/' . $doi . '?email=diwis@imis.athena-innovation.gr');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            $server_output = curl_exec($ch);
            curl_close($ch);

            $data = json_decode($server_output, true);

            $pdf_link = null;

            if (isset($data['best_oa_location']['url_for_pdf'])) {
                $pdf_link = $data['best_oa_location']['url_for_pdf'];

                // add pdf link in the database
            // $command = Yii::$app->db->createCommand();
            // $command->update('pmc_paper', [ 'pdf_link' => $this->pdf_link ], [ 'doi' => $doi ])->execute();
            }

            return $pdf_link;
        }

        public static function validatePDFLink($pdfUrl) {
            $ch = curl_init($pdfUrl);

            curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request only
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);

            // recommended
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');

            curl_exec($ch);

            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

            curl_close($ch);

            if (
                $httpCode === 200 &&
                $contentType &&
                (
                    stripos($contentType, 'application/pdf') !== false ||
                    stripos($contentType, 'application/octet-stream') !== false
                )
            ) {
                return true;
            }

            return false;
        }

        // DEPRECATED
        // public static function getMendeleyAccessToken() {

        //     $data=
        //     [
        //         'grant_type' => 'client_credentials',
        //         'scope' => 'all',
        //         'client_id' => '7518',
        //         'client_secret' => '5QC9GGdpwqOMOwlc'
        //     ];

        //     $client = new Client(['baseUrl' => 'https://api.mendeley.com']);
        //     $response = $client->createRequest()
        //                         ->setMethod('POST')
        //                         ->addHeaders(['Content-Type'=>'application/x-www-form-urlencoded'])
        //                         ->setUrl('oauth/token')
        //                         ->setData($data)
        //                         ->send();

        //     if (!$response->getIsOk())
        //     {
        //         return NULL;
        //     }

        //     return $response->data['access_token'];
        // }

        // DEPRECATED
        // public function getMendeleyReaders($access_token, $doi) {

        //     // first request catalog_id based on doi
        //     $data = [
        //         'doi' => $doi,
        //         'access_token' => $access_token,
        //     ];

        //     $client = new Client(['baseUrl' => 'https://api.mendeley.com']);
        //     $response = $client->createRequest()
        //                         ->setMethod('GET')
        //                         ->addHeaders(['Accept' => 'application/vnd.mendeley-document-lookup.1+json'])
        //                         ->setUrl('metadata')
        //                         ->setData($data)
        //                         ->send();

        //     if (!$response->getIsOk() || !isset($response->data['catalog_id'])) {
        //         return 0;
        //     }

        //     // based on catalog_id, request catalog stats info
        //     $data = [
        //         'view' => 'stats',
        //         'access_token' => $access_token,
        //     ];

        //     $response = $client->createRequest()
        //                         ->setMethod('GET')
        //                         ->setUrl('catalog/' . $response->data['catalog_id'])
        //                         ->setData($data)
        //                         ->send();

        //     if (!$response->getIsOk()) {
        //         return 0;
        //     }

        //     return $response->data;
        // }

        public static function roundUpToNearestMagnitude($n) {
            if ($n == 0) {
                return 1;
            }
            $log = log10(abs($n));

            $decimalPlaces = (($log > 0)) ? (ceil($log)) : (floor($log) + 1);
            $rounded = pow(10, $decimalPlaces);

            return $rounded;
        }

        public function caclulateLikes($internal_id) {
            $this->likes = UsersLikes::getArticleLikePercentage($internal_id);
        }

        public static function getCitationsCount() {
            return (new \yii\db\Query())->from('citation_graph')->count();
        }

        public function calculateChartData() {
            if (! isset($this->pop_class)) {
                return;
            }

            // overall chart data
            $overall_chart_data = ChartData::calculate($this->pop_class, $this->inf_class, $this->imp_class, $this->cc_class);
            $this->chart_data['overall'] = $overall_chart_data;

            // concept-based chart data
            $concept_chart_data = ChartData::calculateForConcepts($this->concepts);
            $this->chart_data = array_merge($this->chart_data, $concept_chart_data);
        }

        /**
         * Get the DOI from the pids relationship.
         * @return string|null The DOI value or null if not found
         */
        public function getDoiFromPids() {
            if (! $this->pids) {
                return null;
            }

            $fallback = null;

            foreach ($this->pids as $pid) {
                if ($pid->pid_type !== 'doi' || $pid->doi === null || $pid->doi === '') {
                    continue;
                }

                // Prefer the version-of-record DOI over the DataCite arXiv DOI.
                if (! preg_match('/^10\.48550\/arxiv\./i', $pid->doi)) {
                    return $pid->doi;
                }

                if ($fallback === null) {
                    $fallback = $pid->doi;
                }
            }

            return $fallback;
        }

        /**
         * ICC score for ImpactIcons: always set for software (0 if no software_metadata); null otherwise.
         *
         * @param int|string|null $type Work type (2 = software)
         * @param array|null $softwareMetadata From software_metadata / getCodeRepoUrls
         */
        public static function resolveIndirectCcScore($type, $softwareMetadata = null): ?int {
            if ((string) $type !== '2') {
                return null;
            }

            if (is_array($softwareMetadata) && array_key_exists('indirect_cc', $softwareMetadata)) {
                return (int) $softwareMetadata['indirect_cc'];
            }

            return 0;
        }

        /**
         * Distinct code-repository URLs from attached software metadata.
         *
         * @param array|null $softwareMetadata
         * @return string[]
         */
        public static function softwareCodeRepos($softwareMetadata): array {
            if (! is_array($softwareMetadata)) {
                return [];
            }

            if (! empty($softwareMetadata['code_repos']) && is_array($softwareMetadata['code_repos'])) {
                return array_values(array_filter(array_map('strval', $softwareMetadata['code_repos'])));
            }

            $codeRepo = trim((string) ($softwareMetadata['code_repo'] ?? ''));

            return $codeRepo !== '' ? [$codeRepo] : [];
        }

        /**
         * Identity of a software repository URL. Versioned browse paths such as
         * /tree/v1.0 collapse to the same repository.
         */
        public static function canonicalSoftwareRepoKey($url): ?string {
            $url = trim((string) $url);

            if ($url === '') {
                return null;
            }

            $normalized = Apicuron::normalizeRepoUrl($url);

            if ($normalized === null) {
                return strtolower($url);
            }

            $normalized = preg_replace(
                '~/(?:-/)?(?:tree|blob|raw|commit|commits|releases|tags|archive|src)/.*$~i',
                '',
                $normalized
            );

            return rtrim((string) $normalized, '/');
        }

        /**
         * Display URL for a software repository: the canonical repo root when the
         * value is a URL, otherwise the original text.
         */
        public static function canonicalSoftwareRepoUrl($url): ?string {
            $url = trim((string) $url);

            if ($url === '') {
                return null;
            }

            if (preg_match('~^git@([^:]+):(.+)$~i', $url, $m)) {
                $url = 'https://' . $m[1] . '/' . $m[2];
            }

            $url = preg_replace('~\.git$~i', '', $url);
            $url = preg_replace('~[?#].*$~', '', (string) $url);
            $url = rtrim((string) $url, '/');
            $url = preg_replace(
                '~/(?:-/)?(?:tree|blob|raw|commit|commits|releases|tags|archive|src)/.*$~i',
                '',
                $url
            );
            $url = rtrim((string) $url, '/');

            if (preg_match('~^https?://~i', $url)) {
                return $url;
            }

            return $url !== '' ? $url : null;
        }

        /**
         * Software papers whose code repository matches one of the given URLs.
         *
         * @param string[] $repoUrls
         * @return array<string, array<int, array{internal_id:int, dois_num:int}>> canonical repo key => papers
         */
        public static function softwarePapersByRepoUrls(array $repoUrls): array {
            $keys = [];

            foreach ($repoUrls as $repoUrl) {
                $key = self::repositoryMatchKey($repoUrl);

                if ($key !== null) {
                    $keys[$key] = true;
                }
            }

            if (empty($keys)) {
                return [];
            }

            $rows = (new \yii\db\Query())
                ->select(['sm.paper_id', 'sm.code_repo', 'p.dois_num', 'p.type'])
                ->from(['sm' => 'software_metadata'])
                ->innerJoin(['p' => 'pmc_paper'], 'p.internal_id = sm.paper_id')
                ->where(['sm.code_repo' => array_keys($keys)])
                ->andWhere(['p.type' => 2])
                ->all();

            $papersByKey = [];

            foreach ($rows as $row) {
                $key = $row['code_repo'] ?? null;

                if ($key === null || ! isset($keys[$key])) {
                    continue;
                }

                $paperId = (int) $row['paper_id'];
                $papersByKey[$key][$paperId] = [
                    'internal_id' => $paperId,
                    'dois_num' => (int) ($row['dois_num'] ?? 0),
                ];
            }

            foreach ($papersByKey as $key => $papers) {
                $papersByKey[$key] = array_values($papers);
            }

            return $papersByKey;
        }

        /**
         * Canonical repository key used for ORCID matching. Non-repository URLs are ignored.
         */
        public static function repositoryMatchKey($url): ?string {
            $url = trim((string) $url);

            if ($url === '' || ! preg_match('~^https?://~i', $url)) {
                if (preg_match('~^(github\.com|gitlab\.com|bitbucket\.org|codeberg\.org)/~i', $url)) {
                    $url = 'https://' . $url;
                } else {
                    return null;
                }
            }

            $key = self::canonicalSoftwareRepoKey($url);

            if ($key === null || ! preg_match('~^https?://([^/]+)/([^/]+)/([^/]+)~i', $key, $m)) {
                return null;
            }

            $host = strtolower($m[1]);

            if (str_starts_with($host, 'www.')) {
                $host = substr($host, 4);
            }

            $ignoredHosts = [
                'doi.org',
                'dx.doi.org',
                'zenodo.org',
                'orcid.org',
                'hdl.handle.net',
                'pubmed.ncbi.nlm.nih.gov',
                'www.ncbi.nlm.nih.gov',
                'apicuron.org',
            ];

            if (in_array($host, $ignoredHosts, true)) {
                return null;
            }

            return $key;
        }

        /**
         * Attaches code_repo, license, version, main_tech, source and indirect_cc from software_metadata.
         * When a paper has several metadata rows, every distinct repository is kept.
         * Software works (type 2) without a metadata row still get software_metadata.indirect_cc = 0.
         *
         * @param array $rows Array of rows, each row must have an 'internal_id' key
         * @return array The same rows array with software_metadata attached to each row
         */
        public static function getCodeRepoUrls($rows) {
            if (empty($rows)) {
                return [];
            }

            $internal_ids = array_filter(array_column($rows, 'internal_id'));

            if (empty($internal_ids)) {
                return $rows;
            }

            $metadata_rows = (new \yii\db\Query())
                ->select(['paper_id', 'code_repo', 'license', 'version', 'main_tech', 'source', 'indirect_cc'])
                ->from('software_metadata')
                ->where(['paper_id' => $internal_ids])
                ->orderBy(['id' => SORT_ASC])
                ->all();

            // Create a single mapping indexed by paper_id containing all fields
            $metadata_by_id = [];
            $seen_repo_keys = [];

            foreach ($metadata_rows as $metadata) {
                $paper_id = $metadata['paper_id'];

                if (! isset($metadata_by_id[$paper_id])) {
                    $metadata_by_id[$paper_id] = [
                        'code_repo' => null,
                        'code_repos' => [],
                        'license' => null,
                        'version' => null,
                        'main_tech' => null,
                        'source' => null,
                        'indirect_cc' => 0,
                    ];
                    $seen_repo_keys[$paper_id] = [];
                }

                $repoUrl = self::canonicalSoftwareRepoUrl($metadata['code_repo'] ?? null);
                $repoKey = self::canonicalSoftwareRepoKey($metadata['code_repo'] ?? null);

                if ($repoUrl !== null && $repoKey !== null && ! isset($seen_repo_keys[$paper_id][$repoKey])) {
                    $seen_repo_keys[$paper_id][$repoKey] = true;
                    $metadata_by_id[$paper_id]['code_repos'][] = $repoUrl;
                }

                if ($metadata_by_id[$paper_id]['code_repo'] === null && $repoUrl !== null) {
                    $metadata_by_id[$paper_id]['code_repo'] = $repoUrl;
                }

                if (! empty($metadata['license'])) {
                    $metadata_by_id[$paper_id]['license'] = $metadata['license'];
                }

                if (! empty($metadata['version'])) {
                    $metadata_by_id[$paper_id]['version'] = $metadata['version'];
                }

                if (! empty($metadata['main_tech'])) {
                    $metadata_by_id[$paper_id]['main_tech'] = $metadata['main_tech'];
                }

                if (! empty($metadata['source'])) {
                    $metadata_by_id[$paper_id]['source'] = $metadata['source'];
                }

                if (isset($metadata['indirect_cc'])) {
                    $metadata_by_id[$paper_id]['indirect_cc'] = max(
                        (int) $metadata_by_id[$paper_id]['indirect_cc'],
                        (int) $metadata['indirect_cc']
                    );
                }
            }

            $emptySoftwareMetadata = [
                'code_repo' => null,
                'code_repos' => [],
                'license' => null,
                'version' => null,
                'main_tech' => null,
                'source' => null,
                'indirect_cc' => 0,
            ];

            // Attach metadata to rows
            foreach ($rows as &$row) {
                $internal_id = $row['internal_id'] ?? null;

                if ($internal_id && isset($metadata_by_id[$internal_id])) {
                    $row['software_metadata'] = $metadata_by_id[$internal_id];
                } elseif ((string) ($row['type'] ?? '') === '2') {
                    $row['software_metadata'] = $emptySoftwareMetadata;
                }
            }

            return $rows;
        }
    }
