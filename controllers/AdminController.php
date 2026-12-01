<?php

namespace app\controllers;

use app\models\AdminAccess;
use app\models\AdminOptions;
use app\models\AdminStats;
use app\models\ElementBulletedList;
use app\models\ElementContributions;
use app\models\ElementDividers;
use app\models\ElementDividersForm;
use app\models\ElementDropdown;
use app\models\ElementDropdownOptions;
use app\models\ElementFacets;
use app\models\ElementFacetsForm;
use app\models\ElementIndicators;
use app\models\ElementIndicatorsForm;
use app\models\ElementNarratives;
use app\models\ElementNarrativesForm;
use app\models\Elements;
use app\models\ElementsSearch;
use app\models\ElementTable;
use app\models\ElementTableHeaders;
use app\models\Facets;
use app\models\Indicators;
use app\models\IndicatorsSearch;
use app\models\ProfileTemplateCategories;
use app\models\ProfileTemplateFeedback;
use app\models\Researcher;
use app\models\Scholar;
use app\models\GraphSchema;
use app\models\Spaces;
use app\models\SpacesAnnotations;
use app\models\SpacesSynonymsExpansion;
use app\models\Templates;
use app\models\User;
use app\models\UserSearch;
use Yii;
use yii\base\InvalidArgumentException;
use yii\base\Model;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\ArrayHelper;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;

class AdminController extends BaseController {
    public $enableCsrfValidation = false;

    public function behaviors() {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => static function () {
                            return AdminAccess::canAccessAction(Yii::$app->controller->action->id);
                        },
                        'denyCallback' => static function () {
                            throw new NotFoundHttpException('Page not found.');
                        },
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete-spaces' => ['POST'],
                    'delete-indicator' => ['POST'],
                    'delete-template-category' => ['POST'],
                    'delete-template' => ['POST'],
                    'delete-element' => ['POST'],
                    'delete-template-feedback' => ['POST'],
                    'approve-template' => ['POST'],
                    'unapprove-template' => ['POST'],
                    'reject-template-approval' => ['POST'],
                    'request-template-approval' => ['POST'],
                    'update-user-role' => ['POST'],
                    'update-template-feedback-status' => ['POST'],
                    'save-spaces' => ['POST'],
                    'flush-all' => ['POST'],
                    'reorder-elements' => ['POST'],
                    'reorder-templates' => ['POST'],
                    'reorder-categories' => ['POST'],
                ],
            ],
        ];
    }

    public function getViewPath() {
        return Yii::getAlias('@app/views/site');
    }

    public function actionFlushAll() {
        // An action to flush the App cache.
        // When making changes to database tables the yii db cache should be flushed,
        // in order to immediately propagate those changes to active directory models

        Yii::$app->cache->flush();

        return 'Cache Flushed';
    }

    public function actionOverview() {
        $section = 'overview';

        $stats = new AdminStats();
        $stats->getStats();

        return $this->render('admin/main', [
            'section' => $section,
            'overview_data' => [
                'stats' => $stats,
            ],
        ]);
    }

    public function actionUsers() {
        $section = 'users';

        $searchModel = new UserSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        return $this->render('admin/main', [
            'section' => $section,
            'users_data' => [
                'searchModel' => $searchModel,
                'dataProvider' => $dataProvider,
            ],
        ]);
    }

    public function actionUpdateUserRole($id) {
        if (! Yii::$app->request->isPost) {
            throw new \yii\web\MethodNotAllowedHttpException();
        }

        $user = User::findOne((int) $id);

        if ($user === null) {
            throw new \yii\web\NotFoundHttpException('User not found.');
        }

        $role = Yii::$app->request->post('role');

        if (! in_array($role, User::roles(), true)) {
            throw new \yii\web\BadRequestHttpException('Invalid role.');
        }

        if ((int) $user->id === (int) Yii::$app->user->id) {
            Yii::$app->session->setFlash('error', 'You cannot change your own role from this page.');

            return $this->redirect(['users']);
        }

        if ($user->isSuperAdmin() && $role !== User::ROLE_SUPERADMIN) {
            $superadminCount = (int) User::find()->where(['role' => User::ROLE_SUPERADMIN])->count();

            if ($superadminCount <= 1) {
                Yii::$app->session->setFlash('error', 'Cannot change the role of the last superadmin.');

                return $this->redirect(['users']);
            }
        }

        $user->role = $role;

        if ($user->save(false, ['role'])) {
            Yii::$app->session->setFlash('success', 'User role updated.');
        } else {
            Yii::$app->session->setFlash('error', 'Failed to update user role.');
        }

        return $this->redirect(array_merge(['users'], $this->request->get()));
    }

    public function actionSpaces() {
        $section = 'spaces';

        // Editor: ?id=<space> or ?new=1. Landing: bare /admin/spaces (with optional filters).
        $space_id = Yii::$app->request->get('id', Yii::$app->request->post('space_id_update'));
        $isNew = (string) Yii::$app->request->get('new', '') === '1';

        if ($space_id || $isNew) {
            $model = Spaces::fetchSpaces($isNew ? null : $space_id);
            $modelsSpacesAnnotations = $model->isNewRecord ? [new SpacesAnnotations()] : $model->allAnnotations;
            $modelsSpacesSynonymsExpansion = $model->isNewRecord
                ? [new SpacesSynonymsExpansion()]
                : (empty($model->allSynonymsExpansion) ? [new SpacesSynonymsExpansion()] : $model->allSynonymsExpansion);

            return $this->render('admin/main', [
                'section' => $section,
                'spaces_data' => [
                    'mode' => 'edit',
                    'model' => $model,
                    'modelsSpacesAnnotations' => (empty($modelsSpacesAnnotations)) ? [new SpacesAnnotations()] : $modelsSpacesAnnotations,
                    'modelsSpacesSynonymsExpansion' => (empty($modelsSpacesSynonymsExpansion)) ? [new SpacesSynonymsExpansion()] : $modelsSpacesSynonymsExpansion,
                ],
            ]);
        }

        $filters = [
            'q' => trim((string) Yii::$app->request->get('q', '')),
            'annotation_db' => (string) Yii::$app->request->get('annotation_db', ''),
        ];

        $query = Spaces::find()->orderBy(['display_name' => SORT_ASC, 'url_suffix' => SORT_ASC]);

        if ($filters['q'] !== '') {
            $query->andWhere([
                'or',
                ['like', 'display_name', $filters['q']],
                ['like', 'url_suffix', $filters['q']],
            ]);
        }

        if ($filters['annotation_db'] !== '') {
            $query->andWhere(['annotation_db' => $filters['annotation_db']]);
        }

        $spaces = $query->with('allAnnotations')->all();
        $annotationDbOptions = array_map(static function ($db) {
            return $db['name'];
        }, Yii::$app->params['annotation_dbs'] ?? []);
        $activeFilterCount = count(array_filter([
            $filters['q'] !== '' ? $filters['q'] : null,
            $filters['annotation_db'] !== '' ? $filters['annotation_db'] : null,
        ]));

        return $this->render('admin/main', [
            'section' => $section,
            'spaces_data' => [
                'mode' => 'list',
                'spaces' => $spaces,
                'filters' => $filters,
                'annotationDbOptions' => $annotationDbOptions,
                'activeFilterCount' => $activeFilterCount,
            ],
        ]);
    }

    public function actionSaveSpaces() {
        $section = 'spaces';

        $current_space_id = Yii::$app->request->post('Spaces')['id'];
        $model = Spaces::fetchSpaces($current_space_id);

        $modelsSpacesAnnotations = $model->isNewRecord ? [new SpacesAnnotations()] : $model->allAnnotations;
        $modelsSpacesSynonymsExpansion = $model->isNewRecord ? [new SpacesSynonymsExpansion()] : (empty($model->allSynonymsExpansion) ? [new SpacesSynonymsExpansion()] : $model->allSynonymsExpansion);

        // create new or update existing
        if ($model->load(Yii::$app->request->post())) {
            // before model validation
            $model->logo_upload = UploadedFile::getInstance($model, 'logo_upload');
            $wasNewRecord = $model->isNewRecord;

            // Case: create
            if ($wasNewRecord) {
                $modelsSpacesAnnotations = SpacesAnnotations::createMultipleModels(SpacesAnnotations::classname());
                Model::loadMultiple($modelsSpacesAnnotations, Yii::$app->request->post());

                $modelsSpacesSynonymsExpansion = SpacesSynonymsExpansion::createMultipleModels(SpacesSynonymsExpansion::classname());
                Model::loadMultiple($modelsSpacesSynonymsExpansion, Yii::$app->request->post());

                $deletedSynonymsIDs = []; // No deletions for new records

            // Case: update
            } else {
                $oldIDs = ArrayHelper::map($modelsSpacesAnnotations, 'id', 'id');
                $modelsSpacesAnnotations = SpacesAnnotations::createMultipleModels(SpacesAnnotations::classname(), $modelsSpacesAnnotations);
                Model::loadMultiple($modelsSpacesAnnotations, Yii::$app->request->post());
                $deletedIDs = array_diff($oldIDs, array_filter(ArrayHelper::map($modelsSpacesAnnotations, 'id', 'id')));

                $oldSynonymsIDs = ArrayHelper::map($modelsSpacesSynonymsExpansion, 'id', 'id');
                $modelsSpacesSynonymsExpansion = SpacesSynonymsExpansion::createMultipleModels(SpacesSynonymsExpansion::classname(), $modelsSpacesSynonymsExpansion);
                Model::loadMultiple($modelsSpacesSynonymsExpansion, Yii::$app->request->post());
                $deletedSynonymsIDs = array_diff($oldSynonymsIDs, array_filter(ArrayHelper::map($modelsSpacesSynonymsExpansion, 'id', 'id')));
            }

            // Filter out empty new models before validation (to avoid validation errors)
            $modelsSpacesSynonymsExpansionToValidate = [];

            foreach ($modelsSpacesSynonymsExpansion as $synModel) {
                // Skip empty new models for validation
                if ($synModel->isNewRecord &&
                    empty($synModel->display_name) &&
                    empty($synModel->graph_entity) &&
                    empty($synModel->graph_entity_label) &&
                    empty($synModel->expansion_field)) {
                    continue;
                }
                $modelsSpacesSynonymsExpansionToValidate[] = $synModel;
            }

            // validate all models
            $valid1 = $model->validate();
            $valid2 = Model::validateMultiple($modelsSpacesAnnotations);
            $valid3 = empty($modelsSpacesSynonymsExpansionToValidate) ? true : Model::validateMultiple($modelsSpacesSynonymsExpansionToValidate);

            if ($valid1 && $valid2 && $valid3) {
                $model->uploadLogo();

                $transaction = \Yii::$app->db->beginTransaction();

                try {
                    // no need for 2nd validation
                    if ($flag = $model->save(false)) {
                        // Case: update - delete removed annotations
                        if (isset($deletedIDs) && ! empty($deletedIDs)) {
                            SpacesAnnotations::deleteAll(['id' => $deletedIDs]);
                        }

                        foreach ($modelsSpacesAnnotations as $modelSpacesAnnotations) {
                            // give id, after $model is saved
                            $modelSpacesAnnotations->spaces_id = $model->id;

                            if (! ($flag = $modelSpacesAnnotations->save(false))) {
                                $transaction->rollBack();
                                break;
                            }
                        }

                        // Case: update - delete removed synonyms expansions
                        if ($flag && isset($deletedSynonymsIDs) && ! empty($deletedSynonymsIDs)) {
                            SpacesSynonymsExpansion::deleteAll(['id' => $deletedSynonymsIDs]);
                        }

                        if ($flag) {
                            // Use the filtered list for saving (non-empty models only)
                            foreach ($modelsSpacesSynonymsExpansionToValidate as $modelSpacesSynonymsExpansion) {
                                // give id, after $model is saved
                                $modelSpacesSynonymsExpansion->spaces_id = $model->id;

                                // Ensure enabled has a default value if not set
                                if ($modelSpacesSynonymsExpansion->enabled === null || $modelSpacesSynonymsExpansion->enabled === '') {
                                    $modelSpacesSynonymsExpansion->enabled = 1;
                                }

                                if (! ($flag = $modelSpacesSynonymsExpansion->save(false))) {
                                    $transaction->rollBack();
                                    break;
                                }
                            }
                        }
                    }

                    if ($flag) {
                        // Form is submitted and validation passes, save the spaces data
                        $transaction->commit();
                        Yii::$app->session->setFlash('success', $wasNewRecord ? 'Space created.' : 'Space updated.');

                        return $this->redirect(['spaces', 'id' => $model->id]);
                    }
                } catch (Exception $e) {
                    $transaction->rollBack();
                }
            }
        }

        // if model load, validate or save fails, return editor with errors
        return $this->render('admin/main', [
            'section' => $section,
            'spaces_data' => [
                'mode' => 'edit',
                'model' => $model,
                'modelsSpacesAnnotations' => (empty($modelsSpacesAnnotations)) ? [new SpacesAnnotations()] : $modelsSpacesAnnotations,
                'modelsSpacesSynonymsExpansion' => (empty($modelsSpacesSynonymsExpansion)) ? [new SpacesSynonymsExpansion()] : $modelsSpacesSynonymsExpansion,
            ],
        ]);
    }

    public function actionDeleteSpaces() {
        $space_id = Yii::$app->request->get('space_id');

        $model = Spaces::fetchSpaces($space_id);

        // logo exists
        if (isset($model->logo)) {
            // remove logo
            unlink($model->uploadLogoPath(true) . $model->logo);
        }
        // Spaces annotations will also get deleted (mysql ON DELETE CASCADE)
        $model->delete();
        Yii::$app->session->setFlash('success', 'Space deleted.');

        return $this->redirect(['spaces']);
    }

    /**
     * JSON: graph entity labels for the selected annotation DB / graph system.
     */
    public function actionGraphEntities() {
        return $this->asJson($this->graphSchemaListResponse(static function (string $annotationDb, string $graphDbSystem, string $q) {
            return GraphSchema::listEntities($annotationDb, $graphDbSystem, $q);
        }));
    }

    /**
     * JSON: property keys for a graph entity label (identifier / label dropdowns).
     */
    public function actionGraphEntityProperties() {
        $entity = trim((string) Yii::$app->request->get('entity', ''));

        if ($entity === '') {
            return $this->asJson(['success' => false, 'message' => 'Graph entity is required.', 'results' => []]);
        }

        return $this->asJson($this->graphSchemaListResponse(static function (string $annotationDb, string $graphDbSystem, string $q) use ($entity) {
            return GraphSchema::listEntityProperties($annotationDb, $graphDbSystem, $entity, $q);
        }));
    }

    /**
     * JSON: relationship + neighbor label pairs for multi-hop path building.
     */
    public function actionGraphEntityNeighbors() {
        $entity = trim((string) Yii::$app->request->get('entity', ''));
        $direction = (string) Yii::$app->request->get('direction', 'out');
        $annotationDb = (string) Yii::$app->request->get('annotation_db', '');
        $graphDbSystem = (string) Yii::$app->request->get('graph_db_system', '');
        $q = (string) Yii::$app->request->get('q', Yii::$app->request->get('term', ''));

        if ($entity === '') {
            return $this->asJson(['success' => false, 'message' => 'Graph entity is required.', 'results' => []]);
        }

        try {
            $neighbors = GraphSchema::listEntityNeighbors($annotationDb, $graphDbSystem, $entity, $direction, $q);
        } catch (InvalidArgumentException $e) {
            return $this->asJson(['success' => false, 'message' => $e->getMessage(), 'results' => []]);
        } catch (\Throwable $e) {
            Yii::warning('Graph neighbor lookup failed: ' . $e->getMessage(), __METHOD__);

            return $this->asJson([
                'success' => false,
                'message' => 'Could not load neighbors from the graph database.',
                'results' => [],
            ]);
        }

        $results = [];

        foreach ($neighbors as $neighbor) {
            $results[] = [
                'id' => $neighbor['rel'] . '|' . $neighbor['target'],
                'text' => '-[:' . $neighbor['rel'] . ']->(:' . $neighbor['target'] . ')',
                'rel' => $neighbor['rel'],
                'target' => $neighbor['target'],
            ];
        }

        // Adjust display text for inbound
        if ($direction === 'in') {
            foreach ($results as &$result) {
                $result['text'] = '<-[:' . $result['rel'] . ']-(:' . $result['target'] . ')';
            }
            unset($result);
        }

        return $this->asJson(['success' => true, 'results' => $results]);
    }

    /**
     * @param callable(string,string,string):string[] $fetcher
     * @return array{success: bool, message?: string, results: array<int, array{id: string, text: string}>}
     */
    private function graphSchemaListResponse(callable $fetcher): array {
        $annotationDb = (string) Yii::$app->request->get('annotation_db', '');
        $graphDbSystem = (string) Yii::$app->request->get('graph_db_system', '');
        $q = (string) Yii::$app->request->get('q', Yii::$app->request->get('term', ''));

        try {
            $values = $fetcher($annotationDb, $graphDbSystem, $q);
        } catch (InvalidArgumentException $e) {
            return ['success' => false, 'message' => $e->getMessage(), 'results' => []];
        } catch (\Throwable $e) {
            Yii::warning('Graph schema lookup failed: ' . $e->getMessage(), __METHOD__);

            return [
                'success' => false,
                'message' => 'Could not load options from the graph database.',
                'results' => [],
            ];
        }

        $results = [];

        foreach ($values as $value) {
            $results[] = ['id' => $value, 'text' => $value];
        }

        return ['success' => true, 'results' => $results];
    }

    /**
     * Handles vote submission for papers.
     *
     * @return \yii\web\Response JSON response
     */
    public function actionOptions() {
        $section = 'thresholds';

        $threshold = (int) AdminOptions::getValue('summarize_button_threshold');

        if (Yii::$app->request->isPost) {
            $newValue = (int) Yii::$app->request->post('threshold');
            AdminOptions::setValue('summarize_button_threshold', $newValue);
            Yii::$app->session->setFlash('success', 'Threshold updated successfully.');

            return $this->redirect(['options']);
        }

        return $this->render('admin/main', [
            'section' => 'options',
            'options_data' => [
                'threshold' => $threshold,
            ],
        ]);
    }

    /**
     * Profile Templates landing page: categories sidebar + filterable template cards.
     * Selecting a category also shows its settings form (admins) and lets admins reorder its templates.
     */
    public function actionProfiles() {
        $section = 'profiles';
        $isEditorOnly = AdminAccess::isTemplateEditorOnly();
        $canManageCategories = AdminAccess::canManageTemplateCategories();
        $languages = Yii::$app->params['languages'] ?? [];

        $filters = [
            'category' => (int) $this->request->get('category') ?: null,
            'status' => $this->request->get('status'),
            'owner' => $isEditorOnly ? null : ((int) $this->request->get('owner') ?: null),
            'language' => $this->request->get('language'),
            'q' => trim((string) $this->request->get('q', '')),
        ];

        if (! array_key_exists((string) $filters['status'], Templates::listingStatusLabels())) {
            $filters['status'] = null;
        }

        if (! array_key_exists((string) $filters['language'], $languages)) {
            $filters['language'] = null;
        }

        $categories = ProfileTemplateCategories::find()
            ->orderBy(ProfileTemplateCategories::adminListOrder())
            ->all();
        $currentCategory = null;

        foreach ($categories as $category) {
            if ((int) $category->id === $filters['category']) {
                $currentCategory = $category;
            }
        }

        if ($currentCategory === null) {
            $filters['category'] = null;
        }

        // Template counts per category (only the templates this user may see)
        $countsQuery = Templates::find()
            ->select(['COUNT(*)', 'profile_template_category_id'])
            ->groupBy('profile_template_category_id')
            ->indexBy('profile_template_category_id');
        AdminAccess::applyMyTemplatesFilter($countsQuery);
        $categoryCounts = array_map('intval', $countsQuery->column());

        $categoryTable = ProfileTemplateCategories::tableName();
        $templatesQuery = Templates::find()
            ->joinWith('profileTemplateCategory')
            ->with('owner')
            ->orderBy(array_merge(
                ProfileTemplateCategories::adminListOrder($categoryTable),
                ProfileTemplateCategories::adminListOrder(Templates::tableName())
            ));
        AdminAccess::applyMyTemplatesFilter($templatesQuery);

        $ownerFilterQuery = clone $templatesQuery;

        if ($filters['category'] !== null) {
            $templatesQuery->andWhere([Templates::tableName() . '.profile_template_category_id' => $filters['category']]);
        }

        if ($filters['status'] !== null) {
            Templates::applyListingStatusFilter($templatesQuery, $filters['status'], Templates::tableName());
        }

        if ($filters['owner'] !== null) {
            $templatesQuery->andWhere([Templates::tableName() . '.owner_user_id' => $filters['owner']]);
        }

        if ($filters['language'] !== null) {
            $templatesQuery->andWhere([Templates::tableName() . '.language' => $filters['language']]);
        }

        if ($filters['q'] !== '') {
            $templatesQuery->andWhere([
                'or',
                ['like', Templates::tableName() . '.name', $filters['q']],
                ['like', Templates::tableName() . '.url_name', $filters['q']],
            ]);
        }

        $templates = $templatesQuery->all();

        $elementCounts = [];

        if (! empty($templates)) {
            $elementCounts = array_map('intval', Elements::find()
                ->select(['COUNT(*)', 'template_id'])
                ->where(['template_id' => ArrayHelper::getColumn($templates, 'id')])
                ->groupBy('template_id')
                ->indexBy('template_id')
                ->column());
        }

        $owners = [];

        if (! $isEditorOnly) {
            $ownerIds = array_filter(array_unique($ownerFilterQuery->select(Templates::tableName() . '.owner_user_id')->column()));

            if (! empty($ownerIds)) {
                $owners = ArrayHelper::map(
                    User::find()->where(['id' => $ownerIds])->orderBy(['username' => SORT_ASC])->all(),
                    'id',
                    'username'
                );
            }
        }

        $researcher = Researcher::findOne(['user_id' => Yii::$app->user->id]);
        $previewOrcid = ($researcher !== null && (string) $researcher->orcid !== '')
            ? $researcher->orcid
            : Yii::$app->params['defaultTemplatePreviewOrcid'];

        $hasNonCategoryFilters = $filters['status'] !== null || $filters['owner'] !== null ||
            $filters['language'] !== null || $filters['q'] !== '';

        return $this->render('admin/main', [
            'section' => $section,
            'profiles_data' => [
                'categories' => $categories,
                'categoryCounts' => $categoryCounts,
                'currentCategory' => $currentCategory,
                'templates' => $templates,
                'elementCounts' => $elementCounts,
                'filters' => $filters,
                'owners' => $owners,
                'languages' => $languages,
                'isEditorOnly' => $isEditorOnly,
                'canManageCategories' => $canManageCategories,
                'canReorderTemplates' => $canManageCategories && $currentCategory !== null && ! $hasNonCategoryFilters,
                'pendingCount' => AdminAccess::canReviewTemplateApproval()
                    ? (int) Templates::findPendingApprovalQuery()->count()
                    : 0,
                'previewOrcid' => $previewOrcid,
            ],
        ]);
    }

    public function actionIndicators() {
        $section = 'indicators';

        $searchIndicatorModel = new IndicatorsSearch();
        $indicatorDataProvider = $searchIndicatorModel->search($this->request->queryParams);

        return $this->render('admin/main', [
            'section' => $section,
            'indicators_data' => [
                'indicatorDataProvider' => $indicatorDataProvider
            ]
        ]);
    }

    /**
     * Displays a single Indicators model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionViewIndicator($id) {
        $section = 'indicators';

        return $this->render('admin/indicators/view-indicator', [
            'section' => $section,
            'indicatorModel' => $this->findIndicatorModel($id),
        ]);
    }

    /**
     * Creates a new Indicators model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreateIndicator() {
        $section = 'indicators';

        $indicatorModel = new Indicators();

        if ($this->request->isPost) {
            if ($indicatorModel->load($this->request->post()) && $indicatorModel->save()) {
                return $this->redirect(['view-indicator', 'id' => $indicatorModel->id]);
            }
        } else {
            $indicatorModel->loadDefaultValues();
        }

        return $this->render('admin/indicators/create-update-indicator', [
            'section' => $section,
            'indicatorModel' => $indicatorModel,
        ]);
    }

    /**
     * Updates an existing Indicators model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdateIndicator($id) {
        $section = 'indicators';

        $indicatorModel = $this->findIndicatorModel($id);

        if ($this->request->isPost && $indicatorModel->load($this->request->post()) && $indicatorModel->save()) {
            return $this->redirect(['view-indicator', 'id' => $indicatorModel->id]);
        }

        return $this->render('admin/indicators/create-update-indicator', [
            'section' => $section,
            'indicatorModel' => $indicatorModel,
        ]);
    }

    /**
     * Deletes an existing Indicators model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDeleteIndicator($id) {
        $section = 'indicators';

        $this->findIndicatorModel($id)->delete();

        return $this->redirect(['indicators']);
    }

    /**
     * Legacy route: a category is now shown on the landing page, filtered by that category.
     */
    public function actionViewTemplateCategory($id) {
        return $this->redirect(['profiles', 'category' => (int) $id]);
    }

    /**
     * Creates a new ProfileTemplateCategories model, then shows it on the landing page.
     * @return string|\yii\web\Response
     */
    public function actionCreateTemplateCategory() {
        $section = 'profiles';

        $templateCategoryModel = new ProfileTemplateCategories();

        if ($this->request->isPost) {
            if ($templateCategoryModel->load($this->request->post()) && $templateCategoryModel->save()) {
                Yii::$app->session->setFlash('success', 'Category created.');

                return $this->redirect(['profiles', 'category' => $templateCategoryModel->id]);
            }
        } else {
            $templateCategoryModel->loadDefaultValues();
        }

        return $this->render('admin/profiles/create-update-template-category', [
            'section' => $section,
            'templateCategoryModel' => $templateCategoryModel,
        ]);
    }

    /**
     * Updates a ProfileTemplateCategories model (posted from the landing page's category settings).
     * Shows the standalone form again only when validation fails.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdateTemplateCategory($id) {
        $section = 'profiles';

        $templateCategoryModel = $this->findTemplateCategoryModel($id);

        if ($this->request->isPost && $templateCategoryModel->load($this->request->post()) && $templateCategoryModel->save()) {
            Yii::$app->session->setFlash('success', 'Category saved.');

            return $this->redirect(['profiles', 'category' => $templateCategoryModel->id]);
        }

        return $this->render('admin/profiles/create-update-template-category', [
            'section' => $section,
            'templateCategoryModel' => $templateCategoryModel,
        ]);
    }

    /**
     * Deletes an empty ProfileTemplateCategories model.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDeleteTemplateCategory($id) {
        $categoryModel = $this->findTemplateCategoryModel($id);

        if ($categoryModel->getTemplates()->exists()) {
            Yii::$app->session->setFlash('danger', 'This category still has templates. Move or delete them first.');

            return $this->redirect(['profiles', 'category' => $categoryModel->id]);
        }

        $categoryModel->delete();
        Yii::$app->session->setFlash('success', 'Category deleted.');

        return $this->redirect(['profiles']);
    }

    /**
     * Legacy route: templates are viewed and edited in the template editor.
     */
    public function actionViewTemplate($id) {
        return $this->redirect(['update-template', 'id' => (int) $id]);
    }

    public function actionRequestTemplateApproval($id) {
        $templateModel = $this->findEditableTemplateModel($id);

        if (! AdminAccess::canRequestTemplateApproval($templateModel)) {
            Yii::$app->session->setFlash('danger', 'This template cannot be submitted to be listed.');

            return $this->redirectToViewTemplate($templateModel->id);
        }

        if ($templateModel->requestApproval()) {
            Yii::$app->session->setFlash('success', 'Listing requested. An admin will review your template.');
        }

        return $this->redirectToViewTemplate($templateModel->id);
    }

    public function actionApproveTemplate($id) {
        if (! AdminAccess::canReviewTemplateApproval()) {
            throw new \yii\web\ForbiddenHttpException('You are not allowed to list templates.');
        }

        $templateModel = $this->findTemplateModel($id);
        $templateModel->markApproved((int) Yii::$app->user->id);
        $templateModel->save(false);
        Yii::$app->session->setFlash('success', 'Template listed.');

        return $this->redirectToViewTemplate($templateModel->id);
    }

    public function actionRejectTemplateApproval($id) {
        if (! AdminAccess::canReviewTemplateApproval()) {
            throw new \yii\web\ForbiddenHttpException('You are not allowed to decline listing requests.');
        }

        $templateModel = $this->findTemplateModel($id);
        $templateModel->clearApprovalRequest();
        $templateModel->save(false, ['approval_requested_at']);
        Yii::$app->session->setFlash('success', 'Listing request declined. The template editor can revise and resubmit.');

        return $this->redirectToViewTemplate($templateModel->id);
    }

    public function actionUnapproveTemplate($id) {
        if (! AdminAccess::canReviewTemplateApproval()) {
            throw new \yii\web\ForbiddenHttpException('You are not allowed to unlist templates.');
        }

        $templateModel = $this->findTemplateModel($id);
        $templateModel->markUnapproved();
        $templateModel->save(false);
        Yii::$app->session->setFlash('success', 'Template unlisted.');

        return $this->redirectToViewTemplate($templateModel->id);
    }

    public function actionUpdateTemplateFeedbackStatus($id, $template_id) {
        $this->findTemplateModel($template_id);
        $feedback = ProfileTemplateFeedback::findOne(['id' => $id, 'template_id' => $template_id]);

        if (! $feedback) {
            throw new \yii\web\NotFoundHttpException('Feedback item not found');
        }

        $status = Yii::$app->request->post('status');

        if (! in_array($status, [ProfileTemplateFeedback::STATUS_RESOLVED, ProfileTemplateFeedback::STATUS_DENIED], true)) {
            Yii::$app->session->setFlash('danger', 'Invalid feedback status.');

            return $this->redirectToViewTemplate((int) $template_id, 'feedback');
        }

        $feedback->status = $status;
        $feedback->admin_note = Yii::$app->request->post('admin_note');
        $feedback->resolved_by_user_id = Yii::$app->user->id;
        $feedback->resolved_at = date('Y-m-d H:i:s');
        $feedback->save(false);

        Yii::$app->session->setFlash('success', 'Feedback status updated.');

        return $this->redirectToViewTemplate((int) $template_id, 'feedback');
    }

    public function actionDeleteTemplateFeedback($id, $template_id) {
        $this->findTemplateModel($template_id);
        $feedback = ProfileTemplateFeedback::findOne(['id' => $id, 'template_id' => $template_id]);

        if (! $feedback) {
            throw new \yii\web\NotFoundHttpException('Feedback item not found');
        }

        if ($feedback->status === ProfileTemplateFeedback::STATUS_PENDING) {
            Yii::$app->session->setFlash('danger', 'Only answered feedback can be removed.');

            return $this->redirectToViewTemplate((int) $template_id, 'feedback');
        }

        $feedback->delete();

        return $this->redirectToViewTemplate((int) $template_id, 'feedback');
    }

    /**
     * Creates a new Templates model, then continues in the template editor.
     * @return string|\yii\web\Response
     */
    public function actionCreateTemplate($profile_template_category_id = null) {
        $templateModel = new Templates();

        if ($this->request->isPost) {
            if ($templateModel->load($this->request->post())) {
                if (AdminAccess::isTemplateEditorOnly()) {
                    $templateModel->owner_user_id = (int) Yii::$app->user->id;
                }

                if ($templateModel->save()) {
                    if (! AdminAccess::isTemplateEditorOnly()) {
                        $templateModel->markApproved((int) Yii::$app->user->id);
                        $templateModel->save(false);
                    }

                    Yii::$app->session->setFlash('success', 'Template created. You can now add its elements.');

                    return $this->redirect(['update-template', 'id' => $templateModel->id, '#' => 'elements']);
                }
            }
        } else {
            $templateModel->loadDefaultValues();

            if ($profile_template_category_id !== null) {
                $templateModel->profile_template_category_id = (int) $profile_template_category_id;
            }
        }

        return $this->renderTemplateEditor($templateModel, true);
    }

    /**
     * Template editor: settings, elements (ordered) and feedback on one page.
     * Users who may only view the template get it read-only.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdateTemplate($id) {
        $templateModel = $this->findTemplateModel($id);
        $canEdit = AdminAccess::canEditTemplate($templateModel);

        if ($this->request->isPost) {
            if (! $canEdit) {
                throw new NotFoundHttpException('The requested page does not exist.');
            }

            if ($templateModel->load($this->request->post()) && $templateModel->save()) {
                Yii::$app->session->setFlash('success', 'Template settings saved.');

                return $this->redirect(['update-template', 'id' => $templateModel->id]);
            }
        }

        return $this->renderTemplateEditor($templateModel, $canEdit);
    }

    /**
     * Deletes a Templates model, then returns to its list.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDeleteTemplate($id) {
        $templateModel = $this->findEditableTemplateModel($id);
        $templateModel->delete();
        Yii::$app->session->setFlash('success', 'Template deleted.');

        return $this->redirect(AdminAccess::getTemplateBackUrl($templateModel));
    }

    /**
     * Legacy route: elements are viewed (read-only) and edited in the element editor.
     */
    public function actionViewElement($id, $template_id) {
        return $this->redirect(['update-element', 'id' => (int) $id, 'template_id' => (int) $template_id]);
    }

    /**
     * Creates a new Elements model. Without a valid `type`, shows the element type picker.
     * On success returns to the template's Elements tab (or the picker, for "Save & add another").
     * @return string|\yii\web\Response
     */
    public function actionCreateElement($template_id, $type = null) {
        $section = 'profiles';

        $templateModel = $this->findEditableTemplateModel($template_id);

        $elementModel = new Elements();

        // No (valid) type chosen yet: show the element type picker.
        if (! $this->request->isPost && ! array_key_exists((string) $type, Elements::typeLabels())) {
            return $this->render('admin/profiles/element-type-picker', [
                'section' => $section,
                'templateModel' => $templateModel,
            ]);
        }
        $indicatorList = Indicators::find()->orderBy(['level' => SORT_ASC, 'semantics' => SORT_ASC])->all();

        $elementIndicatorsFormModel = new ElementIndicatorsForm();
        $elementNarrativesFormModel = new ElementNarrativesForm();
        $elementDividersFormModel = new ElementDividersForm();
        $elementContributionsModel = new ElementContributions();
        $elementDropdownModel = new ElementDropdown();
        $elementDropdownOptionsModels = [new ElementDropdownOptions()];
        $elementTableModel = new ElementTable();
        $elementTableHeadersModels = [new ElementTableHeaders()];
        $elementFacetsFormModel = new ElementFacetsForm();
        $elementBulletedListModel = new ElementBulletedList();
        $elementNarrativesModel = new ElementNarratives();
        $elementFacetsForMargins = new ElementFacets();
        $elementIndicatorsForMargins = new ElementIndicators();

        $semanticsOrder = ['Impact', 'Productivity', 'Open Science', 'Career Stage'];
        $indicatorOrder = [];

        if ($this->request->isPost) {
            if ($elementModel->load($this->request->post()) && $elementModel->save()) {
                $lastOrder = Elements::find()
                    ->select('MAX(`order`)')
                    ->where(['template_id' => $template_id])
                    ->scalar();

                $elementModel->order = $lastOrder ? $lastOrder + 1 : 1;

                $validationPassed = true;

                switch ($elementModel->type) {
                    case 'Indicators':
                        if ($elementIndicatorsFormModel->load($this->request->post()) && $elementIndicatorsFormModel->validate()) {
                            $semanticsOrder = $elementIndicatorsFormModel->semanticsOrder;

                            if (is_string($semanticsOrder)) {
                                $semanticsOrder = json_decode($semanticsOrder, true);
                            }
                            $semanticsOrder = is_array($semanticsOrder) ? array_map('strtolower', $semanticsOrder) : [];
                            $semanticsOrderIndex = array_flip($semanticsOrder);

                            $indicatorOrder = $elementIndicatorsFormModel->indicatorOrder;

                            if (is_string($indicatorOrder)) {
                                $indicatorOrder = json_decode($indicatorOrder, true);
                            }
                            $indicatorOrder = is_array($indicatorOrder) ? array_map('strtolower', $indicatorOrder) : [];
                            $indicatorOrderIndex = array_flip($indicatorOrder);

                            $selectedIndicators = $elementIndicatorsFormModel->selectedIndicators;

                            // Load margin data outside the loop
                            $elementIndicatorsForMargins->load($this->request->post());

                            if (! empty($selectedIndicators)) {
                                $firstIndicator = true;

                                foreach ($selectedIndicators as $indicatorId => $status) {
                                    $elementIndicators = new ElementIndicators();
                                    $elementIndicators->element_id = $elementModel->id;
                                    $elementIndicators->indicator_id = $indicatorId;
                                    $elementIndicators->status = $status;

                                    $semantics = strtolower($elementIndicators->indicator->semantics);
                                    $elementIndicators->semantics_order = isset($semanticsOrderIndex[$semantics]) ? $semanticsOrderIndex[$semantics] + 1 : null;
                                    $elementIndicators->indicator_order = isset($indicatorOrderIndex[$indicatorId]) ? $indicatorOrderIndex[$indicatorId] + 1 : null;
                                    $elementIndicators->linked_contribution_element_id = $elementIndicatorsFormModel->linked_contribution_element_id ?? null;
                                    if ($elementIndicators->hasAttribute('display_mode')) {
                                        $elementIndicators->display_mode = $elementIndicatorsFormModel->display_mode;
                                    }
                                    if ($elementIndicators->hasAttribute('background')) {
                                        $elementIndicators->background = $elementIndicatorsFormModel->background;
                                    }

                                    // Store margins on the first ElementIndicators record only
                                    if ($firstIndicator) {
                                        $elementIndicators->margin_top = $elementIndicatorsForMargins->margin_top;
                                        $elementIndicators->margin_right = $elementIndicatorsForMargins->margin_right;
                                        $elementIndicators->margin_bottom = $elementIndicatorsForMargins->margin_bottom;
                                        $elementIndicators->margin_left = $elementIndicatorsForMargins->margin_left;
                                        $firstIndicator = false;
                                    }

                                    $elementIndicators->save();
                                }
                            }
                        } elseif ($elementIndicatorsFormModel->load($this->request->post())) {
                            // Validation failed
                            $validationPassed = false;
                        }
                        break;
                    case 'Narrative':
                        if ($elementNarrativesFormModel->load($this->request->post()) && $elementNarrativesModel->load($this->request->post())) {
                            $elementNarrativesModel->element_id = $elementModel->id;
                            $elementNarrativesModel->title = $elementNarrativesFormModel->title;
                            $elementNarrativesModel->heading_type = $elementNarrativesFormModel->heading_type;
                            $elementNarrativesModel->description = $elementNarrativesFormModel->description;
                            $elementNarrativesModel->tip = $elementNarrativesFormModel->tip;
                            $elementNarrativesModel->hide_when_empty = $elementNarrativesFormModel->hide_when_empty;
                            $elementNarrativesModel->limit_value = $elementNarrativesFormModel->limit_value;
                            $elementNarrativesModel->limit_type = $elementNarrativesFormModel->limit_type;
                            $elementNarrativesModel->save();
                        }
                        break;
                    case 'Contributions List':
                        if ($elementContributionsModel->load($this->request->post())) {
                            $elementContributionsModel->element_id = $elementModel->id;
                            $elementContributionsModel->save();
                        }
                        break;
                    case 'Dropdown':
                        if ($elementDropdownModel->load($this->request->post())) {
                            $elementDropdownModel->element_id = $elementModel->id;

                            $elementDropdownOptionsModels = SpacesAnnotations::createMultipleModels(ElementDropdownOptions::classname());
                            Model::loadMultiple($elementDropdownOptionsModels, $this->request->post());

                            // validate all models
                            $valid1 = $elementDropdownModel->validate();
                            $valid2 = Model::validateMultiple($elementDropdownOptionsModels);

                            if ($valid1 && $valid2) {
                                $transaction = \Yii::$app->db->beginTransaction();

                                try {
                                    if ($dropdownFlag = $elementDropdownModel->save(false)) {
                                        foreach ($elementDropdownOptionsModels as $elementDropdownOptionsModel) {
                                            $elementDropdownOptionsModel->element_dropdown_id = $elementDropdownModel->id;

                                            if (! ($dropdownFlag = $elementDropdownOptionsModel->save(false))) {
                                                $transaction->rollBack();
                                                break;
                                            }
                                        }
                                    }

                                    if ($dropdownFlag) {
                                        $transaction->commit();
                                    }
                                } catch (Exception $e) {
                                    $transaction->rollBack();
                                    $dropdownFlag = false;
                                }
                            }
                        }
                        break;
                    case 'Table':
                        if ($elementTableModel->load($this->request->post())) {
                            $elementTableModel->element_id = $elementModel->id;

                            $elementTableHeadersModels = SpacesAnnotations::createMultipleModels(ElementTableHeaders::classname());
                            Model::loadMultiple($elementTableHeadersModels, $this->request->post());

                            // validate all models
                            $valid1 = $elementTableModel->validate();
                            $valid2 = Model::validateMultiple($elementTableHeadersModels);

                            if ($valid1 && $valid2) {
                                $transaction = \Yii::$app->db->beginTransaction();

                                try {
                                    if ($tableFlag = $elementTableModel->save(false)) {
                                        foreach ($elementTableHeadersModels as $elementTableHeadersModel) {
                                            $elementTableHeadersModel->element_table_id = $elementTableModel->id;

                                            if (! ($tableFlag = $elementTableHeadersModel->save(false))) {
                                                $transaction->rollBack();
                                                break;
                                            }
                                        }
                                    }

                                    if ($tableFlag) {
                                        $transaction->commit();
                                    }
                                } catch (Exception $e) {
                                    $transaction->rollBack();
                                    $tableFlag = false;
                                }
                            }
                        }
                        break;
                    case 'Section Divider':
                        if ($elementDividersFormModel->load($this->request->post())) {
                            $elementDividersModel = new ElementDividers();
                            $elementDividersModel->element_id = $elementModel->id;
                            $elementDividersModel->title = $elementDividersFormModel->title;
                            $elementDividersModel->heading_type = $elementDividersFormModel->heading_type;
                            $elementDividersModel->description = $elementDividersFormModel->description;
                            $elementDividersModel->show_description_tooltip = $elementDividersFormModel->show_description_tooltip;
                            $elementDividersModel->top_padding = $elementDividersFormModel->top_padding;
                            $elementDividersModel->bottom_padding = $elementDividersFormModel->bottom_padding;
                            $elementDividersModel->show_top_hr = $elementDividersFormModel->show_top_hr;
                            $elementDividersModel->show_bottom_hr = $elementDividersFormModel->show_bottom_hr;
                            $elementDividersModel->margin_top = $elementDividersFormModel->margin_top;
                            $elementDividersModel->margin_right = $elementDividersFormModel->margin_right;
                            $elementDividersModel->margin_bottom = $elementDividersFormModel->margin_bottom;
                            $elementDividersModel->margin_left = $elementDividersFormModel->margin_left;
                            $elementDividersModel->save();
                        }
                        break;
                    case 'Facets':
                        if ($elementFacetsFormModel->load($this->request->post()) && $elementFacetsFormModel->validate()) {
                            $selectedFacets = $elementFacetsFormModel->selectedFacets;

                            $facets = [];

                            foreach ($selectedFacets as $selFacet) {
                                $parts = explode('-', $selFacet);
                                $facet_type = $parts[0];
                                $opts = $parts[1] ?? null;

                                if (! isset($facets[$facet_type])) {
                                    $facets[$facet_type] = [];
                                }

                                if ($opts !== null) {
                                    $facets[$facet_type][] = $opts;
                                }
                            }

                            $firstFacet = true;

                            foreach ($facets as $facet_type => $opts) {
                                $newFacet = new Facets();
                                $newFacet->selected = true;
                                $newFacet->type = $facet_type;

                                foreach ($opts as $opt) {
                                    switch ($opt) {
                                        case 'visualize_opt':
                                            $newFacet->visualize_opt = true;
                                            break;
                                        case 'numbers_opt':
                                            $newFacet->numbers_opt = true;
                                            break;
                                        case 'border_opt':
                                            $newFacet->border_opt = true;
                                            break;
                                    }
                                }

                                $newFacet->save();

                                $elementFacets = new ElementFacets();
                                $elementFacets->element_id = $elementModel->id;
                                $elementFacets->facet_id = $newFacet->id;
                                $elementFacets->linked_contribution_element_id = $elementFacetsFormModel->linked_contribution_element_id ?? null;
                                if ($elementFacets->hasAttribute('background')) {
                                    $elementFacets->background = $elementFacetsFormModel->background;
                                }
                                if ($elementFacets->hasAttribute('placement')) {
                                    $elementFacets->placement = $elementFacetsFormModel->placement;
                                }

                                // Store margins on the first ElementFacets record only
                                if ($firstFacet && $elementFacetsForMargins->load($this->request->post())) {
                                    $elementFacets->margin_top = $elementFacetsForMargins->margin_top;
                                    $elementFacets->margin_right = $elementFacetsForMargins->margin_right;
                                    $elementFacets->margin_bottom = $elementFacetsForMargins->margin_bottom;
                                    $elementFacets->margin_left = $elementFacetsForMargins->margin_left;
                                    $firstFacet = false;
                                }

                                $elementFacets->save();
                            }
                        } elseif ($elementFacetsFormModel->load($this->request->post())) {
                            // Validation failed
                            $validationPassed = false;
                        }
                        break;
                    case 'Bulleted List':
                        if ($elementBulletedListModel->load($this->request->post())) {
                            $elementBulletedListModel->element_id = $elementModel->id;
                            $elementBulletedListModel->save();
                        }
                        break;
                }

                // update elementModel->order and redirect only if validation passed
                if ($validationPassed && $elementModel->save()) {
                    return $this->redirectAfterElementSave((int) $elementModel->template_id, 'Element added.');
                } elseif (! $validationPassed) {
                    // Delete the element if validation failed
                    $elementModel->delete();
                }
            }
        } else {
            $elementModel->loadDefaultValues();
            $elementModel->type = $type;
            // load the default values from table schema, instead of default null initialization
            $elementContributionsModel->loadDefaultValues();
            $elementBulletedListModel->loadDefaultValues();
        }

        return $this->render('admin/profiles/create-update-element', [
            'section' => $section,
            'templateModel' => $templateModel,
            'indicatorList' => $indicatorList,
            'elementFacetsFormModel' => $elementFacetsFormModel,
            'elementIndicatorsFormModel' => $elementIndicatorsFormModel,
            'elementNarrativesFormModel' => $elementNarrativesFormModel,
            'elementDividersFormModel' => $elementDividersFormModel,
            'elementContributionsModel' => $elementContributionsModel,
            'elementDropdownModel' => $elementDropdownModel,
            'elementDropdownOptionsModels' => (empty($elementDropdownOptionsModels)) ? [new ElementDropdownOptions()] : $elementDropdownOptionsModels,
            'elementTableModel' => $elementTableModel,
            'elementTableHeadersModels' => (empty($elementTableHeadersModels)) ? [new ElementTableHeaders()] : $elementTableHeadersModels,
            'elementBulletedListModel' => $elementBulletedListModel,
            'elementNarrativesModel' => $elementNarrativesModel,
            'elementFacetsForMargins' => $elementFacetsForMargins,
            'elementIndicatorsForMargins' => $elementIndicatorsForMargins,
            'elementModel' => $elementModel,
            'semanticsOrder' => $semanticsOrder,
            'indicatorOrder' => $indicatorOrder,
            'readOnly' => false,
        ]);
    }

    /**
     * Element editor for an existing element; read-only for users who may only view the template.
     * On success returns to the template's Elements tab.
     * @param int $id ID
     * @param int $template_id Template ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdateElement($id, $template_id) {
        $section = 'profiles';

        $templateModel = $this->findTemplateModel($template_id);
        $elementModel = $this->findElementModel($id, $template_id);
        $readOnly = ! AdminAccess::canEditTemplate($templateModel);

        if ($readOnly && $this->request->isPost) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        $elementFacetsModel = $elementModel->elementFacets;
        $elementIndicatorsModel = $elementModel->elementIndicators;
        $elementNarrativesModel = $elementModel->elementNarratives;
        $elementDividersModel = $elementModel->elementDividers;
        $elementContributionsModel = $elementModel->elementContributions;
        $elementDropdownModel = $elementModel->elementDropdown;
        $elementDropdownOptionsModels = $elementDropdownModel->elementDropdownOptions ?? null;
        $elementBulletedListModel = $elementModel->elementBulletedList;
        $elementTableModel = $elementModel->elementTable;
        $elementTableHeadersModels = $elementTableModel->elementTableHeaders ?? null;
        $indicatorList = Indicators::find()->orderBy(['level' => SORT_ASC, 'semantics' => SORT_ASC])->all();
        $elementIndicatorsFormModel = new ElementIndicatorsForm();
        $elementNarrativesFormModel = new ElementNarrativesForm();
        $elementDividersFormModel = new ElementDividersForm();
        $elementFacetsFormModel = new ElementFacetsForm();

        // For margins: use first ElementFacets record if exists
        $elementFacetsForMargins = ($elementFacetsModel && count($elementFacetsModel) > 0) ? $elementFacetsModel[0] : new ElementFacets();

        if (! empty($elementFacetsModel) && $elementFacetsModel[0]->hasAttribute('background')) {
            $elementFacetsFormModel->background = Elements::normaliseBackground($elementFacetsModel[0]->background);
        }

        if (! empty($elementFacetsModel) && $elementFacetsModel[0]->hasAttribute('placement')
            && in_array($elementFacetsModel[0]->placement, ElementFacets::PLACEMENTS, true)) {
            $elementFacetsFormModel->placement = $elementFacetsModel[0]->placement;
        }

        // For indicators margins: use first ElementIndicators record that has margins, if exists
        $elementIndicatorsForMargins = new ElementIndicators();

        if ($elementIndicatorsModel && count($elementIndicatorsModel) > 0) {
            foreach ($elementIndicatorsModel as $ei) {
                if (! empty($ei->margin_top) || ! empty($ei->margin_right) || ! empty($ei->margin_bottom) || ! empty($ei->margin_left)) {
                    $elementIndicatorsForMargins = $ei;
                    break;
                }
            }
        }

        $semanticsOrder = ['Impact', 'Productivity', 'Open Science', 'Career Stage'];
        $indicatorOrder = [];

        $existing_facets = [];

        if ($elementFacetsModel) {
            foreach ($elementFacetsModel as $element_facet) {
                $existing_facets[] = [
                    'type' => $element_facet->facet->type,
                    'selected' => $element_facet->facet->selected,
                    'visualize_opt' => $element_facet->facet->visualize_opt,
                    'numbers_opt' => $element_facet->facet->numbers_opt,
                    'border_opt' => $element_facet->facet->border_opt,
                    'linked_contribution_element_id' => $element_facet->linked_contribution_element_id,
                ];
            }
        }

        $existing_indicators = [];

        if ($elementIndicatorsModel) {
            foreach ($elementIndicatorsModel as $element_indicator) {
                $existing_indicators[] = [
                    'id' => $element_indicator->indicator->id,
                    'status' => $element_indicator->status,
                    'semantics_order' => $element_indicator->semantics_order,
                    'semantics' => $element_indicator->indicator->semantics,
                    'indicator_order' => $element_indicator->indicator_order,
                    'linked_contribution_element_id' => $element_indicator->linked_contribution_element_id,
                ];
            }
        }

        if (! empty($elementIndicatorsModel)) {
            $firstRow = $elementIndicatorsModel[0];
            $elementIndicatorsFormModel->display_mode = ($firstRow->hasAttribute('display_mode') && in_array($firstRow->display_mode, ElementIndicators::DISPLAY_MODES, true))
                ? $firstRow->display_mode
                : ElementIndicators::DISPLAY_VERBOSE;
            $elementIndicatorsFormModel->background = $firstRow->hasAttribute('background')
                ? Elements::normaliseBackground($firstRow->background)
                : Elements::BACKGROUND_NONE;
        }

        if ($this->request->isPost) {
            if ($elementModel->load($this->request->post()) && $elementModel->save()) {
                $validationPassed = true;

                switch ($elementModel->type) {
                    case 'Indicators':
                        if ($elementIndicatorsFormModel->load($this->request->post()) && $elementIndicatorsFormModel->validate()) {
                            $selectedIndicators = $elementIndicatorsFormModel->selectedIndicators;

                            $semanticsOrder = $elementIndicatorsFormModel->semanticsOrder;

                            if (is_string($semanticsOrder)) {
                                $semanticsOrder = json_decode($semanticsOrder, true);
                            }
                            $semanticsOrder = is_array($semanticsOrder) ? array_map('strtolower', $semanticsOrder) : [];
                            $semanticsOrderIndex = array_flip($semanticsOrder);

                            $indicatorOrder = $elementIndicatorsFormModel->indicatorOrder;

                            if (is_string($indicatorOrder)) {
                                $indicatorOrder = json_decode($indicatorOrder, true);
                            }
                            $indicatorOrder = is_array($indicatorOrder) ? array_map('strtolower', $indicatorOrder) : [];
                            $indicatorOrderIndex = array_flip($indicatorOrder);

                            // Load margin data outside the loop
                            $elementIndicatorsForMargins->load($this->request->post());

                            ElementIndicators::deleteAll(['element_id' => $id]);

                            if (! empty($selectedIndicators)) {
                                $firstIndicator = true;

                                foreach ($selectedIndicators as $indicatorId => $status) {
                                    $elementIndicators = new ElementIndicators();
                                    $elementIndicators->element_id = $id;
                                    $elementIndicators->indicator_id = $indicatorId;
                                    $elementIndicators->status = $status;

                                    $semantics = strtolower($elementIndicators->indicator->semantics);
                                    $elementIndicators->semantics_order = isset($semanticsOrderIndex[$semantics]) ? $semanticsOrderIndex[$semantics] + 1 : null;
                                    $elementIndicators->indicator_order = isset($indicatorOrderIndex[$indicatorId]) ? $indicatorOrderIndex[$indicatorId] + 1 : null;
                                    $elementIndicators->linked_contribution_element_id = $elementIndicatorsFormModel->linked_contribution_element_id ?? null;
                                    if ($elementIndicators->hasAttribute('display_mode')) {
                                        $elementIndicators->display_mode = $elementIndicatorsFormModel->display_mode;
                                    }
                                    if ($elementIndicators->hasAttribute('background')) {
                                        $elementIndicators->background = $elementIndicatorsFormModel->background;
                                    }

                                    // Store margins on the first ElementIndicators record only
                                    if ($firstIndicator) {
                                        $elementIndicators->margin_top = $elementIndicatorsForMargins->margin_top;
                                        $elementIndicators->margin_right = $elementIndicatorsForMargins->margin_right;
                                        $elementIndicators->margin_bottom = $elementIndicatorsForMargins->margin_bottom;
                                        $elementIndicators->margin_left = $elementIndicatorsForMargins->margin_left;
                                        $firstIndicator = false;
                                    }

                                    $elementIndicators->save();
                                }
                            }
                        } elseif ($elementIndicatorsFormModel->load($this->request->post())) {
                            // Validation failed
                            $validationPassed = false;
                        }
                        break;
                    case 'Narrative':
                        if ($elementNarrativesFormModel->load($this->request->post()) && $elementNarrativesModel->load($this->request->post())) {
                            $elementNarrativesModel->title = $elementNarrativesFormModel->title;
                            $elementNarrativesModel->heading_type = $elementNarrativesFormModel->heading_type;
                            $elementNarrativesModel->description = $elementNarrativesFormModel->description;
                            $elementNarrativesModel->tip = $elementNarrativesFormModel->tip;
                            $elementNarrativesModel->hide_when_empty = $elementNarrativesFormModel->hide_when_empty;
                            $elementNarrativesModel->limit_value = $elementNarrativesFormModel->limit_value;
                            $elementNarrativesModel->limit_type = $elementNarrativesFormModel->limit_type;
                            $elementNarrativesModel->save();
                        }
                        break;
                    case 'Section Divider':
                        if ($elementDividersFormModel->load($this->request->post())) {
                            $elementDividersModel->title = $elementDividersFormModel->title;
                            $elementDividersModel->heading_type = $elementDividersFormModel->heading_type;
                            $elementDividersModel->description = $elementDividersFormModel->description;
                            $elementDividersModel->show_description_tooltip = $elementDividersFormModel->show_description_tooltip;
                            $elementDividersModel->top_padding = $elementDividersFormModel->top_padding;
                            $elementDividersModel->bottom_padding = $elementDividersFormModel->bottom_padding;
                            $elementDividersModel->show_top_hr = $elementDividersFormModel->show_top_hr;
                            $elementDividersModel->show_bottom_hr = $elementDividersFormModel->show_bottom_hr;
                            $elementDividersModel->margin_top = $elementDividersFormModel->margin_top;
                            $elementDividersModel->margin_right = $elementDividersFormModel->margin_right;
                            $elementDividersModel->margin_bottom = $elementDividersFormModel->margin_bottom;
                            $elementDividersModel->margin_left = $elementDividersFormModel->margin_left;
                            $elementDividersModel->save();
                        }
                        break;
                    case 'Contributions List':
                        if ($elementContributionsModel->load($this->request->post())) {
                            // Only clear selected papers when switching between Top-K and Researcher selection modes
                            $oldUserDefined = (int) $elementContributionsModel->getOldAttribute('user_defined');
                            $oldTopK = $elementContributionsModel->getOldAttribute('top_k');
                            $newUserDefined = (int) $elementContributionsModel->user_defined;
                            $newTopK = $elementContributionsModel->top_k;

                            // Determine if we're switching modes:
                            // - user_defined changed (researcher selection toggled on/off)
                            // - top_k changed from null to value or vice versa (top-k mode toggled)
                            $userDefinedChanged = ($oldUserDefined !== $newUserDefined);
                            $topKModeChanged = (($oldTopK === null) !== ($newTopK === null));

                            if ($userDefinedChanged || $topKModeChanged) {
                                Scholar::saveSelectedPapersForList($id, []);
                            }

                            $elementContributionsModel->save();
                        }
                        break;
                    case 'Dropdown':
                        if ($elementDropdownModel->load($this->request->post())) {
                            $oldIDs = ArrayHelper::map($elementDropdownOptionsModels, 'id', 'id');
                            $elementDropdownOptionsModels = SpacesAnnotations::createMultipleModels(ElementDropdownOptions::classname(), $elementDropdownOptionsModels);
                            Model::loadMultiple($elementDropdownOptionsModels, Yii::$app->request->post());
                            $deletedIDs = array_diff($oldIDs, array_filter(ArrayHelper::map($elementDropdownOptionsModels, 'id', 'id')));

                            // validate all models
                            $valid1 = $elementDropdownModel->validate();
                            $valid2 = Model::validateMultiple($elementDropdownOptionsModels);

                            if ($valid1 && $valid2) {
                                $transaction = \Yii::$app->db->beginTransaction();

                                try {
                                    if ($dropdownFlag = $elementDropdownModel->save(false)) {
                                        if (isset($deletedIDs) && ! empty($deletedIDs)) {
                                            ElementDropdownOptions::deleteAll(['id' => $deletedIDs]);
                                        }

                                        foreach ($elementDropdownOptionsModels as $elementDropdownOptionsModel) {
                                            // give id, after elementDropdownModel is updated
                                            $elementDropdownOptionsModel->element_dropdown_id = $elementDropdownModel->id;

                                            if (! ($dropdownFlag = $elementDropdownOptionsModel->save(false))) {
                                                $transaction->rollBack();
                                                break;
                                            }
                                        }
                                    }

                                    if ($dropdownFlag) {
                                        $transaction->commit();
                                    }
                                } catch (Exception $e) {
                                    $transaction->rollBack();
                                    $dropdownFlag = false;
                                }
                            }
                        }
                        break;
                    case 'Table':
                        if ($elementTableModel->load($this->request->post())) {
                            $oldIDs = ArrayHelper::map($elementTableHeadersModels, 'id', 'id');
                            $elementTableHeadersModels = SpacesAnnotations::createMultipleModels(ElementTableHeaders::classname(), $elementTableHeadersModels);
                            Model::loadMultiple($elementTableHeadersModels, Yii::$app->request->post());
                            $deletedIDs = array_diff($oldIDs, array_filter(ArrayHelper::map($elementTableHeadersModels, 'id', 'id')));

                            // validate all models
                            $valid1 = $elementTableModel->validate();
                            $valid2 = Model::validateMultiple($elementTableHeadersModels);

                            if ($valid1 && $valid2) {
                                $transaction = \Yii::$app->db->beginTransaction();

                                try {
                                    if ($tableFlag = $elementTableModel->save(false)) {
                                        if (isset($deletedIDs) && ! empty($deletedIDs)) {
                                            ElementTableHeaders::deleteAll(['id' => $deletedIDs]);
                                        }

                                        foreach ($elementTableHeadersModels as $elementTableHeadersModel) {
                                            // give id, after elementTableModel is updated
                                            $elementTableHeadersModel->element_table_id = $elementTableModel->id;

                                            if (! ($tableFlag = $elementTableHeadersModel->save(false))) {
                                                $transaction->rollBack();
                                                break;
                                            }
                                        }
                                    }

                                    if ($tableFlag) {
                                        $transaction->commit();
                                    }
                                } catch (Exception $e) {
                                    $transaction->rollBack();
                                    $tableFlag = false;
                                }
                            }
                        }
                        break;
                    case 'Facets':
                        if ($elementFacetsFormModel->load($this->request->post()) && $elementFacetsFormModel->validate()) {
                            $selectedFacets = $elementFacetsFormModel->selectedFacets;

                            $elementFacetsModel = $elementModel->elementFacets;

                            foreach ($elementFacetsModel as $element_facet) {
                                $facet = $element_facet->facet;

                                $facet->delete();
                            }

                            $facets = [];

                            foreach ($selectedFacets as $selFacet) {
                                $parts = explode('-', $selFacet);
                                $facet_type = $parts[0];
                                $opts = $parts[1] ?? null;

                                if (! isset($facets[$facet_type])) {
                                    $facets[$facet_type] = [];
                                }

                                if ($opts !== null) {
                                    $facets[$facet_type][] = $opts;
                                }
                            }

                            $firstFacet = true;

                            foreach ($facets as $facet_type => $opts) {
                                $newFacet = new Facets();
                                $newFacet->selected = true;
                                $newFacet->type = $facet_type;

                                foreach ($opts as $opt) {
                                    switch ($opt) {
                                        case 'visualize_opt':
                                            $newFacet->visualize_opt = true;
                                            break;
                                        case 'numbers_opt':
                                            $newFacet->numbers_opt = true;
                                            break;
                                        case 'border_opt':
                                            $newFacet->border_opt = true;
                                            break;
                                    }
                                }

                                $newFacet->save();

                                $elementFacets = new ElementFacets();
                                $elementFacets->element_id = $elementModel->id;
                                $elementFacets->facet_id = $newFacet->id;
                                $elementFacets->linked_contribution_element_id = $elementFacetsFormModel->linked_contribution_element_id ?? null;
                                if ($elementFacets->hasAttribute('background')) {
                                    $elementFacets->background = $elementFacetsFormModel->background;
                                }
                                if ($elementFacets->hasAttribute('placement')) {
                                    $elementFacets->placement = $elementFacetsFormModel->placement;
                                }

                                // Store margins on the first ElementFacets record only
                                if ($firstFacet && $elementFacetsForMargins->load($this->request->post())) {
                                    $elementFacets->margin_top = $elementFacetsForMargins->margin_top;
                                    $elementFacets->margin_right = $elementFacetsForMargins->margin_right;
                                    $elementFacets->margin_bottom = $elementFacetsForMargins->margin_bottom;
                                    $elementFacets->margin_left = $elementFacetsForMargins->margin_left;
                                    $firstFacet = false;
                                }

                                $elementFacets->save();
                            }
                        } elseif ($elementFacetsFormModel->load($this->request->post())) {
                            // Validation failed
                            $validationPassed = false;
                        }
                        break;
                    case 'Bulleted List':
                        if ($elementBulletedListModel->load($this->request->post())) {
                            $elementBulletedListModel->save();
                        }
                        break;
                }
            }

            // Only redirect if validation passed
            if ($validationPassed) {
                return $this->redirectAfterElementSave((int) $template_id, 'Element saved.');
            }
        }

        return $this->render('admin/profiles/create-update-element', [
            'section' => $section,
            'templateModel' => $templateModel,
            'elementModel' => $elementModel,
            'elementIndicatorsModel' => $elementIndicatorsModel,
            'elementIndicatorsFormModel' => $elementIndicatorsFormModel,
            'elementNarrativesModel' => $elementNarrativesModel,
            'elementNarrativesFormModel' => $elementNarrativesFormModel,
            'elementDividersFormModel' => $elementDividersFormModel,
            'elementDividersModel' => $elementDividersModel,
            'elementContributionsModel' => $elementContributionsModel,
            'elementDropdownModel' => $elementDropdownModel,
            'elementDropdownOptionsModels' => (empty($elementDropdownOptionsModels)) ? [new ElementDropdownOptions()] : $elementDropdownOptionsModels,
            'elementTableModel' => $elementTableModel,
            'elementTableHeadersModels' => (empty($elementTableHeadersModels)) ? [new ElementTableHeaders()] : $elementTableHeadersModels,
            'elementFacetsFormModel' => $elementFacetsFormModel,
            'elementBulletedListModel' => $elementBulletedListModel,
            'elementFacetsForMargins' => $elementFacetsForMargins,
            'elementIndicatorsForMargins' => $elementIndicatorsForMargins,
            'indicatorList' => $indicatorList,
            'existing_indicators' => $existing_indicators,
            'existing_facets' => $existing_facets,
            'semanticsOrder' => $semanticsOrder,
            'indicatorOrder' => $indicatorOrder,
            'readOnly' => $readOnly,
        ]);
    }

    /**
     * Deletes an Elements model, then returns to the template's Elements tab.
     * @param int $id ID
     * @param int $template_id Template ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDeleteElement($id, $template_id) {
        $elementModel = $this->findEditableElementModel($id, $template_id);

        if ($elementModel->type == 'Facets') {
            $elementFacetsModel = $elementModel->elementFacets;

            foreach ($elementFacetsModel as $element_facet) {
                $facet = $element_facet->facet;
                $facet->delete();
            }
        } elseif ($elementModel->type == 'Section Divider') {
            $elementDividersModel = $elementModel->elementDividers;
            $elementDividersModel->delete();
        } elseif ($elementModel->type == 'Contributions List') {
            $elementContributionsModel = $elementModel->elementContributions;
            $elementContributionsModel->delete();
        } elseif ($elementModel->type == 'Bulleted List') {
            $elementBulletedListModel = $elementModel->elementBulletedList;
            $elementBulletedListModel->delete();
        }

        // Relevant Element options (e.g., Contributions etc.) will be automatically deleted if the corresponding table has a foreign key with ON DELETE CASCADE set.
        $elementModel->delete();
        Yii::$app->session->setFlash('success', 'Element deleted.');

        return $this->redirectToViewTemplate((int) $template_id, 'elements');
    }

    /**
     * Saves the order of a template's elements (AJAX, saved on drop).
     */
    public function actionReorderElements($template_id) {
        $templateModel = $this->findTemplateModel($template_id);

        if (! AdminAccess::canEditTemplate($templateModel)) {
            return $this->asJson(['success' => false, 'message' => 'You cannot reorder the elements of this template.']);
        }

        return $this->saveOrder(Elements::class, ['template_id' => $templateModel->id]);
    }

    /**
     * Saves the order of the templates in a category (AJAX, saved on drop; admins only).
     */
    public function actionReorderTemplates($category_id) {
        if (! AdminAccess::canManageTemplateCategories()) {
            return $this->asJson(['success' => false, 'message' => 'You cannot reorder templates.']);
        }

        $categoryModel = $this->findTemplateCategoryModel($category_id);

        return $this->saveOrder(Templates::class, ['profile_template_category_id' => $categoryModel->id]);
    }

    /**
     * Saves the order of the template categories (AJAX, saved on drop; admins only).
     */
    public function actionReorderCategories() {
        if (! AdminAccess::canManageTemplateCategories()) {
            return $this->asJson(['success' => false, 'message' => 'You cannot reorder categories.']);
        }

        return $this->saveOrder(ProfileTemplateCategories::class, []);
    }

    protected function findIndicatorModel($id) {
        if (($indicatorModel = Indicators::findOne(['id' => $id])) !== null) {
            return $indicatorModel;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * Finds the ProfileTemplateCategories model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return ProfileTemplateCategories the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findTemplateCategoryModel($id) {
        if (($templateCategoryModel = ProfileTemplateCategories::findOne(['id' => $id])) !== null) {
            return $templateCategoryModel;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * Finds the Templates model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return Templates the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findTemplateModel($id) {
        $templateModel = Templates::find()
            ->where(['id' => $id])
            ->with(['owner', 'profileTemplateCategory'])
            ->one();

        if ($templateModel === null) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        if (! AdminAccess::canViewTemplate($templateModel)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        return $templateModel;
    }

    /**
     * @throws NotFoundHttpException
     */
    protected function findEditableTemplateModel($id) {
        $templateModel = $this->findTemplateModel($id);

        if (! AdminAccess::canEditTemplate($templateModel)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        return $templateModel;
    }

    /**
     * Finds the Elements model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @param int $template_id Template ID
     * @return Elements the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findElementModel($id, $template_id) {
        $model = Elements::findOne(['id' => $id, 'template_id' => $template_id]);

        if ($model === null) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        $template = Templates::findOne($template_id);

        if ($template === null || ! AdminAccess::canViewTemplate($template)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        return $model;
    }

    /**
     * @throws NotFoundHttpException
     */
    protected function findEditableElementModel($id, $template_id) {
        $model = $this->findElementModel($id, $template_id);
        $template = Templates::findOne($template_id);

        if ($template === null || ! AdminAccess::canEditTemplate($template)) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        return $model;
    }

    /**
     * Finds the ElementIndicators model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $indicator_id Indicator ID
     * @param int $element_id Element ID
     * @return ElementIndicators the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findElementIndicatorsModel($indicator_id, $element_id) {
        if (($model = ElementIndicators::findOne(['indicator_id' => $indicator_id, 'element_id' => $element_id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested page does not exist.');
    }

    /**
     * Finds the Indicators model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @return Indicators the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    /**
     * Redirects to the template editor, optionally opening one of its tabs (settings|elements|feedback).
     * @return \yii\web\Response
     */
    private function redirectToViewTemplate(int $templateId, ?string $tab = null) {
        $route = ['update-template', 'id' => $templateId];

        if ($tab !== null) {
            $route['#'] = $tab;
        }

        return $this->redirect($route);
    }

    /**
     * Stores a new order posted as `ids[]`. The ids must be exactly the rows matching $scope,
     * so a stale or tampered list never reorders only part of a list or rows outside it.
     *
     * @param class-string<\yii\db\ActiveRecord> $modelClass
     * @param array<string, mixed> $scope
     */
    private function saveOrder(string $modelClass, array $scope): \yii\web\Response {
        $postedIds = array_map('intval', (array) $this->request->post('ids', []));
        $existingIds = array_map('intval', $modelClass::find()->select('id')->where($scope)->column());

        $sortedPosted = $postedIds;
        $sortedExisting = $existingIds;
        sort($sortedPosted);
        sort($sortedExisting);

        if ($sortedPosted !== $sortedExisting || count($postedIds) !== count(array_unique($postedIds))) {
            return $this->asJson([
                'success' => false,
                'message' => 'The list changed in the meantime. Reload the page and try again.',
            ]);
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            foreach ($postedIds as $index => $id) {
                $modelClass::updateAll(['order' => $index + 1], ['id' => $id]);
            }
            $transaction->commit();
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::error($e->getMessage(), __METHOD__);

            return $this->asJson(['success' => false, 'message' => 'The order could not be saved.']);
        }

        return $this->asJson(['success' => true, 'message' => 'Order saved.']);
    }

    /**
     * After saving an element: back to the template's Elements tab, or to the type picker
     * when the user chose "Save & add another".
     * @return \yii\web\Response
     */
    private function redirectAfterElementSave(int $templateId, string $message) {
        Yii::$app->session->setFlash('success', $message);

        if ($this->request->post('after') === 'add-another') {
            return $this->redirect(['create-element', 'template_id' => $templateId]);
        }

        return $this->redirectToViewTemplate($templateId, 'elements');
    }

    /**
     * Renders the template editor (create & update) with everything its tabs need.
     */
    private function renderTemplateEditor(Templates $templateModel, bool $canEdit): string {
        $elements = [];
        $elementUsers = [];
        $templateFeedback = [];
        $templateUrl = null;

        if (! $templateModel->isNewRecord) {
            $elements = $templateModel->elements;

            foreach (ElementsSearch::findElementsUsers($templateModel->id) as $row) {
                $elementUsers[(int) $row['element_id']] = (int) $row['total_users'];
            }

            $templateFeedback = ProfileTemplateFeedback::find()
                ->where(['template_id' => $templateModel->id])
                ->with(['reporter', 'resolver'])
                ->orderBy(['created_at' => SORT_DESC])
                ->all();

            $researcher = Researcher::findOne(['user_id' => Yii::$app->user->id]);
            $previewOrcid = ($researcher !== null && $researcher->orcid !== null && $researcher->orcid !== '')
                ? $researcher->orcid
                : Yii::$app->params['defaultTemplatePreviewOrcid'];
            $templateUrl = Yii::$app->urlManager->createAbsoluteUrl([
                'scholar/profile/' . $previewOrcid . '/' . $templateModel->url_name,
            ]);
        }

        return $this->render('admin/profiles/template-editor', [
            'section' => 'profiles',
            'templateModel' => $templateModel,
            'templateCategories' => ProfileTemplateCategories::find()
                ->orderBy(ProfileTemplateCategories::adminListOrder())
                ->all(),
            'elements' => $elements,
            'elementUsers' => $elementUsers,
            'templateFeedback' => $templateFeedback,
            'templateUrl' => $templateUrl,
            'canEditTemplate' => $canEdit,
            'canManageTemplateFeedback' => AdminAccess::canManageTemplateFeedback(),
            'canApproveTemplate' => AdminAccess::canReviewTemplateApproval(),
            'canRequestTemplateApproval' => ! $templateModel->isNewRecord && AdminAccess::canRequestTemplateApproval($templateModel),
            'backUrl' => AdminAccess::getTemplateBackUrl($templateModel),
        ]);
    }
}
