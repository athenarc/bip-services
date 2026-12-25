<?php

namespace app\controllers;

use app\components\ArticleHelper;
use app\components\SummaryFormatter;
use app\models\AdminOptions;
use app\models\Article;
use app\models\AuthorPaperFetcher;
use app\models\ChangePasswordForm;
use app\models\Concepts;
use app\models\ContactForm;
use app\models\FeedbackForm;
use app\models\GraphConnectionFactory;
use app\models\Indicators;
use app\models\Involvement;
use app\models\LikeDislikeAnnotations;
use app\models\LikeDislikeRecords;
use app\models\LoginForm;
use app\models\LogoVersion;
use app\models\OpenaireArticle;
use app\models\Orcid;
use app\models\PassresetForm;
use app\models\PmcPaperPids;
use app\models\PreviousUrlChecker;
use app\models\ReadingList;
use app\models\ReadingListPaper;
use app\models\Relations;
use app\models\RequestresetForm;
use app\models\Researcher;
use app\models\Scholar;
use app\models\ScholarSearchForm;
use app\models\SearchForm;
use app\models\SignupForm;
use app\models\Spaces;
use app\models\SpacesAnnotations;
use app\models\SummaryUsage;
use app\models\SurveyCreditsForm;
use app\models\TagsToPapers;
use app\models\User;
use app\models\UsersLikes;
use Yii;
use yii\data\Pagination;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\Cookie;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class SiteController extends BaseController {
    public $enableCsrfValidation = false;

    public function behaviors() {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                //    'logout' => ['post'],
                ],
            ],
        ];
    }

    public function actions() {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     *
     * @author Thanasis Vergoulis
     */
    public function actionIndex() {
        // POST request handling

        //If the post keyword parameter signifying a search has been set, we redirect to prettyUrl GET link
        if (Yii::$app->request->post('keywords') !== null) {
            // space
            $space_url_suffix = Yii::$app->request->post('space_url_suffix');
            $space_model = Spaces::fetchSpacesBySuffix($space_url_suffix);
            $space_model->prepareForRequest();

            // ordering, relevance, keywords
            $keywords = trim(Yii::$app->request->post('keywords'), ' ');
            $ordering = Yii::$app->request->post('ordering');
            $user = User::findOne(Yii::$app->user->id);
            // Determine the relevance setting:
            // - If a space is selected ($space_url_suffix), use the space's relevance
            // - Otherwise, if a user is logged in, use the user's keyword relevance
            // - If neither, default to combined ranking
            $relevance = ($space_url_suffix) ? $space_model->relevance : (($user) ? $user->getKeywordRelevance() : 'combined');

            if ($ordering == 'year') {
                $relevance = 'impact';
            }

            $post_data_all = Yii::$app->request->post();
            $post_request_array = [
                'ordering' => $ordering,
                'relevance' => $relevance,
            ];

            // Filter values handling
            // check if the filters are present, by checking if one of them is present i.e popularity
            if (array_key_exists('popularity', $post_data_all)) {
                $clear_all = Yii::$app->request->post('clear_all');

                // if clear_all, all filter values will be taken from the current space model
                if (! $clear_all) {
                    // append the filter variables to post_request_array

                    // using array_values for reindexing after array_filter, to make possible the comparison with the space model
                    $post_request_array['topics'] = array_values(array_filter($post_data_all['topics'] ?? []));
                    $post_request_array['start_year'] = $post_data_all['start_year'];
                    $post_request_array['end_year'] = $post_data_all['end_year'];
                    $post_request_array['popularity'] = $post_data_all['popularity'];
                    $post_request_array['influence'] = $post_data_all['influence'];
                    $post_request_array['impulse'] = $post_data_all['impulse'];
                    $post_request_array['cc'] = $post_data_all['cc'];
                    // if no checkbox is selected (type, is_oa, pubmed_types, etc.), it will not be present in the POST request
                    $post_request_array['type'] = $post_data_all['type'] ?? [];
                    $post_request_array['is_oa'] = $post_data_all['is_oa'] ?? [];
                    $rawPubmed = $post_data_all['pubmed_types'] ?? [];
                    if (is_array($rawPubmed)) {
                        $post_request_array['pubmed_types'] = array_values(array_filter($rawPubmed));
                    } else {
                        $post_request_array['pubmed_types'] = $rawPubmed !== '' ? explode(',', (string) $rawPubmed) : [];
                    }
                    // annotations comes directly from the form (combines -1 for enable all and annotation IDs)
                    $post_request_array['annotations'] = array_values(array_filter($post_data_all['annotations'] ?? []));
                    $post_request_array['annotation_values'] = array_values(array_filter(
                        $post_data_all['annotation_values'] ?? []
                    ));
                }
            }

            // create the array that will be used for the GET redirection.
            // contains values that appear in both post_request_array and space_model, and are different in the post request.
            $get_request_array = Spaces::fetchGetRequestArray($space_model, $post_request_array);

            // append keywords and space
            $get_request_array['keywords'] = $keywords;
            $get_request_array['space_url_suffix'] = $space_url_suffix;
            $get_request_array['provided_by'] = $post_data_all['provided_by'] ?? [];

            $pageSize = SearchForm::resolvePageSize($post_data_all['per-page'] ?? null);
            if ($pageSize !== 20) {
                $get_request_array['per-page'] = $pageSize;
            }

            //Redirect to same action but with parameters in prettyURL format!
            return $this->redirect(Url::to(array_merge(['site/index'], $get_request_array)));
        }

        // GET request handling
        // cases:
        // - the search page loads from url
        // - redirection from a search keyword that gets submitted as a POST request

        [ $results, $search_model, $space_model ] = $this->doSearch();

        // Fetch synonyms for annotations with search expansion enabled
        $synonyms_data = ['synonyms_expansions' => []];

        if (! empty($search_model->keywords)) {
            $synonyms_data = Spaces::fetchSynonyms($search_model->keywords, $space_model);
        }

        [ $user_votes, $own_reading_lists, $paper_reading_list_ids ] = $this->buildFinderResultExtras(
            $results['rows'] ?? [],
            $search_model,
            $space_model
        );

        Url::remember();

        $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');
        $articlesCount = Article::find()->count();
        $keywords = Yii::$app->request->get('keywords');

        $researcher_count = 0;

        if (! empty($keywords)) {
            $search_model_researcher = new ScholarSearchForm($keywords, 'name');
            $scholar_results = $search_model_researcher->search();
            $researcher_count = count($scholar_results['rows']);
        }

        return $this->render('index', [
            'model' => $search_model,
            'space_model' => $space_model,
            'results' => $results,
            'impact_indicators' => $impact_indicators,
            'researcher_count' => $researcher_count,
            'articlesCount' => $articlesCount,
            'user_votes' => $user_votes,
            'synonyms_expansions' => $synonyms_data['synonyms_expansions'] ?? [],
            'own_reading_lists' => $own_reading_lists,
            'paper_reading_list_ids' => $paper_reading_list_ids,
        ]);
    }

    public function doSearch() {
        // prepare search params and models
        [ $search_model, $space_model ] = $this->prepareSearchModels();

        // perform actual search
        $results = $search_model->search();

        return [
            $results,
            $search_model,
            $space_model,
        ];
    }

    /**
     * Returns the top topic facets for the current search results.
     *
     * This action is called via AJAX from the search results page to display
     * the most common topics (concepts) found in the current search results.
     * The results are filtered by the current search query parameters.
     *
     * Route: /site/get-top-topics
     * Called from: web/js/topicsInResults.js
     *
     * @return string HTML partial view containing the top topics list
     */
    public function actionGetTopTopics() {
        // prepare search params and models
        [ $search_model, $space_model ] = $this->prepareSearchModels();

        // perform facet search query
        $top_topics = $search_model->getTopicsFacet();

        // render top topics using partial view
        return $this->renderPartial('top_topics', [
            'top_topics' => $top_topics,
        ]);
    }

    /**
     * Ajax: Finder Solr-backed facets (topics, pubmed types, type, is_oa, …)
     * with limit + optional contains.
     *
     * GET/POST params: field=topics|pubmed_types|type|is_oa, limit (default 5), q (contains, optional)
     */
    public function actionAjaxFinderFacets() {
        Yii::$app->response->format = Response::FORMAT_JSON;

        [ $search_model, $space_model ] = $this->prepareSearchModels();
        $field = (string) Yii::$app->request->get('field', Yii::$app->request->post('field', ''));
        $limit = (int) Yii::$app->request->get('limit', Yii::$app->request->post('limit', 5));
        $limit = max(1, min(100, $limit));
        $contains = trim((string) Yii::$app->request->get('q', Yii::$app->request->post('q', '')));
        $contains = $contains !== '' ? $contains : null;

        try {
            if ($field === 'topics') {
                $facet = $search_model->getFieldFacet('concepts', $limit, $contains, 'topics_filter');
                $options = [];
                foreach ($facet['counts'] as $value => $count) {
                    $options[] = [
                        'value' => (string) $value,
                        'label' => (string) $value,
                        'count' => (int) $count,
                    ];
                }

                return [
                    'success' => true,
                    'field' => 'topics',
                    'options' => $options,
                    'has_more' => $facet['has_more'],
                ];
            }

            if ($field === 'pubmed_types') {
                if ($space_model && isset($space_model->url_suffix) && ! $space_model->has_pubmed_types) {
                    return ['success' => true, 'field' => 'pubmed_types', 'options' => [], 'has_more' => false];
                }
                $facet = $search_model->getPubmedTypesFacet($limit, $contains);
                $labels = Yii::$app->params['pubmed_types_fields'] ?? [];
                $options = [];
                foreach ($facet['counts'] as $value => $count) {
                    $key = (string) $value;
                    $options[] = [
                        'value' => $key,
                        'label' => (string) ($labels[$key] ?? $key),
                        'count' => (int) $count,
                    ];
                }

                return [
                    'success' => true,
                    'field' => 'pubmed_types',
                    'options' => $options,
                    'has_more' => $facet['has_more'],
                ];
            }

            if ($field === 'type' || $field === 'is_oa') {
                $solrField = $field;
                $excludeFilter = $field . '_filter';
                $facet = $search_model->getFieldFacet($solrField, $limit, null, $excludeFilter);
                $labels = [];
                if ($field === 'type') {
                    foreach (Yii::$app->params['work_types'] ?? [] as $key => $meta) {
                        $labels[(string) $key] = (string) ($meta['name'] ?? $key);
                    }
                } else {
                    foreach (Yii::$app->params['openness'] ?? [] as $key => $meta) {
                        if ($key === '') {
                            continue;
                        }
                        $labels[(string) $key] = (string) ($meta['name'] ?? $key);
                    }
                }
                $options = [];
                foreach ($facet['counts'] as $value => $count) {
                    $key = (string) $value;
                    $options[] = [
                        'value' => $key,
                        'label' => (string) ($labels[$key] ?? $key),
                        'count' => (int) $count,
                    ];
                }

                return [
                    'success' => true,
                    'field' => $field,
                    'options' => $options,
                    'has_more' => $facet['has_more'],
                ];
            }

            if ($field === 'annotations') {
                if (! $space_model || empty($space_model->facetAnnotations)) {
                    return [
                        'success' => true,
                        'field' => 'annotations',
                        'options' => [],
                        'has_more' => false,
                    ];
                }

                $facet = $search_model->getAnnotationTypeFacetCounts();
                $options = [];
                foreach ($space_model->facetAnnotations as $annotation) {
                    $key = (string) (int) $annotation->id;
                    $options[] = [
                        'value' => $key,
                        'label' => (string) ($annotation->display_name_plural ?? $annotation->name),
                        'count' => (int) ($facet['counts'][$key] ?? 0),
                    ];
                }

                return [
                    'success' => true,
                    'field' => 'annotations',
                    'options' => $options,
                    'has_more' => false,
                ];
            }

            // Top enrichment labels for one annotation type (expanded sidebar row)
            if ($field === 'annotation_values') {
                $type_id = (int) Yii::$app->request->get('type_id', Yii::$app->request->post('type_id', 0));
                if ($type_id < 1 || ! $space_model) {
                    return [
                        'success' => true,
                        'field' => 'annotation_values',
                        'type_id' => $type_id,
                        'options' => [],
                        'has_more' => false,
                    ];
                }

                $facet = $search_model->getAnnotationsFacet($limit + 1, $type_id);
                $counts = $facet['counts'] ?? [];
                $has_more = count($counts) > $limit;
                if ($has_more) {
                    $counts = array_slice($counts, 0, $limit, true);
                }
                $options = [];
                foreach ($counts as $label => $count) {
                    $options[] = [
                        'value' => $type_id . '|' . $label,
                        'label' => (string) $label,
                        'count' => (int) $count,
                    ];
                }

                return [
                    'success' => true,
                    'field' => 'annotation_values',
                    'type_id' => $type_id,
                    'options' => $options,
                    'has_more' => $has_more,
                ];
            }

            return [
                'success' => false,
                'error' => 'Unsupported facet field.',
            ];
        } catch (\Throwable $e) {
            Yii::error($e, __METHOD__);

            return [
                'success' => false,
                'error' => 'Could not load facets. Please try again.',
            ];
        }
    }

    /**
     * Ajax: next page of Finder results for "Show more" infinite loading.
     *
     * Uses the same GET search params as site/index (including Yii `page`, 1-based).
     * Returns HTML fragments for ResultItem widgets plus pagination metadata.
     */
    public function actionAjaxFinderResults() {
        Yii::$app->response->format = Response::FORMAT_JSON;

        try {
            [ $results, $search_model, $space_model ] = $this->doSearch();
            $rows = $results['rows'] ?? [];
            $pagination = $results['pagination'] ?? null;

            if ($pagination === null) {
                return [
                    'success' => true,
                    'html' => '',
                    'page' => 0,
                    'page_count' => 0,
                    'page_size' => 20,
                    'total_count' => 0,
                    'has_more' => false,
                    'paper_ids' => [],
                ];
            }

            [ $user_votes, $own_reading_lists, $paper_reading_list_ids ] = $this->buildFinderResultExtras(
                $rows,
                $search_model,
                $space_model
            );
            $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');

            $html = $this->renderPartial('_finder_result_items', [
                'rows' => $rows,
                'pagination' => $pagination,
                'impact_indicators' => $impact_indicators,
                'space_model' => $space_model,
                'user_votes' => $user_votes,
                'own_reading_lists' => $own_reading_lists,
                'paper_reading_list_ids' => $paper_reading_list_ids,
            ]);

            $page = (int) $pagination->page;
            $pageCount = (int) $pagination->pageCount;

            return [
                'success' => true,
                'html' => $html,
                'page' => $page,
                'page_count' => $pageCount,
                'page_size' => (int) $pagination->pageSize,
                'total_count' => (int) $pagination->totalCount,
                'has_more' => ($page + 1) < $pageCount,
                'paper_ids' => array_map(static function ($row) {
                    return $row['internal_id'];
                }, $rows),
            ];
        } catch (\Throwable $e) {
            Yii::error($e, __METHOD__);

            return [
                'success' => false,
                'error' => 'Could not load more results. Please try again.',
            ];
        }
    }

    /**
     * Returns evolution data (counts and citations per year) for a single topic
     * filtered by the current search results.
     *
     * This action is called when a user clicks the chart icon on a Topics facet row.
     * It shows how many papers with that topic were published each year, filtered
     * by the current search query (keywords, filters, space, etc.).
     *
     * Route: /site/get-topic-evolution
     * Called from: web/js/topicsInResults.js
     *
     * @return string HTML partial view containing charts for topic evolution
     * @throws \yii\base\Exception if selectedTopTopic parameter is missing
     */
    public function actionGetTopicEvolution() {
        $selected_topic = Yii::$app->request->get('selectedTopTopic');

        if (! $selected_topic) {
            throw new \yii\base\Exception('No topic is given');
        }

        [ $search_model, $space_model ] = $this->prepareSearchModels();

        [ $count_per_year, $citation_per_year ] = $search_model->getTopicEvolution($selected_topic);

        return $this->renderPartial('topic_evolution', [
            'count_per_year' => $count_per_year,
            'citation_per_year' => $citation_per_year,
        ]);
    }

    /**
     * Returns the top annotation facets for the current search results.
     *
     * This action is called via AJAX from the search results page to display
     * the most common annotations found in the current search results.
     * Supports filtering by annotation type via the annotation_type_id parameter.
     *
     * Route: /site/get-top-annotations
     * Called from: web/js/annotationsInResults.js
     *
     * @return string HTML partial view containing the top annotations list with type filter dropdown
     */
    public function actionGetTopAnnotations() {
        // prepare search params and models
        [ $search_model, $space_model ] = $this->prepareSearchModels();

        // Get annotation type filter from request (default: 'all')
        $annotation_type_id = Yii::$app->request->get('annotation_type_id', 'all');

        if ($annotation_type_id === 'all') {
            $annotation_type_id = null;
        }

        // When "All" is selected we need extra facet results so that after filtering by enable_facet we still have 5
        $facet_limit = ($annotation_type_id === null || $annotation_type_id === 'all') ? 50 : 5;
        $annotations_result = $search_model->getAnnotationsFacet($facet_limit, $annotation_type_id);
        $top_annotations_raw = $annotations_result['counts'] ?? [];
        $annotation_type_map_raw = $annotations_result['types'] ?? [];

        // Only show annotations whose type has enable_facet
        $facet_annotation_ids = $space_model ? array_keys($space_model->getFacetAnnotationMap()) : [];
        $top_annotations = [];
        $annotation_type_map = [];

        foreach ($top_annotations_raw as $name => $count) {
            $type_id = $annotation_type_map_raw[$name] ?? null;

            if ($type_id !== null && in_array((int) $type_id, $facet_annotation_ids, true)) {
                $top_annotations[$name] = $count;
                $annotation_type_map[$name] = $type_id;
            }
        }
        // When viewing "All", keep only the top 5 after filtering so we always show 5
        if (($annotation_type_id === null || $annotation_type_id === 'all') && count($top_annotations) > 5) {
            $top_annotations = array_slice($top_annotations, 0, 5, true);
            $annotation_type_map = array_slice($annotation_type_map, 0, 5, true);
        }

        // Get annotation types for dropdown (only facet-enabled)
        $annotation_types = [];
        $annotation_type_colors = [];

        if ($space_model && ! empty($space_model->facetAnnotations)) {
            $annotation_types = $space_model->getFacetAnnotationMap();
            $annotation_type_colors = $space_model->getFacetAnnotationColorMap();
        }

        // render top annotations using partial view
        return $this->renderPartial('top_annotations', [
            'top_annotations' => $top_annotations,
            'annotation_type_map' => $annotation_type_map, // Map of annotation_name => type_id
            'annotation_types' => $annotation_types,
            'annotation_type_colors' => $annotation_type_colors,
            // null means "All" – in αυτό το case κρατάμε το default border color
            'selected_annotation_type_id' => $annotation_type_id,
        ]);
    }

    /**
     * Returns top enrichment labels for an annotation type as JSON (for the facet chart modal).
     *
     * Route: /site/get-top-annotations-chart
     * Called from: web/js/annotationsInResults.js
     *
     * @return array{labels: string[], counts: int[], type_id: int, type_label: string}
     * @throws \yii\base\Exception if annotation_type_id is missing
     */
    public function actionGetTopAnnotationsChart() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $annotation_type_id = Yii::$app->request->get('annotation_type_id');
        if (! $annotation_type_id) {
            throw new \yii\base\Exception('No annotation type ID is given');
        }
        $annotation_type_id = (int) $annotation_type_id;

        [ $search_model, $space_model ] = $this->prepareSearchModels();

        $limit = (int) Yii::$app->request->get('limit', 10);
        if ($limit < 1) {
            $limit = 10;
        } elseif ($limit > 25) {
            $limit = 25;
        }

        $annotations_result = $search_model->getAnnotationsFacet($limit, $annotation_type_id);
        $counts = $annotations_result['counts'] ?? [];

        $type_label = (string) Yii::$app->request->get('type_label', '');
        if ($type_label === '' && $space_model) {
            $map = $space_model->getFacetAnnotationMap();
            $type_label = $map[$annotation_type_id] ?? ('Annotation type ' . $annotation_type_id);
        }

        return [
            'type_id' => $annotation_type_id,
            'type_label' => $type_label,
            'labels' => array_map('strval', array_keys($counts)),
            'counts' => array_map('intval', array_values($counts)),
        ];
    }

    /**
     * Returns evolution data (counts and citations per year) for a specific annotation
     * label (or annotation type if no label) filtered by the current search results.
     *
     * Called when a user clicks a bar in the top-annotations chart. Pass annotation_label
     * to scope to that enrichment (e.g. one disease); without it, falls back to the whole type.
     *
     * Route: /site/get-top-annotation-evolution
     * Called from: web/js/annotationsInResults.js
     *
     * @return string HTML partial view containing charts for annotation evolution
     * @throws \yii\base\Exception if annotation_type_id parameter is missing
     */
    public function actionGetTopAnnotationEvolution() {
        $annotation_type_id = Yii::$app->request->get('annotation_type_id');

        if (! $annotation_type_id) {
            throw new \yii\base\Exception('No annotation type ID is given');
        }

        $annotation_type_id = (int) $annotation_type_id;
        $annotation_label = Yii::$app->request->get('annotation_label');
        if ($annotation_label !== null) {
            $annotation_label = trim((string) $annotation_label);
            if ($annotation_label === '') {
                $annotation_label = null;
            }
        }

        [ $search_model, $space_model ] = $this->prepareSearchModels();

        [ $count_per_year, $citation_per_year ] = $search_model->getTopAnnotationEvolution(
            $annotation_type_id,
            $annotation_label
        );

        return $this->renderPartial('annotation_evolution', [
            'count_per_year' => $count_per_year,
            'citation_per_year' => $citation_per_year,
        ]);
    }

    /**
     * Returns evolution data (counts and citations per year) for the top 5 topics
     * filtered by the current search results.
     *
     * This action is called when a user clicks the visualization button next to
     * Topics in the Finder facets panel. It shows evolution charts for the top 5
     * topics found in the current search, allowing comparison across multiple topics.
     *
     * Route: /site/get-top-topics-evolution
     * Called from: web/js/topicsInResults.js
     *
     * @return string HTML partial view containing charts for multiple topics evolution
     */
    public function actionGetTopTopicsEvolution() {
        // prepare search params and models
        [ $search_model, $space_model ] = $this->prepareSearchModels();

        // Get evolution for top 5 topics (returns both counts and citations)
        $evolution_data = $search_model->getTopTopicsEvolution(5);

        // Handle backward compatibility - if array is returned directly, it's old format
        if (isset($evolution_data['counts']) && isset($evolution_data['citations'])) {
            $topics_evolution = $evolution_data['counts'];
            $topics_citations = $evolution_data['citations'];
        } else {
            // Old format - only counts
            $topics_evolution = is_array($evolution_data) ? $evolution_data : [];
            $topics_citations = [];
        }

        // Ensure citations is always an array
        if (! is_array($topics_citations)) {
            $topics_citations = [];
        }

        // render top topics evolution using partial view
        return $this->renderPartial('top_topics_evolution', [
            'topics_evolution' => $topics_evolution,
            'topics_citations' => $topics_citations,
        ]);
    }

    /**
     * Returns evolution data (counts and citations per year) for a specific annotation
     * from annotation detail pages (NOT filtered by search results).
     *
     * This action is called from annotation detail pages to show evolution charts
     * for ALL papers that have a specific annotation, regardless of any search filters.
     * It uses specific annotation identifiers (space_url_suffix, annotation_id, id)
     * rather than annotation names from search facets.
     *
     * Note: This differs from actionGetTopAnnotationEvolution() which:
     * - Filters by current search results
     * - Uses annotation names from search facets
     * - Returns HTML partial instead of JSON
     *
     * Route: /site/get-annotation-evolution
     * Called from: web/js/annotationEvolution.js
     *
     * @return array JSON response containing:
     *               - count_per_year: array of year => count pairs
     *               - citation_per_year: array of year => citation_count pairs
     * @throws \yii\web\BadRequestHttpException if required parameters are missing
     */
    public function actionGetAnnotationEvolution() {
        $space_url_suffix = Yii::$app->request->get('space_url_suffix');
        $annotation_id = Yii::$app->request->get('annotation_id');
        $id = Yii::$app->request->get('id');

        if (! $space_url_suffix || ! $annotation_id || ! $id) {
            throw new \yii\web\BadRequestHttpException('Missing required parameters: space_url_suffix, annotation_id, and id are required');
        }

        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        [ $count_per_year, $citation_per_year ] = SearchForm::getAnnotationEvolution($space_url_suffix, $annotation_id, $id);

        return [
            'count_per_year' => $count_per_year,
            'citation_per_year' => $citation_per_year,
        ];
    }

    /**
     * Displays the comparison page.
     *
     * @author Thanasis Vergoulis
     */
    public function actionComparison() {
        //Get cookies collection.
        $article_ids_str = $_COOKIE['bipComparison'];
        $article_ids = explode(',', $article_ids_str);

        $articles = [];

        $model = new SearchForm('', '', '');

        foreach ($article_ids as $article_id) {
            if ($article_id != '') {
                $article = $model->searchById($article_id);
                array_push($articles, $article);
            }
        }

        $articles = SearchForm::get_impact_class($articles);

        return $this->render('comparison', [
            'articles' => $articles,
        ]);
    }

    /**
     * Displays the details of a particular article.
     */
    public function actionDetails() {
        if (($gate = $this->enforceHumanGate()) !== null) {
            return $gate;
        }

        $id = Yii::$app->request->get('id');
        $space_url_suffix = Yii::$app->request->get('space_url_suffix');
        $space_model = Spaces::fetchSpacesBySuffix($space_url_suffix);

        // provided id is not a DOI, check if it is valid openaire id
        // if (!str_starts_with($id, "10.")) {
        //     $id = Yii::$app->request->get('id');
        //     $source = Yii::$app->request->get('src');
        //     $userid = Yii::$app->user->id;

        //     $article = new OpenaireArticle($id);

        //     [ $code, $response ] = $article->get($source);
        //     if ($code == 404) {
        //         throw new \yii\web\NotFoundHttpException("Article not found");
        //     }

        //     $article->parse_response($response);

        //     $article->fetchPapersWithDOI($userid);

        //     $article->calculateChartData();

        //     return $this->render('openaire', [
        //         'userid' => $userid,
        //         'article' => $article,
        //     ]);
        // }

        $doi = $id;

        $article = Article::find()
            ->joinWith('pids p', true, 'INNER JOIN')
            ->where(['p.doi' => $doi])
            ->one();

        $foundByPid = $article !== null;

        if (! $article) {
            $article = Article::find()
                ->where(['openaire_id' => $id])
                ->one();
        }

        if (! $article) {
            throw new \yii\web\NotFoundHttpException('Article not found');
        }

        $requested_pid = null;

        if ($foundByPid) {
            // The URL id may be a non-DOI pid (for example an arXiv id). Use the
            // paper's DOI for DOI links, BibTeX, and PDF when one exists.
            $requested_pid = ArticleHelper::resolvePid($doi);
            if (($requested_pid['label'] ?? null) !== 'DOI') {
                $article->populateRelation('pids', $article->getPids()->all());
                $canonical_doi = $article->getDoiFromPids();
                if ($canonical_doi) {
                    $doi = $canonical_doi;
                }
            }
            if ($requested_pid && ($requested_pid['value'] ?? null) === $doi) {
                $requested_pid = null;
            }
        } else {
            $article->populateRelation('pids', $article->getPids()->all());
            $doi = $article->getDoiFromPids() ?: '';
        }

        $article->doi = $doi;

        // properly format article details (authors, journal, abstract etc)
        $article->formatDetails();

        // Register a new user/guest view in database (skip bots / no-referrer guest scrapers)
        if ($this->shouldRegisterPaperView()) {
            if (Yii::$app->user->isGuest) {
                Yii::$app->viewregister->registerGuestView(Yii::$app->getRequest()->getUserIP(), $article['internal_id']);
            } else {
                Yii::$app->viewregister->registerUserView(Yii::$app->user->id, $article['internal_id']);
            }
        }

        // find if the paper has been liked / reading status (single users_likes query)
        $user_like = $article->getUsersLikes()->where(['user_id' => Yii::$app->user->id])->one();
        $article_is_liked = $user_like && (bool) $user_like->showit;
        $article_reading_status = $user_like ? $user_like->reading_status : '0';

        // add concepts
        [ $article ] = Concepts::getConcepts([$article], 'internal_id');

        // calculate total classes
        [ $article ] = SearchForm::get_impact_class([$article]);
        // calculate concepts classes
        [ $article ] = SearchForm::get_concepts_impact_class([$article]);
        // get relations
        [ $article ] = Relations::getRelations([$article]);

        [ $article ] = Spaces::fetchAnnotations([$article], $space_model);

        // // Do not calculate pyramidStatistics for articles with NULL scores
        // if(isset($article['pagerank'])){
        //     // calculate statistics needed for pyramid charts
        //     $article->calculatePyramidStatisticsTotal();
        //     $article->calculatePyramidStatisticsJournal();

        //     // calculte journal classes
        //     $article->calculateJournalClasses();
        // }

        // calculate citation history
        // $history_dimensions = $article->calculateCitationHistory();

        // $topics = $article->getTopics();
        // $max_paper_views = Article::getMaxPaperViews();

        // $article->calculatePaperViews($article['internal_id'], $max_paper_views);
        // $article->caclulateLikes($article['internal_id']);

        // get readers statistics
        // $mendeley_access_token = Article::getMendeleyAccessToken();
        // $readers = Article::getMendeleyReaders($mendeley_access_token, $article["doi"]);
        // $article->setReaders($readers['reader_count']);

        // keep track of the max magnitude of readers
        // $readers_magnitude = Article::roundUpToNearestMagnitude($article->readers);

        $article->calculateChartData();

        // get impact indicators
        $indicators = Indicators::getImpactIndicatorsAsArray('Work');

        // Attach software metadata (code_repo, license, version) from software_metadata table based on article internal_id
        $article_rows = [['internal_id' => $article->internal_id]];
        $article_rows = Article::getCodeRepoUrls($article_rows);
        $article->software_metadata = $article_rows[0]['software_metadata'] ?? null;

        //Render details page
        return $this->render('details', [
            'article' => $article,
            'liked' => $article_is_liked,
            'indicators' => $indicators,
            // 'xmin' => $history_dimensions['xmin'],
            // 'xmax' => $history_dimensions['xmax'],
            // 'ymax' => $history_dimensions['ymax'],
            // 'topics' => $topics,
            // 'readers' => $readers,
            // 'readers_magnitude' => $readers_magnitude,
            // 'total_views' => $max_paper_views,
            // 'total_likes' => UsersLikes::find()->count(),
            'article_reading_status' => $article_reading_status,
            'space_model' => $space_model,
            'requested_pid' => $requested_pid,
        ]);
    }

    /**
     * Sets a short-lived cookie after the human confirmation interstitial.
     */
    public function actionConfirmHuman() {
        if (! Yii::$app->request->isPost) {
            return $this->redirect(['site/index']);
        }

        $returnUrl = Yii::$app->request->post('returnUrl', Url::to(['site/index'], true));
        $host = parse_url($returnUrl, PHP_URL_HOST);
        $allowedHosts = [
            'bip.imsi.athenarc.gr',
            'bip.athenarc.gr',
            'bip.imis.athena-innovation.gr',
            Yii::$app->request->hostName,
        ];

        if (! $host || ! in_array($host, array_filter($allowedHosts), true)) {
            $returnUrl = Url::to(['site/index'], true);
        }

        $captcha = Yii::$app->request->post('captcha');
        /** @var \yii\captcha\CaptchaAction $captchaAction */
        $captchaAction = $this->createAction('captcha');

        if ($captcha === null || $captcha === '' || ! $captchaAction->validate($captcha, false)) {
            Yii::$app->session->setFlash('error', 'Incorrect verification code. Please try again.');

            return $this->render('confirm_human', [
                'returnUrl' => $returnUrl,
            ]);
        }

        Yii::$app->response->cookies->add(new Cookie([
            'name' => 'bip_browser_ok',
            'value' => '1',
            'expire' => time() + 86400,
            'httpOnly' => true,
            'secure' => Yii::$app->request->isSecureConnection,
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]));

        return $this->redirect($returnUrl);
    }

    /**
     * Redirects from local_identifier to details using DOI.
     */
    public function actionDetailsByLocalId($local_identifier) {
        // Find article by local identifier
        $article = Article::find()
            ->where(['internal_id' => $local_identifier])
            ->one();

        if (! $article) {
            throw new \yii\web\NotFoundHttpException('Article not found');
        }

        $article->populateRelation('pids', $article->getPids()->all());
        $detailsId = ArticleHelper::detailsId($article->getDoiFromPids(), $article->openaire_id);

        if ($detailsId === '') {
            throw new \yii\web\NotFoundHttpException('Article not found');
        }

        return $this->redirect(['details', 'id' => $detailsId]);
    }

    /**
     * Displays the articles of a particular annotation.
     */
    public function actionAnnotation($space_url_suffix, $annotation_id) {
        $id = Yii::$app->request->get('id');
        $ordering = Yii::$app->request->get('ordering', 'popularity');
        $space_annotation = SpacesAnnotations::findOne(['id' => $annotation_id]);

        if ($space_annotation === null) {
            throw new \yii\web\NotFoundHttpException('Space annotation not found');
        }

        $space_model = Spaces::fetchSpacesBySuffix($space_url_suffix);

        if ($space_model === null) {
            throw new \yii\web\NotFoundHttpException('Space not found');
        }

        // Prepare and execute Solr query for annotation
        $solr_query = SearchForm::prepareAnnotationQuery($space_url_suffix, $annotation_id, $id, $ordering);
        [ $pagination, $internal_ids ] = SearchForm::performAnnotationQuery($solr_query);

        // Set pagination route and params to preserve both route and query parameters
        $pagination->route = 'site/annotation';
        $pagination->params = [
            'space_url_suffix' => $space_url_suffix,
            'annotation_id' => $annotation_id,
            'id' => $id,
            'ordering' => $ordering
        ];

        // Get annotation info from graph DB (build query from graph entity fields)
        $annotation_info = null;
        $metadata_query = $space_annotation->buildMetadataQuery();
        $has_metadata_query = ! empty($metadata_query);

        if ($has_metadata_query) {
            try {
                $annotation_db = Yii::$app->params['annotation_dbs'][$space_model->annotation_db];
                $conn = GraphConnectionFactory::createConnection($space_model->graph_db_system, $annotation_db);
                [ $stats, $rows ] = $conn->run($metadata_query, ['annotation_id' => $id]);

                if (! empty($rows) && ! empty($rows[0]) && ! empty($rows[0][0])) {
                    $annotation_info = $rows[0][0];
                }
            } catch (\Exception $e) {
                // If annotation info query fails, continue without it
                Yii::warning('Failed to fetch annotation info: ' . $e->getMessage());
            }
        }

        // Get paper details from database
        $works = SearchForm::prepareAnnotationResults($internal_ids);

        $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');

        return $this->render('annotation_details', [
            'space_model' => $space_model,
            'space_annotation' => $space_annotation,
            'annotation_info' => $annotation_info,
            'annotation_id' => $id,
            'has_metadata_query' => $has_metadata_query,
            'works' => $works,
            'pagination' => $pagination,
            'impact_indicators' => $impact_indicators,
            'ordering' => $ordering,
            'space_url_suffix' => $space_url_suffix,
            'annotation_type_id' => $annotation_id,
        ]);
    }

    /**
     * Login action.
     *
     * @return string
     */
    public function actionLogin() {
        if (! Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        //Set message if we got here by POST method
        $model->postMsg = previousUrlChecker::msg_based_on_previous_url();

        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $signupModel = new SignupForm();
        $signupModel->auth_provider = Yii::$app->session->get('auth_provider');
        $signupModel->auth_id = Yii::$app->session->get('auth_id');

        return $this->render('login', [
            'model' => $model,
            'signupModel' => $signupModel,
        ]);
    }

    /*
     * Sign Up action
     */
    public function actionSignup() {
        if (! Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new SignupForm();
        $model_loaded = $model->load(Yii::$app->request->post());

        // ORCID signup: generate a random password (user can reset later)
        if ($model_loaded && ! $model->password) {
            $model->password = Yii::$app->security->generateRandomString(12);
            $model->password_repeat = $model->password;
        }

        // Prefill hidden ORCID fields from session on GET, then use login/register UI
        if (! $model_loaded) {
            $model->auth_provider = Yii::$app->session->get('auth_provider');
            $model->auth_id = Yii::$app->session->get('auth_id');

            return $this->redirect(['site/login', 'signup' => 1]);
        }

        if ($model_loaded && ($user = $model->signup())) {
            $this->sendEmailVerificationMail($user);

            // Optional Scholar profile for ORCID signup
            if (! empty($model->auth_id) && $model->create_scholar_profile) {
                $existing = Researcher::findOne(['orcid' => $model->auth_id]);

                if ($existing) {
                    Yii::$app->session->setFlash('error', 'This ORCID is already linked to another Scholar profile. Your account was created, but the Scholar profile was not.');
                } else {
                    $accessToken = Yii::$app->session->get('orcid_access_token', '');
                    $name = Yii::$app->session->get('orcid_name', $user->username);
                    Researcher::add($user->id, $model->auth_id, $accessToken, $name);
                }
            }

            $this->clearOrcidSignupSession();

            return $this->render('check_email', [
                'email' => $user->email,
                'username' => $user->username,
            ]);
        }

        // Failed validation: stay on the integrated login/register UI
        $loginModel = new LoginForm();

        return $this->render('login', [
            'model' => $loginModel,
            'signupModel' => $model,
        ]);
    }

    /**
     * Confirm email via token from verification mail.
     */
    public function actionVerifyEmail($token = null) {
        $token = $token ?: Yii::$app->request->get('token');
        $user = User::findByEmailVerifyToken((string) $token);

        if (! $user) {
            Yii::$app->session->setFlash('error', 'This verification link is invalid or has expired. Please request a new one.');

            return $this->redirect(['site/resend-verification']);
        }

        $user->markEmailVerified();
        $user->save(false, ['email_verified_at', 'email_verify_token', 'email_verify_expires']);

        Yii::$app->session->setFlash('success', 'Your email has been verified. You can now log in.');

        return $this->redirect(['site/login']);
    }

    /**
     * Resend email verification link.
     */
    public function actionResendVerification() {
        if (! Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $email = trim((string) Yii::$app->request->post('email', Yii::$app->request->get('email', '')));
        $email = mb_strtolower($email);

        if (Yii::$app->request->isPost) {
            $lastSent = Yii::$app->session->get('email_verify_resend_at');

            if ($lastSent && (time() - (int) $lastSent) < 60) {
                Yii::$app->session->setFlash('error', 'Please wait a minute before requesting another verification email.');

                return $this->render('resend_verification', ['email' => $email]);
            }

            if ($email === '') {
                Yii::$app->session->setFlash('error', 'Please enter your email address.');

                return $this->render('resend_verification', ['email' => $email]);
            }

            $user = User::findOne(['email' => $email]);
            // Always show a generic success to avoid account enumeration
            if ($user && ! $user->isEmailVerified()) {
                $user->generateEmailVerificationToken();
                $user->save(false, ['email_verify_token', 'email_verify_expires']);
                $this->sendEmailVerificationMail($user);
            }

            Yii::$app->session->set('email_verify_resend_at', time());
            Yii::$app->session->setFlash('success', 'If an unverified account exists for that email, a new confirmation link has been sent.');

            return $this->redirect(['site/login']);
        }

        return $this->render('resend_verification', ['email' => $email]);
    }

    /**
     * Logout action.
     *
     * @return string
     */
    public function actionLogout() {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return string
     */
    public function actionContact() {
        $model = new ContactForm();

        if ($model->load(Yii::$app->request->post()) && $model->contact(Yii::$app->params['adminEmail'])) {
            Yii::$app->session->setFlash('contactFormSubmitted');

            return $this->refresh();
        }

        return $this->render('contact', [
            'model' => $model,
        ]);
    }

    /**
     * Displays the about page.
     *
     * @return string
     */
    public function actionAbout() {
        return $this->render('about');
    }

    /**
     * Visual identity of BIP! Services: logo evolution, colours and special editions.
     */
    public function actionIdentity() {
        return $this->render('identity', [
            'mainLogos' => LogoVersion::findGallery(LogoVersion::TYPE_MAIN),
            'specialEditions' => LogoVersion::findGallery(LogoVersion::TYPE_SPECIAL),
            'palette' => require(Yii::getAlias('@app/config/palette.php')),
        ]);
    }

    /**
     * Displays the help page.
     *
     * @author Thanasis Vergoulis
     */
    public function actionHelp() {
        $indicators = Indicators::getImpactIndicatorsAsArray('Work');

        return $this->render('help', [
            'indicators' => $indicators
        ]);
    }

    /*
     * Send mail to user requesting password reset
     */
    public function actionSendmail() {
        $email = Yii::$app->request->get('email');
        $user_to_add_token = User::find()->where(['email' => $email])->one();
        $user_to_add_token->reset_key = Yii::$app->security->generateRandomString();
        $user_to_add_token->expires = new \yii\db\Expression('DATE_ADD(NOW(), INTERVAL 1 HOUR)');

        //Keep a copy of the token
        $token = $user_to_add_token->reset_key;
        $username = $user_to_add_token->username;

        //Update user with token
        if ($user_to_add_token->update() !== false) {
            //Now send user mail
            Yii::$app->mailer->compose('passwordReset', ['username' => $username, 'token' => $token])
                ->setFrom([Yii::$app->params['adminEmail'] => 'Bip! Services'])
                ->setTo($email)
                ->setSubject('Password Reset on BIP! Services')
                ->send();
        }
        //All urls redirecting to login or password reset, should remember url
        Url::remember();

        return $this->redirect(['site/login']);
    }

    /*
     * Enter mail to receive pass reset code
     */
    public function actionRequestreset() {
        $model = new RequestresetForm();
        //Load possible post params and validate
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            return $this->redirect(['site/sendmail', 'email' => $model->email]);
        }
        //Otherwise, render same page, with messages on model
        return $this->render('forgot', ['model' => $model]);
    }

    public function actionPassreset() {
        //Methods redirecting to login / password reset should remember urls
        Url::remember();
        $model = new PassresetForm();
        /*
         * token will be in get - the rest could be in post
         */
        $model->load(Yii::$app->request->get());
        $model->load(Yii::$app->request->post());

        //If model validates, we update the user and redirect to login
        if (Yii::$app->request->isPost) {
            if ($model->validate()) {
                $current_user = User::find()->where(['username' => $model->username])->one();
                $current_user->setPassword($model->newPass);
                $current_user->reset_key = null;
                $current_user->expires = null;
                //Update user, set message

                //If action succceeds go to login, otherwise display the same  (add to form the message)
                if ($current_user->update()) {
                    $this->redirect(['site/successupdate']);
                }
            }
        }

        $model->postMsg = ($model->hasErrors() || Yii::$app->request->isGet) ? '' : PreviousUrlChecker::msg_based_on_previous_url();
        //Return loaded form model if we didn't validate
        return $this->render('password_reset', ['model' => $model]);
    }

    /*
     * DEPRECATED: Run graphviz program
     */
    // public function actionGetgraph()
    // {
    //     //$pmc = Yii::$app->request->post("pmc");
    //     $pmc = Yii::$app->request->post('pmc');
    //     //$pmc = Yii::$app->request->post('pmc');

    //     //citing / cited depth
    //     $citing = (Yii::$app->request->post('citing') != null && Yii::$app->request->post('citing') != '') ? Yii::$app->request->post('citing') : 5;
    //     $cited  = (Yii::$app->request->post('cited') != null && Yii::$app->request->post('cited') != '') ? Yii::$app->request->post('cited') : 5;

    //     $metric = (Yii::$app->request->post('metric') != null && Yii::$app->request->post('metric') != '') ? Yii::$app->request->post('metric') : "popularity";
    //     $layout = (Yii::$app->request->post('layout') != null && Yii::$app->request->post('layout') != '') ? Yii::$app->request->post('layout') : 1;
    //     //Execute command
    //     exec("java -jar " . Yii::getAlias('@webroot') . "/../graph_stuff/GraphViz_medline_node.jar $pmc $cited $citing $metric $layout", $output_string, $return_val);
    //     $response = implode(" ", $output_string);

    //     return $this->renderPartial('ajax_graph', ['response' => $response]);
    // }

    /*
     * Ajax action for liking a paper
     */
    public function actionAjaxlike() {
        $user_id = Yii::$app->user->id;
        $paper_id = Yii::$app->request->post('paper_id');
        $exists = UsersLikes::find()->where(['user_id' => $user_id, 'paper_id' => $paper_id])->exists();

        if (! $exists) {
            $user_like = new UsersLikes();
            $user_like->user_id = $user_id;
            $user_like->paper_id = $paper_id;
            $user_like->showit = true;
            $user_like->bookmarked_at = date('Y-m-d H:i:s');
            $user_like->save();
        }
        /*
         * If like already exists, it may have showit set to FALSE.
         * In this case we need to update the field
         */
        elseif (UsersLikes::find()->where(['user_id' => $user_id, 'paper_id' => $paper_id, 'showit' => false])->exists()) {
            $user_like = UsersLikes::find()->where(['user_id' => $user_id, 'paper_id' => $paper_id, 'showit' => false])->one();
            $user_like->showit = true;
            $user_like->bookmarked_at = date('Y-m-d H:i:s');
            $user_like->update();
        } else {
            // bookmark already exists with showit=>true
            throw new \yii\base\Exception();
        }
    }

    /*
     * Ajax action for un-liking a paper
     */
    public function actionAjaxunlike() {
        $user_id = Yii::$app->user->id;
        $paper_id = (int) Yii::$app->request->post('paper_id');
        $user_like = UsersLikes::find()
            ->where(['user_id' => $user_id, 'paper_id' => $paper_id, 'showit' => true])
            ->one();

        if (! $user_like) {
            throw new \yii\base\Exception();
        }

        $user_like->showit = false;
        $user_like->folder_id = null;
        $user_like->update();

        // Also remove the paper from all reading lists owned by this user.
        $ownedListIds = ReadingList::find()
            ->select('id')
            ->where(['user_id' => $user_id])
            ->column();

        if (! empty($ownedListIds)) {
            ReadingListPaper::deleteAll([
                'reading_list_id' => $ownedListIds,
                'paper_id' => $paper_id,
            ]);
        }
    }

    /**
     * Ajax: export current (or stored) search strategy to PRISMA-S / database translations / Haddaway JSON.
     */
    public function actionAjaxExportSearchStrategy() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $query = trim((string) Yii::$app->request->post('query', ''));
        $context = Yii::$app->request->post('context', []);
        if (is_string($context)) {
            $decoded = json_decode($context, true);
            $context = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($context)) {
            $context = [];
        }

        try {
            $result = \app\components\SearchStrategy\Exporter::exportAll($query, $context);

            return [
                'success' => true,
                'methodsRecord' => $result['methodsRecord'],
                'haddaway' => $result['haddaway'],
                'translations' => $result['translations'],
                'warnings' => $result['warnings'],
            ];
        } catch (\Throwable $e) {
            Yii::error('Failed to export search strategy: ' . $e->getMessage());

            return [
                'success' => false,
                'error' => 'Could not export the search strategy. Please try again.',
            ];
        }
    }

    /**
     * Ajax action to save search results (< 3000) into a new Reading List in BIP! Library,
     * along with saving all papers into the user's bookmarks and storing the search strategy.
     */
    public function actionAjaxSaveSearchResultsToList() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        if (Yii::$app->user->isGuest) {
            return [
                'success' => false,
                'error' => 'You need to log in or sign up to save search results to BIP! Library.',
            ];
        }

        $userId = (int) Yii::$app->user->id;
        $title = trim((string) Yii::$app->request->post('title', ''));
        if ($title === '') {
            return [
                'success' => false,
                'error' => 'Please provide a title for the reading list.',
            ];
        }
        if (mb_strlen($title) > 100) {
            $title = mb_substr($title, 0, 100);
        }

        $description = trim((string) Yii::$app->request->post('description', ''));
        $searchStrategy = Yii::$app->request->post('search_strategy');
        $searchStrategyJson = is_string($searchStrategy) ? $searchStrategy : json_encode($searchStrategy);

        // Fetch all matching paper IDs
        [ $search_model, $space_model ] = $this->prepareSearchModels();

        $post = Yii::$app->request->post();
        $postForm = isset($post['SearchForm']) && is_array($post['SearchForm']) ? $post['SearchForm'] : [];
        $strategyDecoded = is_array($searchStrategy)
            ? $searchStrategy
            : (! empty($searchStrategyJson) ? json_decode($searchStrategyJson, true) : []);
        if (! is_array($strategyDecoded)) {
            $strategyDecoded = [];
        }

        $requestedOrdering = $post['ordering']
            ?? ($postForm['ordering']
            ?? ($strategyDecoded['context']['ordering']
            ?? ($strategyDecoded['search_params']['ordering']
            ?? $search_model->ordering)));
        $requestedOrdering = is_string($requestedOrdering) ? trim($requestedOrdering) : '';
        if ($requestedOrdering !== '') {
            $search_model->ordering = $requestedOrdering;
        }

        if (trim((string) $search_model->keywords) === '' && ! empty($strategyDecoded)) {
            // Client stores { query, context, search_params, finder_url }.
            $fallbackQuery = trim((string) ($strategyDecoded['query'] ?? ''));
            if ($fallbackQuery !== '') {
                $search_model->keywords = $fallbackQuery;
                $fallbackContext = is_array($strategyDecoded['context'] ?? null) ? $strategyDecoded['context'] : [];
                if (empty($search_model->start_year) && ! empty($fallbackContext['start_year'])) {
                    $search_model->start_year = (int) $fallbackContext['start_year'];
                }
                if (empty($search_model->end_year) && ! empty($fallbackContext['end_year'])) {
                    $search_model->end_year = (int) $fallbackContext['end_year'];
                }
            }
        }

        $paperIds = $search_model->getAllMatchingPaperIds(3001);

        if (empty($paperIds)) {
            return [
                'success' => false,
                'error' => 'No matching publications found to save.',
            ];
        }

        if (count($paperIds) >= 3000) {
            return [
                'success' => false,
                'error' => 'This action is only supported for searches with fewer than 3,000 results.',
            ];
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            // 1. Create reading list
            $list = new ReadingList();
            $list->user_id = $userId;
            $list->title = $title;
            $list->description = ($description !== '') ? $description : null;
            $list->is_public = 0;
            $list->search_strategy = $searchStrategyJson;
            $maxNavOrder = (int) ReadingList::find()->where(['user_id' => $userId])->max('nav_order');
            $list->nav_order = $maxNavOrder + 1;
            // Preserve Finder result order via reading_list_papers.position (not raw impact/year).
            $list->default_sort = 'position';
            $list->cover_image = ReadingList::getDefaultCover();
            $list->page_size = ReadingList::DEFAULT_PAGE_SIZE;

            if (! $list->save()) {
                $errors = $list->getFirstErrors();
                throw new \Exception(reset($errors) ?: 'Could not create reading list.');
            }

            // 2. Add all papers to user's bookmarks (users_likes)
            $now = date('Y-m-d H:i:s');
            foreach (array_chunk($paperIds, 500) as $chunk) {
                $placeholders = [];
                $chunkParams = [':now' => $now, ':user_id' => $userId];
                foreach ($chunk as $idx => $pid) {
                    $pParam = ':p' . $idx;
                    $placeholders[] = "(:user_id, {$pParam}, 1, :now)";
                    $chunkParams[$pParam] = (int) $pid;
                }
                $sql = 'INSERT INTO users_likes (user_id, paper_id, showit, bookmarked_at) VALUES '
                    . implode(', ', $placeholders)
                    . ' ON DUPLICATE KEY UPDATE showit = 1, bookmarked_at = VALUES(bookmarked_at)';
                Yii::$app->db->createCommand($sql, $chunkParams)->execute();
            }

            // 3. Add all papers to reading_list_papers
            ReadingListPaper::addPapers((int) $list->id, $paperIds);

            $transaction->commit();

            return [
                'success' => true,
                'list_id' => (int) $list->id,
                'list_title' => $list->title,
                'count' => count($paperIds),
                'url' => Url::to(['/' . ReadingList::getReadingListUrl($list->id, $list->slug)]),
            ];
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::error($e, __METHOD__);

            return [
                'success' => false,
                'error' => 'Could not create the list. Please try again.',
            ];
        }
    }

    public function actionAddTag() {
        $user_id = Yii::$app->user->id;
        $tag_name = Yii::$app->request->post('tag_name');
        $paper_id = Yii::$app->request->post('paper_id');

        $tag_id = TagsToPapers::addTag($user_id, $paper_id, $tag_name);

        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        return [
            'tag_id' => $tag_id
        ];
    }

    public function actionRemoveTag() {
        $user_id = Yii::$app->user->id;
        $tag_name = Yii::$app->request->post('tag_name');
        $paper_id = Yii::$app->request->post('paper_id');

        $tag_id = TagsToPapers::removeTag($user_id, $paper_id, $tag_name);

        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        return [
            'tag_id' => $tag_id
        ];
    }

    // /*
    //  * DEPRECATED: Ajax action to fetch paper title, year, possibly other data late and outlink!
    //  *
    //  * @author: Hlias
    //  */
    // public function actionPapersummary()
    // {
    //     $paper_id_in_number_format = Yii::$app->request->get('paper_id');
    //     $article = Article::find()->where(['pmc' => 'PMC' . $paper_id_in_number_format])->one();

    //     return $this->renderPartial('paper_summary', ['article' => $article]);
    // }

    /*
     * ##################################################################################################
     * Dummy redirection actions - Will be used when we send users to login, to find appropriate messages
     * ##################################################################################################
     */

    public function actionLikeunavailable() {
        Url::remember();
        $this->redirect(['site/login']);
    }

    public function actionSuccessupdate() {
        Url::remember();
        $this->redirect(['site/login']);
    }
    /*
     * ##################################################################################################
     */

    /*
     * Action to get autocomplete results for concept names in a magic search box
     */
    public function actionAutoCompleteConcepts($expansion, $max_num = 7, $term) {
        $concepts = Concepts::autocomplete($term, $max_num);

        if (empty($concepts)) {
            $concepts = ['No suggestions found'];
        }

        return json_encode($concepts);
    }

    /*
     * Action to redirect to page that displays papers of particular authors
     */
    public function actionAuthor() {
        //IF post parameters are set, then continue with a redirect in order to get prettyURLs
        if (! empty(Yii::$app->request->post())) {
            $author = Yii::$app->request->post('author');
            $ordering = Yii::$app->request->post('ordering');

            return $this->redirect(Url::to(['site/author', 'ordering' => $ordering, 'author' => $author]));
        }

        //Get author keyword
        $author = Yii::$app->request->get('author');
        //Get ordering, if set
        $ordering = (Yii::$app->request->get('ordering') != '' && Yii::$app->request->get('ordering') != null) ? Yii::$app->request->get('ordering') : '';

        //Create author's paper fetcher
        $authors_paper_fetcher = new AuthorPaperFetcher($author, $ordering);
        //Get the number of distinct names found
        $distinct_names = $authors_paper_fetcher->synonym_author_list;

        //If there's a single author for that name, render his page
        if ($authors_paper_fetcher->full_name_given || count($distinct_names) == 1 || count($distinct_names) == 0) {
            //Get author name & surname
            $author_full_keyword = $authors_paper_fetcher->author_kwd;

            //Don't need this line - it happens by default in the paper fetcher when we only have one author!
            //$author = $authors_paper_fetcher->format_author_name($author_full_keyword);

            //Get author's papers
            $author_papers = [];
            $author_papers_data = $authors_paper_fetcher->get_author_papers();
            $author_papers = $author_papers_data['author_papers'];
            $pagination = $author_papers_data['pagination'];
            $actual_author = $authors_paper_fetcher->author_kwd;
            $found_results = true;

            if (count($distinct_names) == 0) {
                $found_results = false;
            }

            return $this->render('authorpapers', ['author' => $actual_author, 'author_papers' => $author_papers, 'model' => $authors_paper_fetcher, 'ordering' => $ordering, 'pagination' => $pagination, 'found_results' => $found_results]);
        }
        //Redirect to name disambiguation in this case

        //Apply the author formatting to each of them
        $distinct_names = array_map([$authors_paper_fetcher, 'format_author_name'], $distinct_names);
        //Sort the names in order for them to appear alphabetically
        sort($distinct_names, SORT_NATURAL);

        //Paginate
        $pagination = new Pagination(['totalCount' => count($distinct_names)]);

        //Get statistics for authors found - ONLY in the currently examined range
        $author_stats = $authors_paper_fetcher->get_synonym_author_stats(array_slice($distinct_names, $pagination->offset, $pagination->limit));

        return $this->render('authordisambiguation', ['author' => $author, 'synonym_list' => array_slice($distinct_names, $pagination->offset, $pagination->limit), 'author_stats_array' => $author_stats, 'pagination' => $pagination]);
    }

    // 	action used to render citations modal list via ajax
    public function actionGetCitations() {
        $paper_id = Yii::$app->request->get('paper_id');
        $citations = Article::getCitations($paper_id);
        $citations = SearchForm::get_impact_class($citations);

        $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');

        return $this->renderPartial('papers_list', [
            'warning' => 'The citation list may be incomplete. This list contains all citations that BIP software was able to retrieve.',
            'papers' => $citations,
            'impact_indicators' => $impact_indicators
        ]);
    }

    public function actionGetReferences() {
        $paper_id = Yii::$app->request->get('paper_id');
        $references = Article::getReferences($paper_id);
        $references = SearchForm::get_impact_class($references);
        $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');

        return $this->renderPartial('papers_list', [
            'warning' => 'The reference list may be incomplete. This list contains all references that BIP software was able to retrieve.',
            'papers' => $references,
            'impact_indicators' => $impact_indicators
        ]);
    }

    public function actionGetVersions() {
        if (($gate = $this->enforceHumanGate()) !== null) {
            return $gate;
        }

        $openaire_id = Yii::$app->request->get('openaire_id');
        $versions = Article::getVersions($openaire_id);
        $versions = SearchForm::get_impact_class($versions);
        $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');

        return $this->renderPartial('papers_list', [
            'warning' => 'This list contains duplicate records, as identified by the <a href="https://graph.openaire.eu/docs/graph-production-workflow/deduplication" class="main-green" target="_blank">OpenAIRE deduplication algorithm</a> based on metadata analysis.',
            'papers' => $versions,
            'impact_indicators' => $impact_indicators,
            'hide_bookmark' => true
        ]);
    }

    public function actionGetRelationsData() {
        $source_internal_id = Yii::$app->request->get('source_internal_id');
        $target_dois = Yii::$app->request->get('target_dois');
        $relations = Article::getRelationsData($target_dois, $source_internal_id);
        $relations = SearchForm::get_impact_class($relations);
        $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');

        return $this->renderPartial('papers_list', [
            'warning' => 'This section provides a list of relationships associated with the selected work.',
            'papers' => $relations,
            'impact_indicators' => $impact_indicators
        ]);
    }

    public function actionSaveSurveyCredits() {
        $model = new SurveyCreditsForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            // do something meaningful here about $model ...
            // print_r($model->name);
            return $this->render('survey_end', ['credits_model' => $model]);
        }
    }

    public function actionDataPolicy() {
        return $this->render('data_policy');
    }

    /*
     * Page to opt out of Google Analytics
     *
     * @author: Kostis Zagganas (First Version: September 2018)
     */
    public function actionPrivacySettings() {
        $form_params =
        [
            'action' => Url::toRoute(['site/privacy-settings']),
            'options' => [
                'class' => 'analytics_opt_out_form',
                'id' => 'analytics_form'
            ],
            'method' => 'GET'
        ];

        /*
         * Read cookie. If it exists, set checkbox value to false
         */
        $cookies = Yii::$app->request->cookies;

        if (isset($_COOKIE['bipAnalyticsOptOut'])) {
            $cookieValue = false;
        } else {
            $cookieValue = true;
        }

        /*
         * If form has submitted read the form field. If it hasn't use the cookie value.
         */
        $boxValue = isset($_GET['analytics_opt_out']) ? (bool) $_GET['analytics_opt_out'] : $cookieValue;

        $boxLabel = $boxValue ? 'You are currently opted in. Click here to opt out.' : 'You are currently opted out. Click here to opt in.';

        $cookies = \Yii::$app->response->cookies;

        /*
         * If the form has submitted
         */
        if (isset($_GET['analytics_opt_out'])) {
            /*
             * If the checkbox is set or the cookie does not exist delete cookie or else add a new cookie
             */
            if ($boxValue == true) {
                /*
                 * NOTE: For some weird reason, $cookie->remove does not work in Yii,
                 * so we have to do it manually with PHP.
                 */
                unset($_COOKIE['bipAnalyticsOptOut']);
                setcookie('bipAnalyticsOptOut', null, -1, '/');
            } else {
                /*
                 * NOTE: For some weird reason, the following commented code part does not work
                 */
                setcookie('bipAnalyticsOptOut', 1, 0, '/');
            }
            // print_r($cookies);
        }
        /*
         * Load the opt-out page
         */
        return $this->render('privacy_settings', ['form_params' => $form_params, 'boxValue' => $boxValue, 'boxLabel' => $boxLabel]);
    }

    public function actionAcceptCookies() {
        $cookies = Yii::$app->response->cookies;
        $cookies->add(new \yii\web\Cookie([
                            'name' => 'BipCookiesAccept',
                            'value' => 'yes',
                            'expire' => 0,
                                            ]));
    }

    public function actionGetSimilarArticles() {
        $paper_id = Yii::$app->request->get('paper_id');
        $similar_papers = SearchForm::getSimilarArticles($paper_id);
        $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');

        return $this->renderPartial('papers_list', [
            'papers' => $similar_papers,
            'impact_indicators' => $impact_indicators
        ]);
    }

    public function actionDownloadBibtex() {
        if (($gate = $this->enforceHumanGate()) !== null) {
            return $gate;
        }

        $doi = Yii::$app->request->get('doi');
        $bibtex = (string) Article::getBibtex($doi);

        return Article::formatBibtexHtml($bibtex);
    }

    public function actionGetPdfLink() {
        if (($gate = $this->enforceHumanGate()) !== null) {
            return $gate;
        }

        $doi = Yii::$app->request->get('doi');

        return Article::getPDFLink($doi);
    }

    public function actionGetPaperPdf() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $internal_id = Yii::$app->request->get('internal_id');

        if (! $internal_id) {
            return [
                'success' => false,
                'message' => 'Missing internal_id'
            ];
        }

        // get all DOI entries for this paper
        $doi_entries = PmcPaperPids::find()
            ->where([
                'paper_id' => $internal_id,
                'pid_type' => 'doi'
            ])
            ->all();

        if (empty($doi_entries)) {
            return [
                'success' => false,
                'message' => 'No DOI found'
            ];
        }

        // try each DOI until a working PDF is found
        foreach ($doi_entries as $entry) {
            $doi = $entry->doi;

            $pdf_link = Article::getPDFLink($doi);

            if (! empty($pdf_link) && Article::validatePDFLink($pdf_link)) {
                return [
                    'success' => true,
                    'pdf_url' => $pdf_link,
                    'doi' => $doi
                ];
            }
        }

        return [
            'success' => false,
            'message' => 'No PDF found'
        ];
    }

    public function actionPaperRankings() {
        $dois = Yii::$app->request->get('dois');
        $dois = explode(',', $dois);
        $papers = [];

        $papers = SearchForm::getReadings($dois);

        return json_encode($papers);
    }

    public function actionData() {
        // format articles in millions
        $articlesCount = floor(Article::find()->count() / 1000000);

        // format citations number in billions
        $citations = Article::getCitationsCount();
        $citationsCount = floor($citations / 1000000000);
        $citationsCount = $citationsCount . '.' . floor(($citations - 1000000000) / 1000000);

        return $this->render('data', [
            'articlesCount' => $articlesCount,
            'citationsCount' => $citationsCount
        ]);
    }

    public function actionIndicators() {
        $indicators = Indicators::find()->all();

        // Organize data into a nested array
        $organizedIndicators = [];
        $levels = [
            'Work' => 'Article-level Indicators',
            'Researcher' => 'Researcher-level Indicators'
        ];

        foreach ($indicators as $indicator) {
            if (isset($indicator->level) && isset($levels[$indicator->level])) {
                $category = $levels[$indicator->level];
            } else {
                $category = 'Unknown Level'; // Default value for unknown or missing levels
            }
            $family = $indicator->semantics . ' Indicators';

            $organizedIndicators[$category][$family][$indicator->name] = [
                'Intuition' => $indicator->intuition,
                'Parameters' => $indicator->parameters,
                'Data & calculation' => $indicator->calculation,
                'Limitations' => $indicator->limitations,
                'Availability' => $indicator->availability,
                'Code' => $indicator->code,
                'References' => $indicator->references,
            ];
        }

        return $this->render('indicators', [
            'indicators' => $organizedIndicators,
        ]);
    }

    public function actionHome() {
        return $this->render('home');
    }

    public function actionVotePaper() {
        Yii::$app->response->format = Response::FORMAT_JSON;

        // Check if user is logged in
        if (Yii::$app->user->isGuest) {
            return [
                'success' => false,
                'message' => 'You must be logged in to vote',
                'like_count' => 0,
                'dislike_count' => 0,
            ];
        }

        $user_id = Yii::$app->user->id;
        $paper_id = (int) Yii::$app->request->post('paper_id');
        $vote_type = Yii::$app->request->post('vote_type');
        $space_url_suffix = Yii::$app->request->post('space_url_suffix');
        $query = Yii::$app->request->post('query');
        $ordering = Yii::$app->request->post('ordering');
        $paper_rank = Yii::$app->request->post('paper_rank') ? (int) Yii::$app->request->post('paper_rank') : null;
        $remove = (int) Yii::$app->request->post('remove', 0);

        // Validate vote_type
        if (! in_array($vote_type, ['like', 'dislike'])) {
            return [
                'success' => false,
                'message' => 'Invalid vote type',
                'like_count' => 0,
                'dislike_count' => 0,
            ];
        }

        // Validate query and ordering are provided
        if (empty($query) || empty($ordering)) {
            return [
                'success' => false,
                'message' => 'Query and ordering parameters are required',
                'like_count' => 0,
                'dislike_count' => 0,
            ];
        }

        try {
            if ($remove == 1) {
                // Delete the vote (matching query and ordering to delete the specific vote)
                LikeDislikeRecords::deleteVote($user_id, $paper_id, $space_url_suffix, $query, $ordering);
                $message = 'Vote removed';
            } else {
                // Save or update vote (query and ordering are now part of the unique key)
                LikeDislikeRecords::saveVote($user_id, $paper_id, $space_url_suffix, $vote_type, $query, $ordering, $paper_rank);
                $message = 'Vote saved';
            }

            // Get updated counts
            $counts = LikeDislikeRecords::getVoteCounts($paper_id, $space_url_suffix);

            return [
                'success' => true,
                'message' => $message,
                'like_count' => $counts['like_count'],
                'dislike_count' => $counts['dislike_count'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error processing vote: ' . $e->getMessage(),
                'like_count' => 0,
                'dislike_count' => 0,
            ];
        }
    }

    /**
     * Returns user's votes for multiple papers.
     *
     * @return \yii\web\Response JSON response
     */
    public function actionGetUserVotes() {
        Yii::$app->response->format = Response::FORMAT_JSON;

        // If user is guest, return empty votes
        if (Yii::$app->user->isGuest) {
            return [
                'success' => false,
                'votes' => [],
            ];
        }

        $user_id = Yii::$app->user->id;
        $paper_ids = Yii::$app->request->post('paper_ids', []);
        $space_url_suffix = Yii::$app->request->post('space_url_suffix');
        $query = Yii::$app->request->post('query');
        $ordering = Yii::$app->request->post('ordering');

        if (empty($paper_ids) || ! is_array($paper_ids)) {
            return [
                'success' => false,
                'votes' => [],
            ];
        }

        // Validate query and ordering are provided
        if (empty($query) || empty($ordering)) {
            return [
                'success' => false,
                'message' => 'Query and ordering parameters are required',
                'votes' => [],
            ];
        }

        // Convert paper_ids to integers
        $paper_ids = array_map('intval', $paper_ids);

        // Get votes filtered by query and ordering
        $votes = LikeDislikeRecords::getUserVotesBatch(
            $user_id,
            $paper_ids,
            $space_url_suffix,
            $query,
            $ordering
        );

        return [
            'success' => true,
            'votes' => $votes,
        ];
    }

    /**
     * Handles vote submission for annotations.
     *
     * @return \yii\web\Response JSON response
     */
    public function actionVoteAnnotation() {
        Yii::$app->response->format = Response::FORMAT_JSON;

        // Check if user is logged in
        if (Yii::$app->user->isGuest) {
            return [
                'success' => false,
                'message' => 'You must be logged in to vote',
            ];
        }

        $user_id = Yii::$app->user->id;
        $paper_id = (int) Yii::$app->request->post('paper_id');
        $annotation_type_id = (int) Yii::$app->request->post('annotation_type_id');
        $annotation_id = Yii::$app->request->post('annotation_id');
        $annotation_name = Yii::$app->request->post('annotation_name');
        $space_url_suffix = Yii::$app->request->post('space_url_suffix');
        $vote_type = Yii::$app->request->post('vote_type');
        $remove = (int) Yii::$app->request->post('remove', 0);

        // Validate inputs
        if (empty($paper_id) || empty($annotation_type_id) || empty($annotation_id) || empty($annotation_name) || empty($space_url_suffix)) {
            return [
                'success' => false,
                'message' => 'Missing required parameters',
            ];
        }

        // Validate vote_type
        if (! in_array($vote_type, ['like', 'dislike'])) {
            return [
                'success' => false,
                'message' => 'Invalid vote type',
            ];
        }

        // Check if space has annotation voting enabled
        $space_model = Spaces::find()->where(['url_suffix' => $space_url_suffix])->one();

        if (! $space_model || ! $space_model->enable_like_dislike_annotations) {
            // Return success=false but don't show error message - buttons should be hidden
            return [
                'success' => false,
                'message' => 'Voting on annotations is not enabled for this space',
                'silent_fail' => true, // Flag to indicate this is expected and shouldn't show alert
            ];
        }

        try {
            if ($remove == 1) {
                // Delete the vote
                LikeDislikeAnnotations::deleteVote($user_id, $paper_id, $annotation_type_id, $annotation_id, $space_url_suffix);
                $message = 'Vote removed';
            } else {
                // Save or update vote
                LikeDislikeAnnotations::saveVote($user_id, $paper_id, $annotation_type_id, $annotation_id, $annotation_name, $space_url_suffix, $vote_type);
                $message = 'Vote saved';
            }

            // Get updated user vote
            $user_vote = LikeDislikeAnnotations::getUserVote($user_id, $paper_id, $annotation_type_id, $annotation_id, $space_url_suffix);

            return [
                'success' => true,
                'message' => $message,
                'user_vote' => $user_vote,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error processing vote: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Returns user's votes for annotations.
     *
     * @return \yii\web\Response JSON response
     */
    public function actionGetUserAnnotationVotes() {
        Yii::$app->response->format = Response::FORMAT_JSON;

        // If user is guest, return empty votes
        if (Yii::$app->user->isGuest) {
            return [
                'success' => false,
                'votes' => [],
            ];
        }

        $user_id = Yii::$app->user->id;
        $paper_id = (int) Yii::$app->request->post('paper_id');
        $space_url_suffix = Yii::$app->request->post('space_url_suffix');

        if (empty($paper_id) || empty($space_url_suffix)) {
            return [
                'success' => false,
                'message' => 'Missing required parameters',
                'votes' => [],
            ];
        }

        // Check if space has annotation voting enabled
        $space_model = Spaces::find()->where(['url_suffix' => $space_url_suffix])->one();

        if (! $space_model || ! $space_model->enable_like_dislike_annotations) {
            return [
                'success' => false,
                'message' => 'Voting on annotations is not enabled for this space',
                'silent_fail' => true, // Flag to indicate this is expected and shouldn't show alert
                'votes' => [],
            ];
        }

        // Get all votes for this paper
        $votes = LikeDislikeAnnotations::find()
            ->where([
                'user_id' => $user_id,
                'paper_id' => $paper_id,
                'space_url_suffix' => $space_url_suffix,
            ])
            ->all();

        // Build response array: annotation_id => action
        $votes_array = [];

        foreach ($votes as $vote) {
            $votes_array[$vote->annotation_id] = $vote->action;
        }

        return [
            'success' => true,
            'votes' => $votes_array,
        ];
    }

    public function actionSettings() {
        $user_id = Yii::$app->user->id;

        $user = User::findIdentity($user_id);

        // unlink orcid profile
        $unlink_profile = Yii::$app->request->get('unlink_profile');

        if ($unlink_profile == true) {
            if (isset($user->researcher)) {
                $user->researcher->delete();
            }

            $has_profile = false;
        } else {
            $has_profile = isset($user->researcher);
        }

        return $this->render('settings', [
            'user' => $user,
            'has_profile' => $has_profile,
            'unlink_profile' => $unlink_profile,
        ]);
    }

    public function actionOrcidLogin() {
        $redirect_uri = Url::to(['site/orcid-callback'], true);
        $authUrl = Orcid::getAuthorizationUrl($redirect_uri);

        return $this->redirect($authUrl);
    }

    public function actionOrcidCallback() {
        $redirect_uri = Url::to(['site/orcid-callback'], true);
        $orcid_data = Orcid::authorize(Yii::$app->request->get('code'), $redirect_uri);

        if ($orcid_data) {
            $auth_id = $orcid_data->orcid;
            $auth_provider = 'ORCID';

            $researcher = Researcher::findOne(['orcid' => $auth_id]);

            $user = null;
            // if a researcher is found with the ORCID, log them in
            if ($researcher) {
                $user = $researcher->user;

            // else check if a user is registered (through orcid) with the same ORCID
            } else {
                $user = User::findOne(['auth_id' => $auth_id]);
            }

            // no user is found, redirect to register user with orcid
            if (! $user) {
                Yii::$app->session->set('auth_provider', 'ORCID');
                Yii::$app->session->set('auth_id', $auth_id);
                Yii::$app->session->set('orcid_access_token', $orcid_data->access_token ?? '');
                Yii::$app->session->set('orcid_name', $orcid_data->name ?? '');

                return $this->redirect(['site/login', 'signup' => 1]);
            }

            if (! $user->isEmailVerified()) {
                Yii::$app->session->setFlash(
                    'warning',
                    'Please verify your email before logging in. Check your inbox for the confirmation link. '
                    . Html::a('Resend verification email', ['site/resend-verification', 'email' => $user->email], ['class' => 'main-green'])
                );

                return $this->redirect(['site/login']);
            }

            $user->loginWithSession(User::LOGIN_DURATION_REMEMBER_ME);

            return $this->redirect(['site/index']);
        }

        Yii::$app->session->setFlash('error', 'ORCID authentication failed.');

        return $this->redirect(['site/login']);
    }

    public function actionFeedback() {
        if (Yii::$app->user->isGuest) {
            throw new NotFoundHttpException('You must be logged in to submit feedback.');
        }

        $model = new FeedbackForm();
        $userEmail = Yii::$app->user->identity->email;

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            Yii::$app->mailer->compose()
                ->setTo(Yii::$app->params['adminEmail'])
                ->setCc($userEmail)
                ->setFrom([Yii::$app->params['adminEmail'] => 'Bip! Services'])
                ->setSubject("Feedback: {$model->category}")
                ->setTextBody("Subject: {$model->title}\n\nDescription: {$model->description}\n\nFrom: {$userEmail}")
                ->send();

            Yii::$app->session->setFlash('success', 'Your feedback has been submitted.');

            return $this->refresh();
        }

        return $this->render('feedback', ['model' => $model]);
    }

    public function actionSummarize() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        try {
            if (Yii::$app->user->isGuest) {
                throw new \Exception('You must be logged in to use summarization.');
            }

            $userId = Yii::$app->user->id;
            $threshold = AdminOptions::getValue('summarize_button_threshold') ?? 40;

            if (! SummaryUsage::logAndCheckQuota($userId)) {
                throw new \Exception("You have reached your daily quota of {$threshold} summarizations.");
            }

            $paperIds = Yii::$app->request->post('paperIds');
            $limit = Yii::$app->request->post('limit');
            $keywords = Yii::$app->request->post('keywords');
            $source = Yii::$app->request->post('source', '');
            $profileUserId = (int) Yii::$app->request->post('profileUserId', 0);
            $profileName = trim((string) Yii::$app->request->post('profileName', ''));
            $mode = trim((string) Yii::$app->request->post('mode', ''));

            if (empty($paperIds)) {
                throw new \Exception('No papers provided');
            }

            $paperIds = array_values(array_filter(array_map('intval', (array) $paperIds)));
            $limit = (int) $limit;
            $limitedPaperIds = array_slice($paperIds, 0, max(1, $limit));

            if ($mode !== '' && ! in_array($mode, ['concise', 'lit_review'], true)) {
                throw new \Exception('Invalid summary mode.');
            }

            $isScholarSummary = ($source === 'scholar');
            $paperSelect = ['id' => 'internal_id', 'doi', 'pmc_paper.openaire_id', 'title', 'abstract', 'journal', 'year'];

            if ($isScholarSummary) {
                $paperSelect['authors'] = 'authors';
            }

            $papers = (new \yii\db\Query())
                ->select($paperSelect)
                ->from('pmc_paper')
                ->leftJoin('pmc_paper_pids', 'pmc_paper.internal_id = pmc_paper_pids.paper_id')
                ->where(['in', 'internal_id', $limitedPaperIds])
                ->groupBy('internal_id')
                ->orderBy(new \yii\db\Expression('FIELD(internal_id, ' . implode(',', $limitedPaperIds) . ')'))
                ->limit(max(1, $limit))
                ->all();

            if (empty($papers)) {
                throw new \Exception('No papers found');
            }

            if ($isScholarSummary) {
                if ($profileUserId <= 0) {
                    throw new \Exception('Missing profile owner for scholar summary.');
                }

                // Build the same paper shapes as the public scholar profile: concepts (topics) + involvement (roles).
                $papersForConcepts = [];

                foreach ($papers as $paper) {
                    $papersForConcepts[] = ['internal_id' => (int) ($paper['id'] ?? 0)];
                }
                $papersForConcepts = Concepts::getConcepts($papersForConcepts, 'internal_id');
                $papersForConcepts = SearchForm::get_concepts_impact_class($papersForConcepts);
                $papersForConcepts = Involvement::getInvolvement(['papers' => $papersForConcepts], $profileUserId)['papers'];
                // Raw concepts omit reported_scholar_topics; strip topics the owner marked irrelevant (matches visitor-facing profile).
                $papersForConcepts = Scholar::excludeReportedScholarTopicsFromConcepts($papersForConcepts, $profileUserId);

                $papersForConceptsById = \yii\helpers\ArrayHelper::index($papersForConcepts, 'internal_id');

                foreach ($papers as $idx => $paper) {
                    $paperId = (int) $paper['id'];

                    $enriched = $papersForConceptsById[$paperId] ?? [];

                    // Summarize service: topic strings + human-readable CRediT-style role labels per paper.
                    $papers[$idx]['topics'] = array_column($enriched['concepts'] ?? [], 'display_name');
                    $papers[$idx]['contribution_roles'] = array_map(
                        [Involvement::class, 'labelForInvolvementId'],
                        (array) ($enriched['involvement'] ?? [])
                    );
                }
            }

            $user = Yii::$app->user->identity;
            $aiModel = $user->getAiModel();

            $summarizePayload = [
                'papers' => $papers,
                'topic_name' => $isScholarSummary ? $profileName : $keywords,
                'model' => $aiModel,
            ];

            if ($isScholarSummary) {
                // Map UI mode onto scholar-specific prompts; default stays narrative (concise).
                $summarizePayload['prompt_key'] = ($mode === 'lit_review')
                    ? 'scholar-overview'
                    : 'scholar-narrative';
            } elseif ($source === 'readings') {
                $summarizePayload['prompt_key'] = 'readings';
            } elseif ($mode === 'lit_review' || $mode === 'concise') {
                $summarizePayload['prompt_key'] = $mode;
            }

            $client = Yii::$app->httpClient;
            $response = $client->createRequest()
                ->setMethod('POST')
                ->setUrl(Yii::$app->params['summarizeService'] . '/summarize/')
                ->addHeaders(['Content-Type' => 'application/json'])
                ->setContent(Json::encode($summarizePayload))
                ->send();

            if ($response->isOk) {
                $summary = $response->data['summary'] ?? 'No summary available';

                return SummaryFormatter::formatSummaryWithReferences($summary, $papers);
            }

            throw new \Exception('Failed to summarize results.');
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public function actionCheckSummaryQuota() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        if (Yii::$app->user->isGuest) {
            return [
                'quotaReached' => false,
                'used' => 0,
                'limit' => (int) (AdminOptions::getValue('summarize_button_threshold') ?? 40),
                'showQuota' => true,
            ]; //true to block guests
        }

        $userId = Yii::$app->user->id;

        return SummaryUsage::isQuotaReached($userId);
    }

    public function actionChangePassword() {
        // if not logged in, redirect to login page
        $user = Yii::$app->user->identity;

        if (! $user) {
            return $this->redirect(['site/login']);
        }

        $model = new ChangePasswordForm();

        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->changePassword($user)) {
                Yii::$app->session->setFlash('success', 'Password changed successfully.');

                return $this->refresh();
            }
        }

        return $this->render('change_password', ['model' => $model]);
    }

    /**
     * Whether to record a paper view for analytics badges.
     * Skips known bots and guest requests with no Referer (typical scrapers).
     */
    private function shouldRegisterPaperView(): bool {
        $ua = Yii::$app->request->userAgent ?: '';

        if (preg_match('/bot|crawl|spider|slurp|semrush|ahrefs|petal|bytespider|gptbot|claudebot|ccbot|facebookexternal|twitterbot|linkedinbot|applebot|yandex|baidu|duckduck|ia_archiver|wget|curl\/|python-requests|scrapy|httpclient|libwww/i', $ua)) {
            return false;
        }

        if (Yii::$app->user->isGuest) {
            $ref = Yii::$app->request->referrer;

            if ($ref === null || $ref === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Soft human check for guests with no Referer and no confirmation cookie.
     * Returns a challenge page (or null if the request may proceed).
     */
    private function enforceHumanGate() {
        if (! Yii::$app->user->isGuest) {
            return null;
        }

        if (Yii::$app->request->cookies->getValue('bip_browser_ok') === '1') {
            return null;
        }

        $ref = Yii::$app->request->referrer;

        if ($ref !== null && $ref !== '') {
            return null;
        }

        if (Yii::$app->request->isAjax) {
            throw new ForbiddenHttpException('Please open this page in a browser and confirm you are human.');
        }

        return $this->render('confirm_human', [
            'returnUrl' => Yii::$app->request->absoluteUrl,
        ]);
    }

    private function sendEmailVerificationMail(User $user): void {
        Yii::$app->mailer->compose('emailVerification', [
            'username' => $user->username,
            'token' => $user->email_verify_token,
        ])
            ->setFrom([Yii::$app->params['adminEmail'] => 'Bip! Services'])
            ->setTo($user->email)
            ->setSubject('Confirm your email on BIP! Services')
            ->send();
    }

    private function clearOrcidSignupSession(): void {
        Yii::$app->session->remove('auth_provider');
        Yii::$app->session->remove('auth_id');
        Yii::$app->session->remove('orcid_access_token');
        Yii::$app->session->remove('orcid_name');
    }

    /**
     * Prefetch Finder result extras used by ResultItem (votes + reading lists).
     *
     * @param array $rows
     * @param SearchForm $search_model
     * @param Spaces|null $space_model
     * @return array{0: array, 1: ReadingList[], 2: array<int, int[]>}
     */
    private function buildFinderResultExtras(array $rows, SearchForm $search_model, $space_model): array {
        $user_votes = [];
        $own_reading_lists = [];
        $paper_reading_list_ids = [];

        if (! Yii::$app->user->isGuest &&
            isset($space_model->enable_like_dislike_records) &&
            $space_model->enable_like_dislike_records &&
            ! empty($rows)
        ) {
            $paper_ids = array_map(static function ($result) {
                return $result['internal_id'];
            }, $rows);

            if (! empty($paper_ids)) {
                $query_string = $search_model->serializeQuery();
                $ordering = $search_model->ordering ?? 'popularity';

                if (! empty($query_string) && ! empty($ordering)) {
                    $user_votes = LikeDislikeRecords::getUserVotesBatch(
                        Yii::$app->user->id,
                        $paper_ids,
                        $space_model->url_suffix,
                        $query_string,
                        $ordering
                    );
                }
            }
        }

        if (! Yii::$app->user->isGuest) {
            $viewerId = (int) Yii::$app->user->id;
            // own lists + lists shared with the viewer as admin
            $own_reading_lists = ReadingList::findEditableBy($viewerId);

            if (! empty($rows) && ! empty($own_reading_lists)) {
                $paperIds = array_map(static function ($row) {
                    return (int) $row['internal_id'];
                }, $rows);
                $paper_reading_list_ids = ReadingListPaper::listIdsForPapersEditableBy($paperIds, $viewerId);
            }
        }

        return [$user_votes, $own_reading_lists, $paper_reading_list_ids];
    }

    private function prepareSearchModels() {
        $space_url_suffix = Yii::$app->request->get('space_url_suffix');
        if ($space_url_suffix === null) {
            $space_url_suffix = Yii::$app->request->post('space_url_suffix');
        }

        [ $search_params, $space_model ] = Spaces::getSearchParams($space_url_suffix);

        // Fallback: If keywords are missing from GET parameters, inspect POST parameters
        if (trim((string) $search_params['keywords']) === '') {
            $post = Yii::$app->request->post();
            $postForm = isset($post['SearchForm']) && is_array($post['SearchForm']) ? $post['SearchForm'] : [];
            $postKeywords = $post['keywords'] ?? ($postForm['keywords'] ?? null);
            if ($postKeywords !== null && trim((string) $postKeywords) !== '') {
                $search_params['keywords'] = trim((string) $postKeywords);
            }
            if (empty($search_params['ordering']) && (! empty($post['ordering']) || ! empty($postForm['ordering']))) {
                $search_params['ordering'] = $post['ordering'] ?? $postForm['ordering'];
            }
            if (empty($search_params['relevance']) && (! empty($post['relevance']) || ! empty($postForm['relevance']))) {
                $search_params['relevance'] = $post['relevance'] ?? $postForm['relevance'];
            }
            if (empty($search_params['start_year']) && (! empty($post['start_year']) || ! empty($postForm['start_year']))) {
                $search_params['start_year'] = (int) ($post['start_year'] ?? $postForm['start_year']);
            }
            if (empty($search_params['end_year']) && (! empty($post['end_year']) || ! empty($postForm['end_year']))) {
                $search_params['end_year'] = (int) ($post['end_year'] ?? $postForm['end_year']);
            }
        }

        //Initialise the form model
        $search_model = new SearchForm(
            $search_params['ordering'],
            $search_params['keywords'],
            $search_params['location'],
            $search_params['relevance'],
            $search_params['topics'],
            $search_params['start_year'],
            $search_params['end_year'],
            $search_params['influence'],
            $search_params['popularity'],
            $search_params['impulse'],
            $search_params['cc'],
            $search_params['type'],
            $search_params['is_oa'],
            $search_params['pubmed_types'],
            $search_params['provided_by'],
            $search_params['annotations'] ?? [],
            $space_model
        );
        $search_model->annotation_values = $search_params['annotation_values'] ?? [];

        return [
            $search_model,
            $space_model,
        ];
    }
}
