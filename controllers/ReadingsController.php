<?php

namespace app\controllers;

use app\models\Article;
use app\models\Indicators;
use app\models\Involvement;
use app\models\Notes;
use app\models\ReadingList;
use app\models\ReadingListPaper;
use app\models\ReadingListPaperNote;
use app\models\ReadingListShare;
use app\models\Readings;
use app\models\ReadingsSearchForm;
use app\models\SavedReadingList;
use app\models\SearchForm;
use app\models\User;
use app\models\UsersFolders;
use app\models\UsersLikes;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Markdown;
use yii\helpers\StringHelper;
use yii\helpers\Url;

class ReadingsController extends BaseController {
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

    public function actionIndex() {
        $user_id = Yii::$app->user->id;
        $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');

        return $this->render('readings_landing', [
            'user_id' => $user_id,
            'impact_indicators' => $impact_indicators,
        ]);
    }

    public function actionList($reading_list_id = null) {
        $owner_user_id = null;
        $viewer_user_id = Yii::$app->user->id;

        $current_reading_list = null;
        $viewer_role = null;
        $pending_invitation = null;

        if (isset($reading_list_id)) {
            if (! preg_match('/^(\d+)(?:-(.+))?$/', $reading_list_id, $matches)) {
                throw new \yii\web\NotFoundHttpException('Reading List was Not Found');
            }

            $reading_list_id = (int) $matches[1];
            $requested_slug = $matches[2] ?? null;

            $current_reading_list = ReadingList::find()->where(['id' => $reading_list_id])->one();

            if ($current_reading_list && isset($viewer_user_id)) {
                $viewer_role = $current_reading_list->getRoleFor($viewer_user_id);
                $pending_invitation = ReadingListShare::findOne([
                    'reading_list_id' => (int) $current_reading_list->id,
                    'user_id' => (int) $viewer_user_id,
                    'status' => ReadingListShare::STATUS_PENDING,
                ]);
            }

            // not found, or neither public nor accessible (owner / accepted member / pending invitee)
            if (! $current_reading_list ||
                (! $current_reading_list->can($viewer_user_id, ReadingList::PERM_VIEW) && $pending_invitation === null)
            ) {
                throw new \yii\web\NotFoundHttpException('Reading List was Not Found');
            }

            $actual_slug = $current_reading_list->slug;

            if ($requested_slug !== null) {
                if ($actual_slug === null || $requested_slug !== $actual_slug) {
                    throw new \yii\web\NotFoundHttpException('Reading List was Not Found');
                }
            }

            $owner_user_id = $current_reading_list->user_id;

            $default_sort = $current_reading_list->default_sort ?: 'year';
            // Ad-hoc facet interaction via GET; membership is explicit (reading_list_papers).
            $topics = Yii::$app->request->get('topics');
            $tags = Yii::$app->request->get('tags');
            $rd_status = Yii::$app->request->get('rd_status');
            $accesses = Yii::$app->request->get('accesses');
            $types = Yii::$app->request->get('types');
        } else {
            $owner_user_id = $viewer_user_id;

            // redirect to login page, if not already logged in
            if (! isset($viewer_user_id)) {
                Url::remember();

                return $this->redirect(['site/login']);
            }

            $default_sort = 'bookmarked';

            $topics = Yii::$app->request->get('topics');
            $tags = Yii::$app->request->get('tags');
            $rd_status = Yii::$app->request->get('rd_status');
            $accesses = Yii::$app->request->get('accesses');
            $types = Yii::$app->request->get('types');
        }

        // Contents are hidden while an invitation to a non-public list is pending.
        $contents_locked = isset($current_reading_list) && ! $current_reading_list->can($viewer_user_id, ReadingList::PERM_VIEW);

        // Permissions:
        // - edit_perm: the owner's personal library features (tags, reading status, owner's private
        //   notes, bookmark menu); granted on "All bookmarks" and on the owner's own lists.
        // - can_edit_list etc.: list-level permissions (owner + shared roles).
        $is_list_owner = isset($current_reading_list) && $viewer_role === ReadingListShare::ROLE_OWNER;
        $edit_perm = ! isset($current_reading_list) || $is_list_owner;
        $can_edit_list = isset($current_reading_list) && $current_reading_list->can($viewer_user_id, ReadingList::PERM_EDIT);
        $can_manage_sharing = isset($current_reading_list) && $current_reading_list->can($viewer_user_id, ReadingList::PERM_MANAGE_SHARING);
        $can_delete_list = isset($current_reading_list) && $current_reading_list->can($viewer_user_id, ReadingList::PERM_DELETE);
        $can_duplicate_list = isset($current_reading_list) && $current_reading_list->can($viewer_user_id, ReadingList::PERM_DUPLICATE);
        $can_view_list_notes = isset($current_reading_list) && $current_reading_list->can($viewer_user_id, ReadingList::PERM_VIEW_LIST_NOTES);
        $can_edit_list_notes = isset($current_reading_list) && $current_reading_list->can($viewer_user_id, ReadingList::PERM_EDIT_LIST_NOTES);
        $is_list_member = isset($current_reading_list) && $viewer_role !== null && ! $is_list_owner;

        $orderings = Yii::$app->params['readings_orderings'];

        if (! $edit_perm) {
            unset($orderings['bookmarked']);
        }

        if (! isset($current_reading_list)) {
            unset($orderings['position']);
        }

        $is_reordering = $can_edit_list && (bool) Yii::$app->request->get('reorder');

        $is_compact_reorder = false;

        if ($is_reordering) {
            $topics = $tags = $rd_status = $accesses = $types = null;
            $sort_field = 'position';

            $totalInList = (int) (new \yii\db\Query())
                ->from('reading_list_papers')
                ->where(['reading_list_id' => (int) $current_reading_list->id])
                ->count();
            $is_compact_reorder = ($totalInList > 200);
        } else {
            $sort_field = Yii::$app->request->get('sort');

            if (! isset($orderings[$sort_field])) {
                $sort_field = isset($orderings[$default_sort]) ? $default_sort : 'year';
            }
        }

        // replace empty access with null, indicating unknown
        if (! empty($accesses)) {
            $accesses = array_map(function ($r) { return ($r === '') ? null : $r; }, $accesses);
        }

        $user = User::findIdentity($owner_user_id);

        $readings = new Readings($user);

        // get last selected facet field and its value
        $facet_field = Yii::$app->request->get('fct_field');

        if ($contents_locked) {
            $result = [
                'pagination' => new \yii\data\Pagination(['totalCount' => 0, 'pageSize' => 20]),
                'papers' => [],
                'papers_num' => 0,
                'facets' => [],
            ];
        } else {
            // fetch papers in current page (or all papers when in reorder mode)
            if (isset($current_reading_list)) {
                $listPageSize = $current_reading_list->getEffectivePageSize();
                $pageSize = $is_reordering ? 0 : $listPageSize;
                $result = $readings->getByReadingList(
                    (int) $current_reading_list->id,
                    $topics,
                    $tags,
                    $rd_status,
                    $accesses,
                    $types,
                    $sort_field,
                    $pageSize,
                    $is_compact_reorder
                );

                $result['facets'] = $readings->getFacetsByReadingList(
                    (int) $current_reading_list->id,
                    $topics,
                    $tags,
                    $rd_status,
                    $accesses,
                    $types,
                    $facet_field
                );
            } else {
                $result = $readings->get($topics, $tags, $rd_status, $accesses, $types, $sort_field);
                $result['facets'] = $readings->getFacets($topics, $tags, $rd_status, $accesses, $types, $facet_field);
            }

            // fetch involvement
            $result = Involvement::getInvolvement($result, $owner_user_id);

            // attach code repository URLs
            $result['papers'] = Article::getCodeRepoUrls($result['papers']);
        }

        // Lists are explicit paper sets; always allow create/duplicate for owners.
        $reading_list_enable = true;

        // for guest viewers (public list page), there are no own or saved lists
        // and the sidebar is hidden in the view, so skip the user-scoped queries
        $own_reading_lists = isset($viewer_user_id)
            ? ReadingList::find()
                ->where(['user_id' => $viewer_user_id])
                ->orderBy(['nav_order' => SORT_ASC, 'id' => SORT_DESC])
                ->all()
            : [];

        // lists offered in the bookmark "organise in lists" menu (own + shared as admin)
        $editable_reading_lists = isset($viewer_user_id) ? ReadingList::findEditableBy((int) $viewer_user_id) : [];

        $accepted_shares = isset($viewer_user_id) ? ReadingListShare::acceptedForUser((int) $viewer_user_id) : [];
        $pending_shares = isset($viewer_user_id) ? ReadingListShare::pendingForUser((int) $viewer_user_id) : [];

        $saved_links = isset($viewer_user_id)
            ? SavedReadingList::find()
                ->where(['user_id' => $viewer_user_id])
                ->orderBy(['nav_order' => SORT_ASC, 'id' => SORT_ASC])
                ->all()
            : [];
        $saved_reading_list_ids = array_map(function ($link) {
            return (int) $link->reading_list_id;
        }, $saved_links);

        $saved_reading_lists_ordered = [];

        $sidebar_list_ids = array_unique(array_merge($saved_reading_list_ids, array_keys($pending_shares)));
        $lists_by_id = ! empty($sidebar_list_ids)
            ? ReadingList::find()->where(['id' => $sidebar_list_ids])->indexBy('id')->all()
            : [];

        foreach ($saved_links as $link) {
            $rid = (int) $link->reading_list_id;
            $list = $lists_by_id[$rid] ?? null;

            if ($list !== null && ((int) $list->is_public === 1 || isset($accepted_shares[$rid]))) {
                $saved_reading_lists_ordered[] = $list;
            } else {
                $orphan = new \stdClass();
                $orphan->id = $rid;
                $orphan->title = 'List deleted by owner';
                $orphan->user_id = 0;
                $orphan->description = '';
                $orphan->is_orphan_saved = true;
                $saved_reading_lists_ordered[] = $orphan;
            }
        }

        // pending invitations are listed (highlighted) before the saved lists
        $pending_invitation_lists = [];
        $pending_invitation_info = [];

        foreach ($pending_shares as $rid => $share) {
            if (isset($lists_by_id[$rid])) {
                $pending_invitation_lists[] = $lists_by_id[$rid];
                $pending_invitation_info[(int) $rid] = [
                    'role' => $share->role,
                    'invited_by_user_id' => (int) $share->invited_by_user_id,
                ];
            }
        }

        $reading_list_member_roles = [];

        foreach ($accepted_shares as $rid => $share) {
            $reading_list_member_roles[(int) $rid] = $share->role;
        }

        $own_reading_list_ids = array_map(function ($list) {
            return (int) $list->id;
        }, $own_reading_lists);

        $reading_list_save_counts_by_others = ! empty($own_reading_list_ids) && isset($viewer_user_id)
            ? SavedReadingList::countSaversByReadingListIds($own_reading_list_ids, (int) $viewer_user_id)
            : [];
        $reading_list_share_counts = ReadingListShare::countsByReadingListIds($own_reading_list_ids);

        $saved_reading_lists_others = $pending_invitation_lists;

        foreach ($saved_reading_lists_ordered as $saved_list) {
            // a saved public list with a pending invitation is shown once (as the invitation)
            if (isset($pending_invitation_info[(int) $saved_list->id])) {
                continue;
            }

            if (! in_array((int) $saved_list->id, $own_reading_list_ids, true)) {
                $saved_reading_lists_others[] = $saved_list;
            }
        }

        $labelUserIds = [];

        foreach ($saved_reading_lists_others as $list) {
            if (empty($list->is_orphan_saved)) {
                $labelUserIds[] = (int) $list->user_id;
            }
        }

        foreach ($pending_invitation_info as $info) {
            $labelUserIds[] = $info['invited_by_user_id'];
        }

        if (isset($current_reading_list)) {
            $labelUserIds[] = (int) $current_reading_list->user_id;
        }

        if ($pending_invitation !== null) {
            $labelUserIds[] = (int) $pending_invitation->invited_by_user_id;
        }

        $reading_list_owner_labels = User::usernamesByIds($labelUserIds);

        $is_current_list_saved = isset($current_reading_list) && in_array((int) $current_reading_list->id, $saved_reading_list_ids, true);
        $can_save_current_list = isset($viewer_user_id) &&
            isset($current_reading_list) &&
            ! $is_list_owner &&
            ! $is_list_member &&
            $pending_invitation === null &&
            (int) $current_reading_list->is_public === 1 &&
            ! $is_current_list_saved;

        $current_reading_list_owner_label = (isset($current_reading_list) && ! $is_list_owner)
            ? ($reading_list_owner_labels[(int) $current_reading_list->user_id] ?? null)
            : null;

        $impact_indicators = Indicators::getImpactIndicatorsAsArray('Work');

        $paperIds = [];

        foreach ($result['papers'] as $paper) {
            $pid = (int) ($paper['internal_id'] ?? 0);

            if ($pid > 0) {
                $paperIds[] = $pid;
            }
        }

        $paper_reading_list_ids = (isset($viewer_user_id) && ! empty($paperIds))
            ? ReadingListPaper::listIdsForPapersEditableBy($paperIds, (int) $viewer_user_id)
            : [];

        // Members (non-owners) see their own private note for list papers they have bookmarked.
        $viewer_private_notes = [];

        if ($is_list_member && ! empty($paperIds)) {
            $rows = (new \yii\db\Query())
                ->select(['ul.paper_id', 'n.notes'])
                ->from(['ul' => 'users_likes'])
                ->leftJoin(['n' => 'notes_to_papers'], 'n.paper_id = ul.paper_id AND n.user_id = ul.user_id')
                ->where(['ul.user_id' => (int) $viewer_user_id, 'ul.showit' => true, 'ul.paper_id' => $paperIds])
                ->all();

            foreach ($rows as $row) {
                $viewer_private_notes[(int) $row['paper_id']] = $row['notes'] ?? '';
            }
        }

        // List-shared notes: shown once the list is shared (or already has list notes).
        $list_notes = [];
        $show_list_notes = false;

        if ($can_view_list_notes && ! $contents_locked) {
            $list_notes = ReadingListPaperNote::notesForPapers((int) $current_reading_list->id, $paperIds);
            $show_list_notes = ! empty($list_notes) || ReadingListShare::listHasMembers((int) $current_reading_list->id);
        }

        return $this->render('readings', [
            'impact_indicators' => $impact_indicators,
            'result' => $result,
            'edit_perm' => $edit_perm,
            'highlight_key' => 'Readings',
            'orderings' => $orderings,
            'selected_topics' => $topics,
            'selected_tags' => $tags,
            'selected_rd_status' => $rd_status,
            'selected_accesses' => $accesses,
            'selected_types' => $types,
            'reading_list_enable' => $reading_list_enable,
            'sort_field' => $sort_field,

            'own_reading_lists' => $own_reading_lists,
            'editable_reading_lists' => $editable_reading_lists,
            'saved_reading_lists_others' => $saved_reading_lists_others,
            'saved_reading_list_ids' => $saved_reading_list_ids,
            'reading_list_save_counts_by_others' => $reading_list_save_counts_by_others,
            'reading_list_share_counts' => $reading_list_share_counts,
            'reading_list_member_roles' => $reading_list_member_roles,
            'pending_invitation_info' => $pending_invitation_info,
            'reading_list_owner_labels' => $reading_list_owner_labels,
            'current_reading_list_owner_label' => $current_reading_list_owner_label,
            'current_reading_list' => $current_reading_list,
            'can_save_current_list' => $can_save_current_list,
            'is_current_list_saved' => $is_current_list_saved,
            'paper_reading_list_ids' => $paper_reading_list_ids,
            'is_reordering' => $is_reordering,
            'is_compact_reorder' => $is_compact_reorder,

            'viewer_role' => $viewer_role,
            'is_list_owner' => $is_list_owner,
            'is_list_member' => $is_list_member,
            'can_edit_list' => $can_edit_list,
            'can_manage_sharing' => $can_manage_sharing,
            'can_delete_list' => $can_delete_list,
            'can_duplicate_list' => $can_duplicate_list,
            'can_edit_list_notes' => $can_edit_list_notes,
            'show_list_notes' => $show_list_notes,
            'list_notes' => $list_notes,
            'viewer_private_notes' => $viewer_private_notes,
            'pending_invitation' => $pending_invitation,
            'contents_locked' => $contents_locked,
        ]);
    }

    /**
     * Atom feed of the most recently added papers of a *public* reading list.
     *
     * The feed is generated on the fly from the current database state, so it
     * is available only while the list exists and is public: as soon as the
     * list is made private or deleted, this action answers with a 404.
     */
    public function actionFeed($reading_list_id) {
        $reading_list = ReadingList::findOne(['id' => (int) $reading_list_id]);

        if (! $reading_list || (int) $reading_list->is_public !== 1) {
            throw new \yii\web\NotFoundHttpException('Reading List was Not Found');
        }

        $list_id = (int) $reading_list->id;

        $rows = (new \yii\db\Query())
            ->select(['rlp.paper_id', 'rlp.added_at', 'p.title', 'p.authors', 'p.journal', 'p.year', 'ids.doi'])
            ->from(['rlp' => 'reading_list_papers'])
            ->innerJoin(['p' => 'pmc_paper'], 'p.internal_id = rlp.paper_id')
            ->innerJoin(['ids' => 'pmc_paper_pids'], 'ids.paper_id = p.internal_id')
            ->where(['rlp.reading_list_id' => $list_id])
            ->orderBy(['rlp.added_at' => SORT_DESC, 'rlp.id' => SORT_DESC])
            ->limit(100)
            ->all();

        // a paper may have several identifiers; keep one entry per paper (max 50)
        $entries = [];
        foreach ($rows as $row) {
            $pid = (int) $row['paper_id'];
            if (! isset($entries[$pid])) {
                $entries[$pid] = $row;
            }
            if (count($entries) >= 50) {
                break;
            }
        }

        $toAtomDate = function ($value) {
            $ts = empty($value) ? false : strtotime($value);

            return gmdate('Y-m-d\TH:i:s\Z', $ts !== false ? $ts : 0);
        };
        $clean = function ($value) {
            // strip characters that are not allowed in XML 1.0
            return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value) ?? '';
        };

        $list_url = Url::to(['/' . ReadingList::getReadingListUrl($list_id, $reading_list->slug)], true);
        $feed_url = Url::to(['/library/feed/' . $list_id], true);

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $feed = $dom->createElementNS('http://www.w3.org/2005/Atom', 'feed');
        $dom->appendChild($feed);

        $addText = function (\DOMElement $parent, $name, $text) use ($dom, $clean) {
            $el = $dom->createElement($name);
            $el->appendChild($dom->createTextNode($clean($text)));
            $parent->appendChild($el);

            return $el;
        };
        $addLink = function (\DOMElement $parent, $href, $rel = null, $type = null) use ($dom) {
            $el = $dom->createElement('link');
            $el->setAttribute('href', $href);
            if ($rel !== null) {
                $el->setAttribute('rel', $rel);
            }
            if ($type !== null) {
                $el->setAttribute('type', $type);
            }
            $parent->appendChild($el);
        };

        $first = reset($entries);
        $feed_updated = $first ? $toAtomDate($first['added_at']) : $toAtomDate(null);

        $addText($feed, 'id', $feed_url);
        $addText($feed, 'title', $reading_list->title . ' - BIP! Services Library');
        if (! empty($reading_list->description)) {
            $addText($feed, 'subtitle', strip_tags($reading_list->description));
        }
        $addText($feed, 'updated', $feed_updated);
        $addLink($feed, $feed_url, 'self', 'application/atom+xml');
        $addLink($feed, $list_url, 'alternate', 'text/html');
        $author = $dom->createElement('author');
        $addText($author, 'name', 'BIP! Services');
        $feed->appendChild($author);

        foreach ($entries as $pid => $row) {
            $details_url = Url::to(['/site/details', 'id' => $row['doi']], true);

            $entry = $dom->createElement('entry');
            $addText($entry, 'id', 'urn:bip:reading-list:' . $list_id . ':paper:' . $pid);
            $addText($entry, 'title', trim((string) $row['title']) !== '' ? $row['title'] : 'Untitled');
            $addLink($entry, $details_url, 'alternate', 'text/html');
            $addText($entry, 'updated', $toAtomDate($row['added_at']));

            $summary = [];
            if (trim((string) $row['authors']) !== '') {
                $summary[] = trim($row['authors']);
            }
            if (trim((string) $row['journal']) !== '') {
                $summary[] = trim($row['journal']);
            }
            if (! empty($row['year'])) {
                $summary[] = (string) $row['year'];
            }
            if (! empty($row['doi'])) {
                $summary[] = 'DOI: ' . $row['doi'];
            }
            if (! empty($summary)) {
                $addText($entry, 'summary', implode(' | ', $summary));
            }

            $feed->appendChild($entry);
        }

        $response = Yii::$app->response;
        $response->format = \yii\web\Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'application/atom+xml; charset=UTF-8');
        // short cache so that a list turned private disappears quickly from intermediaries
        $response->headers->set('Cache-Control', 'public, max-age=300');

        return $dom->saveXML();
    }

    public function actionDownloadBibtex($reading_list_id = null) {
        if ($reading_list_id === null) {
            $reading_list_id = Yii::$app->request->get('reading_list_id');
        }

        $reading_list = ReadingList::findOne(['id' => (int) $reading_list_id]);

        if (! $reading_list || ! $reading_list->can(Yii::$app->user->id, ReadingList::PERM_VIEW)) {
            throw new \yii\web\NotFoundHttpException('Reading List was Not Found');
        }

        $list_id = (int) $reading_list->id;
        $paperCount = (int) (new \yii\db\Query())
            ->from('reading_list_papers')
            ->where(['reading_list_id' => $list_id])
            ->count();

        if ($paperCount > 300) {
            return 'BibTeX export is only available for lists with 300 papers or fewer.';
        }

        if (Yii::$app->has('session', true)) {
            Yii::$app->session->close();
        }

        $rows = (new \yii\db\Query())
            ->select(['rlp.paper_id', 'rlp.position', 'p.title', 'p.authors', 'p.journal', 'p.year', 'ids.doi'])
            ->from(['rlp' => 'reading_list_papers'])
            ->innerJoin(['p' => 'pmc_paper'], 'p.internal_id = rlp.paper_id')
            ->leftJoin(['ids' => 'pmc_paper_pids'], 'ids.paper_id = p.internal_id')
            ->where(['rlp.reading_list_id' => $list_id])
            ->orderBy(['rlp.position' => SORT_ASC, 'rlp.id' => SORT_ASC])
            ->all();

        $papersById = [];
        foreach ($rows as $row) {
            $pid = (int) $row['paper_id'];
            $candidateDoi = trim((string) ($row['doi'] ?? ''));
            $isDoi = (\app\components\ArticleHelper::resolvePid($candidateDoi)['label'] ?? null) === 'DOI';

            if (! isset($papersById[$pid])) {
                $row['resolved_doi'] = $isDoi ? $candidateDoi : null;
                $papersById[$pid] = $row;
            } elseif ($papersById[$pid]['resolved_doi'] === null && $isDoi) {
                $papersById[$pid]['resolved_doi'] = $candidateDoi;
            }
        }

        if (empty($papersById)) {
            return 'No papers found in this reading list.';
        }

        $dois = [];
        foreach ($papersById as $paper) {
            if ($paper['resolved_doi'] !== null) {
                $dois[] = $paper['resolved_doi'];
            }
        }

        $bibtexByDoi = Article::getBibtexBatch($dois);

        $formattedEntries = [];
        foreach ($papersById as $paper) {
            $doi = $paper['resolved_doi'];
            $rawBibtex = ($doi !== null && ! empty($bibtexByDoi[$doi]))
                ? $bibtexByDoi[$doi]
                : Article::buildFallbackBibtex($paper);

            $formattedEntries[] = Article::formatBibtexHtml(trim($rawBibtex));
        }

        return implode('<br/><br/>', $formattedEntries);
    }

    public function actionSaveReadingList() {
        $reading_list_id = Yii::$app->request->post('reading_list_id');
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            Url::remember();

            return $this->redirect(['site/login']);
        }

        if (! empty($reading_list_id)) {
            $reading_list = ReadingList::findOne(['id' => (int) $reading_list_id]);

            if (! $reading_list || ! $reading_list->can($user_id, ReadingList::PERM_EDIT)) {
                throw new \yii\web\NotFoundHttpException('Reading list not found.');
            }
        } else {
            $reading_list = new ReadingList();
            $reading_list->user_id = $user_id;
            $reading_list->is_public = 0;
            $reading_list->default_sort = 'year';
            $maxNavOrder = (int) ReadingList::find()->where(['user_id' => $user_id])->max('nav_order');
            $reading_list->nav_order = $maxNavOrder + 1;
        }

        $source_list_id = Yii::$app->request->post('source_reading_list_id');
        $reading_list->title = Yii::$app->request->post('new_reading_list_title');
        $reading_list->description = Yii::$app->request->post('new_reading_list_description');
        $reading_list->slug = Yii::$app->request->post('new_reading_list_slug');
        $posted_cover = Yii::$app->request->post('new_reading_list_cover');

        if (! empty($posted_cover) && ReadingList::isAllowedCover($posted_cover)) {
            $reading_list->cover_image = $posted_cover;
        } elseif (empty($reading_list->cover_image)) {
            if (! empty($source_list_id)) {
                $sourceForCover = ReadingList::find()->where(['id' => (int) $source_list_id, 'user_id' => $user_id])->one();

                if ($sourceForCover && ReadingList::isAllowedCover($sourceForCover->cover_image)) {
                    $reading_list->cover_image = $sourceForCover->cover_image;
                } else {
                    $reading_list->cover_image = ReadingList::getDefaultCover();
                }
            } else {
                $reading_list->cover_image = ReadingList::getDefaultCover();
            }
        }
        $posted_sort = Yii::$app->request->post('new_reading_list_default_sort');

        if (! empty($posted_sort) && isset(Yii::$app->params['readings_orderings'][$posted_sort])) {
            $reading_list->default_sort = $posted_sort;
        }

        $posted_page_size = (int) Yii::$app->request->post('new_reading_list_page_size');

        if (in_array($posted_page_size, ReadingList::ALLOWED_PAGE_SIZES, true)) {
            $reading_list->page_size = $posted_page_size;
        } elseif (empty($reading_list->page_size)) {
            $reading_list->page_size = ReadingList::DEFAULT_PAGE_SIZE;
        }

        if (! $reading_list->save()) {
            $errors = $reading_list->getFirstErrors();
            Yii::$app->session->setFlash('error', reset($errors) ?: 'Could not save reading list.');

            return $this->redirect(Yii::$app->request->referrer ?: ['/library/list']);
        }

        // Duplicate: copy paper memberships from source list owned by the same user.
        if (empty($reading_list_id) && ! empty($source_list_id)) {
            $source = ReadingList::find()->where(['id' => (int) $source_list_id, 'user_id' => $user_id])->one();

            if ($source) {
                $rows = ReadingListPaper::find()
                    ->where(['reading_list_id' => $source->id])
                    ->orderBy(['position' => SORT_ASC])
                    ->all();

                foreach ($rows as $row) {
                    ReadingListPaper::addPaper((int) $reading_list->id, (int) $row->paper_id);
                }
            }
        } elseif (empty($reading_list_id) && Yii::$app->request->post('seed_from_library')) {
            // Create from All bookmarks filters: add all papers matching the posted filters.
            $topics = Yii::$app->request->post('topics');
            $tags = Yii::$app->request->post('tags');
            $rd_status = Yii::$app->request->post('rd_status');
            $accesses = Yii::$app->request->post('accesses');
            $types = Yii::$app->request->post('types');

            if (! empty($accesses)) {
                $accesses = array_map(function ($r) { return ($r === '') ? null : $r; }, (array) $accesses);
            }

            $user = User::findIdentity($user_id);

            if ($user) {
                $paperIds = (new Readings($user))->getFilteredPaperIds($topics, $tags, $rd_status, $accesses, $types);
                ReadingListPaper::addPapers((int) $reading_list->id, $paperIds);
            }
        }

        return $this->redirect(['/library/list/' . $reading_list->id]);
    }

    public function actionSaveSharedReadingList() {
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            Url::remember();

            return $this->redirect(['site/login']);
        }

        $reading_list_id = (int) Yii::$app->request->post('reading_list_id');
        $reading_list = ReadingList::findOne(['id' => $reading_list_id]);

        if (! $reading_list || (int) $reading_list->is_public !== 1) {
            throw new \yii\web\NotFoundHttpException('Reading list not found.');
        }

        if ((int) $reading_list->user_id === (int) $user_id) {
            return $this->redirect(['/library/list/' . $reading_list_id]);
        }

        $already_saved = SavedReadingList::find()
            ->where(['reading_list_id' => $reading_list_id, 'user_id' => $user_id])
            ->exists();

        if (! $already_saved) {
            $saved_reading_list = new SavedReadingList();
            $saved_reading_list->reading_list_id = $reading_list_id;
            $saved_reading_list->user_id = $user_id;
            $maxSortOrder = (int) SavedReadingList::find()->where(['user_id' => $user_id])->max('nav_order');
            $saved_reading_list->nav_order = $maxSortOrder + 1;
            $saved_reading_list->save();
        }

        return $this->redirect(['/library/list/' . $reading_list_id]);
    }

    public function actionRemoveSavedReadingList() {
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            Url::remember();

            return $this->redirect(['site/login']);
        }

        $reading_list_id = (int) Yii::$app->request->post('reading_list_id');
        $saved_reading_list = SavedReadingList::findOne([
            'reading_list_id' => $reading_list_id,
            'user_id' => $user_id,
        ]);

        if ($saved_reading_list) {
            $saved_reading_list->delete();
        }

        // a member leaving a shared list gives up access (kept as "removed" for the inviter)
        $share = ReadingListShare::findActive($reading_list_id, (int) $user_id);

        if ($share !== null) {
            $share->closeWithStatus(ReadingListShare::STATUS_REMOVED);
        }

        // if the list is no longer accessible to the viewer (privated or
        // deleted by the owner), redirect back to the default readings view
        // instead of triggering a 404 on the now-removed/private page
        $reading_list = ReadingList::findOne(['id' => $reading_list_id]);
        $can_view_list = $reading_list && $reading_list->can($user_id, ReadingList::PERM_VIEW);

        return $can_view_list
            ? $this->redirect(['/library/list/' . $reading_list_id])
            : $this->redirect(['/library/list']);
    }

    public function actionDeleteReadingList() {
        $selected_list_id = Yii::$app->request->get('selected_list_id');
        $user_id = Yii::$app->user->id;
        // redirect to login page, if not already logged in
        if (! isset($user_id)) {
            Url::remember();

            return $this->redirect(['site/login']);
        }

        $found_list = ReadingList::findOne(['id' => (int) $selected_list_id]);

        if (! empty($found_list) && $found_list->can($user_id, ReadingList::PERM_DELETE)) {
            $found_list->delete();
        } else {
            throw new \yii\web\NotFoundHttpException('Reading list not found.');
        }

        return $this->redirect(['/library/list']);
    }

    public function actionAjaxUpdatePublicReadingList() {
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            throw new \yii\web\UnauthorizedHttpException('Unauthorized');
        }

        $is_public = (int) Yii::$app->request->post('is_public') === 1 ? 1 : 0;
        $reading_list_id = (int) Yii::$app->request->post('reading_list_id');

        $reading_list = ReadingList::findOne(['id' => $reading_list_id]);

        if (! $reading_list || ! $reading_list->can($user_id, ReadingList::PERM_EDIT)) {
            throw new \yii\web\NotFoundHttpException('Reading list not found.');
        }

        $reading_list->is_public = $is_public;
        $reading_list->save();
    }

    public function actionAjaxUpdateReadingListsOrder() {
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            throw new \yii\web\UnauthorizedHttpException('Unauthorized');
        }

        $ordered_ids = Yii::$app->request->post('ordered_ids', []);

        if (! is_array($ordered_ids)) {
            throw new \yii\web\BadRequestHttpException('Invalid payload.');
        }

        $scope = Yii::$app->request->post('order_scope', 'own');

        if ($scope === 'linked') {
            $position = 1;

            foreach ($ordered_ids as $list_id) {
                $list_id = (int) $list_id;

                if ($list_id <= 0) {
                    continue;
                }

                // skip lists owned by this user; they cannot legitimately
                // appear in the "saved (linked)" scope. Privated and orphan
                // entries (owner deleted the underlying list) are intentionally
                // persisted here so the user's drag order survives.
                $reading_list = ReadingList::findOne(['id' => $list_id]);

                if ($reading_list && (int) $reading_list->user_id === (int) $user_id) {
                    continue;
                }

                // always advance position so values stay distinct even when
                // the saved row already had the target nav_order (MariaDB's
                // UPDATE returns 0 changed rows in that case, so we can't rely
                // on updateAll's return value to gate the increment).
                SavedReadingList::updateAll(
                    ['nav_order' => $position],
                    ['user_id' => $user_id, 'reading_list_id' => $list_id]
                );
                $position++;
            }
        } else {
            $position = 1;

            foreach ($ordered_ids as $list_id) {
                $list_id = (int) $list_id;

                if ($list_id <= 0) {
                    continue;
                }

                ReadingList::updateAll(
                    ['nav_order' => $position],
                    ['id' => $list_id, 'user_id' => $user_id]
                );
                $position++;
            }
        }

        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        return ['success' => true];
    }

    public function actionAjaxUpdateReadingListPapersOrder() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            throw new \yii\web\UnauthorizedHttpException('Unauthorized');
        }

        $reading_list_id = (int) Yii::$app->request->post('reading_list_id');
        $ordered_ids = Yii::$app->request->post('ordered_ids', []);

        if ($reading_list_id <= 0 || ! is_array($ordered_ids)) {
            throw new \yii\web\BadRequestHttpException('Invalid payload.');
        }

        $reading_list = ReadingList::findOne(['id' => $reading_list_id]);

        if (! $reading_list || ! $reading_list->can($user_id, ReadingList::PERM_EDIT)) {
            throw new \yii\web\ForbiddenHttpException('You do not have permission to modify this list.');
        }

        ReadingListPaper::updateOrder($reading_list_id, $ordered_ids);

        Yii::$app->session->setFlash('success', 'Papers order has been updated.');

        return [
            'success' => true,
            'redirect' => Url::to(['/library/list/' . $reading_list->id, 'sort' => 'position']),
        ];
    }


    public function actionAddPaperToReadingList() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            throw new \yii\web\UnauthorizedHttpException('Unauthorized');
        }

        $reading_list_id = (int) Yii::$app->request->post('reading_list_id');
        $paper_id = (int) Yii::$app->request->post('paper_id');

        if ($reading_list_id <= 0 || $paper_id <= 0) {
            throw new \yii\web\BadRequestHttpException('Invalid payload.');
        }

        $list = ReadingList::findOne(['id' => $reading_list_id]);

        if (! $list || ! $list->can($user_id, ReadingList::PERM_EDIT)) {
            throw new \yii\web\NotFoundHttpException('Reading list not found.');
        }

        $isBookmarked = UsersLikes::find()
            ->where(['user_id' => $user_id, 'paper_id' => $paper_id, 'showit' => true])
            ->exists();

        if (! $isBookmarked) {
            throw new \yii\web\BadRequestHttpException('Paper must be bookmarked before adding to a reading list.');
        }

        $paperExists = (new \yii\db\Query())
            ->from('pmc_paper')
            ->where(['internal_id' => $paper_id])
            ->exists();

        if (! $paperExists) {
            throw new \yii\web\NotFoundHttpException('Paper not found.');
        }

        // papers added by admins also go to the owner's "All bookmarks"
        if ((int) $list->user_id !== (int) $user_id) {
            ReadingListPaper::ensureOwnerBookmark($list, $paper_id);
        }

        ReadingListPaper::addPaper($reading_list_id, $paper_id);

        return [
            'success' => true,
            'reading_list_ids' => ReadingListPaper::listIdsForPaperEditableBy($paper_id, (int) $user_id),
        ];
    }

    /**
     * Create a reading list with a title and add the given bookmarked paper to it.
     */
    public function actionCreateReadingListWithPaper() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            throw new \yii\web\UnauthorizedHttpException('Unauthorized');
        }

        $paper_id = (int) Yii::$app->request->post('paper_id');
        $title = trim((string) Yii::$app->request->post('title', ''));

        if ($paper_id <= 0 || $title === '') {
            throw new \yii\web\BadRequestHttpException('Title and paper are required.');
        }

        if (mb_strlen($title) > 100) {
            throw new \yii\web\BadRequestHttpException('Title must be at most 100 characters.');
        }

        $isBookmarked = UsersLikes::find()
            ->where(['user_id' => $user_id, 'paper_id' => $paper_id, 'showit' => true])
            ->exists();

        if (! $isBookmarked) {
            throw new \yii\web\BadRequestHttpException('Paper must be bookmarked before adding to a reading list.');
        }

        $paperExists = (new \yii\db\Query())
            ->from('pmc_paper')
            ->where(['internal_id' => $paper_id])
            ->exists();

        if (! $paperExists) {
            throw new \yii\web\NotFoundHttpException('Paper not found.');
        }

        $reading_list = new ReadingList();
        $reading_list->user_id = $user_id;
        $reading_list->title = $title;
        $reading_list->is_public = 0;
        $reading_list->default_sort = 'year';
        $maxNavOrder = (int) ReadingList::find()->where(['user_id' => $user_id])->max('nav_order');
        $reading_list->nav_order = $maxNavOrder + 1;

        if (! $reading_list->save()) {
            $errors = $reading_list->getFirstErrors();

            throw new \yii\web\BadRequestHttpException(reset($errors) ?: 'Could not create reading list.');
        }

        ReadingListPaper::addPaper((int) $reading_list->id, $paper_id);

        return [
            'success' => true,
            'reading_list' => [
                'id' => (int) $reading_list->id,
                'title' => $reading_list->title,
            ],
            'reading_list_ids' => ReadingListPaper::listIdsForPaperEditableBy($paper_id, (int) $user_id),
        ];
    }

    public function actionRemovePaperFromReadingList() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            throw new \yii\web\UnauthorizedHttpException('Unauthorized');
        }

        $reading_list_id = (int) Yii::$app->request->post('reading_list_id');
        $paper_id = (int) Yii::$app->request->post('paper_id');

        if ($reading_list_id <= 0 || $paper_id <= 0) {
            throw new \yii\web\BadRequestHttpException('Invalid payload.');
        }

        $list = ReadingList::findOne(['id' => $reading_list_id]);

        if (! $list || ! $list->can($user_id, ReadingList::PERM_EDIT)) {
            throw new \yii\web\NotFoundHttpException('Reading list not found.');
        }

        ReadingListPaper::removePaper($reading_list_id, $paper_id);

        return [
            'success' => true,
            'reading_list_ids' => ReadingListPaper::listIdsForPaperEditableBy($paper_id, (int) $user_id),
        ];
    }

    public function actionSetPaperReadingLists() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            throw new \yii\web\UnauthorizedHttpException('Unauthorized');
        }

        $paper_id = (int) Yii::$app->request->post('paper_id');
        $list_ids = Yii::$app->request->post('reading_list_ids', []);

        if ($paper_id <= 0 || ! is_array($list_ids)) {
            throw new \yii\web\BadRequestHttpException('Invalid payload.');
        }

        $isBookmarked = UsersLikes::find()
            ->where(['user_id' => $user_id, 'paper_id' => $paper_id, 'showit' => true])
            ->exists();

        if (! $isBookmarked) {
            throw new \yii\web\BadRequestHttpException('Paper must be bookmarked before adding to a reading list.');
        }

        $paperExists = (new \yii\db\Query())
            ->from('pmc_paper')
            ->where(['internal_id' => $paper_id])
            ->exists();

        if (! $paperExists) {
            throw new \yii\web\NotFoundHttpException('Paper not found.');
        }

        $desired = array_values(array_unique(array_map('intval', $list_ids)));
        $desired = array_filter($desired, function ($id) { return $id > 0; });

        $editableById = [];

        foreach (ReadingList::findEditableBy((int) $user_id) as $editable) {
            $editableById[(int) $editable->id] = $editable;
        }

        // Only allow editable lists (own + shared as admin) in the desired set
        $desired = array_values(array_intersect($desired, array_keys($editableById)));

        $current = ReadingListPaper::listIdsForPaperEditableBy($paper_id, (int) $user_id);

        foreach (array_diff($desired, $current) as $addId) {
            $targetList = $editableById[(int) $addId];

            if ((int) $targetList->user_id !== (int) $user_id) {
                ReadingListPaper::ensureOwnerBookmark($targetList, $paper_id);
            }
            ReadingListPaper::addPaper((int) $addId, $paper_id);
        }

        foreach (array_diff($current, $desired) as $removeId) {
            ReadingListPaper::removePaper((int) $removeId, $paper_id);
        }

        return [
            'success' => true,
            'reading_list_ids' => ReadingListPaper::listIdsForPaperEditableBy($paper_id, (int) $user_id),
        ];
    }

    /*
     * Ajax action for changing bookmark reading status
     */
    public function actionAjaxReading() {
        $user_id = Yii::$app->user->id;
        $reading_value = Yii::$app->request->post('reading_value');
        $previous_reading_value = Yii::$app->request->post('previous_reading_value');
        $paper_id = Yii::$app->request->post('paper_id');

        // validate reading value
        if (array_key_exists($reading_value, Yii::$app->params['reading_fields'])) {
            UsersLikes::updateTableValue($user_id, $paper_id, 'reading_status', $reading_value);
        } else {
            throw new \yii\base\Exception();
        }

        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        return [
            'reading_name' => Yii::$app->params['reading_fields'][$reading_value],
            'previous_reading_name' => Yii::$app->params['reading_fields'][$previous_reading_value],
        ];
    }

    /*
     * Ajax action to render bookmark notes
     */
    public function actionLoadNotes() {
        $user_id = Yii::$app->user->id;
        $paper_id = Yii::$app->request->get('paper_id');

        $note = Notes::loadNote($user_id, $paper_id);

        return $this->renderPartial('notes_modal', [
            'editor_content' => $note['notes'],
            'paper' => $note,
            'tags' => $note['tags'],
            'reading_status' => $note['reading_status'],
        ]);
    }

    /*
     * Ajax action for updating bookmark notes
     * Change notes in database
     */

    public function actionSaveNotes() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $user_id = Yii::$app->user->id;
        $paper_id = Yii::$app->request->post('paper_id');
        $notes_value = Yii::$app->request->post('notes');

        $sanitized = Notes::updateNotes($user_id, $paper_id, $notes_value);

        return [
            'success' => true,
            'notes_html' => $sanitized,
            'has_content' => Notes::hasContent($sanitized),
        ];
    }

    public function actionGenerateInsights() {
        set_time_limit(300);
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $pdf_url = Yii::$app->request->post('pdf_url');

        $client = new \yii\httpclient\Client();

        $response = $client->createRequest()
            ->setMethod('POST')
            ->setUrl('https://insightguide-api.imsi.athenarc.gr/api/process-pdf-url/')
            ->setHeaders(['Content-Type' => 'application/json'])
            ->setOptions([
                CURLOPT_TIMEOUT => 300,
                CURLOPT_CONNECTTIMEOUT => 30,
            ])
            ->setContent(json_encode([
                'pdf_url' => $pdf_url
            ]))
            ->send();

        if ($response->isOk) {
            $data = $response->data;

            if (isset($data['insights'])) {
                $data['insights_html'] = Markdown::process(trim(str_replace('\n', "\n", $data['insights'])));
            }

            return $data;
        }

        return [
        'error' => true,
        ];
    }

    public function actionSearch($keywords = null, $ordering = null) {
        $search_model = new ReadingsSearchForm($keywords, $ordering);
        $results = null;

        if (isset($keywords)) {
            $results = $search_model->search();
        }

        return $this->render('search', [
            'search_model' => $search_model,
            'results' => $results
        ]);
    }

    //####################################################################################################################
    //#                                              LIST SHARING                                                       ##
    //####################################################################################################################

    /**
     * Load a list and require the current user to have a permission on it (JSON endpoints).
     */
    private function requireListPermission(int $reading_list_id, string $permission): ReadingList {
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            throw new \yii\web\UnauthorizedHttpException('Unauthorized');
        }

        $list = ReadingList::findOne(['id' => $reading_list_id]);

        if (! $list || ! $list->can($user_id, $permission)) {
            throw new \yii\web\NotFoundHttpException('Reading list not found.');
        }

        return $list;
    }

    /**
     * Load a share row and require the current user to manage sharing of its list.
     */
    private function requireManageableShare(int $share_id): ReadingListShare {
        $share = ReadingListShare::findOne(['id' => $share_id]);

        if (! $share) {
            throw new \yii\web\NotFoundHttpException('Member not found.');
        }

        $this->requireListPermission((int) $share->reading_list_id, ReadingList::PERM_MANAGE_SHARING);

        return $share;
    }

    /**
     * Members of a list (owner first, then invitees), for the sharing section of the settings modal.
     */
    public function actionAjaxListShares() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $list = $this->requireListPermission((int) Yii::$app->request->get('reading_list_id'), ReadingList::PERM_MANAGE_SHARING);

        $shares = ReadingListShare::find()
            ->where(['reading_list_id' => (int) $list->id])
            ->orderBy(['created_at' => SORT_ASC, 'id' => SORT_ASC])
            ->all();

        $userIds = [(int) $list->user_id];

        foreach ($shares as $share) {
            $userIds[] = (int) $share->user_id;
            $userIds[] = (int) $share->invited_by_user_id;
        }
        $usernames = User::usernamesByIds($userIds);
        $formatter = Yii::$app->formatter;

        $members = [[
            'share_id' => null,
            'user_id' => (int) $list->user_id,
            'username' => $usernames[(int) $list->user_id] ?? '',
            'role' => ReadingListShare::ROLE_OWNER,
            'status' => null,
            'is_current_user' => (int) $list->user_id === (int) Yii::$app->user->id,
        ]];

        foreach ($shares as $share) {
            $statusDate = $share->responded_at ?: $share->created_at;
            $members[] = [
                'share_id' => (int) $share->id,
                'user_id' => (int) $share->user_id,
                'username' => $usernames[(int) $share->user_id] ?? '',
                'role' => $share->role,
                'status' => $share->status,
                'status_label' => ReadingListShare::statusLabels()[$share->status] ?? $share->status,
                'status_title' => ($share->status === ReadingListShare::STATUS_PENDING
                        ? 'Invited by ' . ($usernames[(int) $share->invited_by_user_id] ?? '') . ' on '
                        : (ReadingListShare::statusLabels()[$share->status] ?? '') . ' on ')
                    . $formatter->asDatetime(strtotime((string) $statusDate), 'medium'),
                'is_current_user' => (int) $share->user_id === (int) Yii::$app->user->id,
            ];
        }

        return [
            'success' => true,
            'members' => $members,
            'roles' => array_intersect_key(ReadingListShare::roleLabels(), array_flip(ReadingListShare::assignableRoles())),
        ];
    }

    /**
     * Invite a user (by exact username) to a list. Users who previously rejected, removed or were
     * revoked can be invited again: their row is reset to "pending".
     */
    public function actionAjaxInviteUser() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $list = $this->requireListPermission((int) Yii::$app->request->post('reading_list_id'), ReadingList::PERM_MANAGE_SHARING);
        $username = trim((string) Yii::$app->request->post('username', ''));
        $role = (string) Yii::$app->request->post('role', ReadingListShare::ROLE_VIEWER);

        if (! in_array($role, ReadingListShare::assignableRoles(), true)) {
            return ['success' => false, 'message' => 'Invalid role.'];
        }

        if ($username === '') {
            return ['success' => false, 'message' => 'Please enter a username.'];
        }

        $invitee = User::findByUsername($username);

        if (! $invitee) {
            return ['success' => false, 'message' => 'No BIP! Services user with this username was found.'];
        }

        if ((int) $invitee->id === (int) $list->user_id) {
            return ['success' => false, 'message' => 'This user is the owner of the list.'];
        }

        $share = ReadingListShare::findOne(['reading_list_id' => (int) $list->id, 'user_id' => (int) $invitee->id]);

        if ($share !== null && in_array($share->status, [ReadingListShare::STATUS_PENDING, ReadingListShare::STATUS_ACCEPTED], true)) {
            return [
                'success' => false,
                'message' => $share->status === ReadingListShare::STATUS_PENDING
                    ? 'This user has already been invited.'
                    : 'This user is already a member of the list. You can change their role below.',
            ];
        }

        if ($share === null) {
            $share = new ReadingListShare();
            $share->reading_list_id = (int) $list->id;
            $share->user_id = (int) $invitee->id;
        }

        $share->role = $role;
        $share->status = ReadingListShare::STATUS_PENDING;
        $share->invited_by_user_id = (int) Yii::$app->user->id;
        $share->created_at = date('Y-m-d H:i:s');
        $share->responded_at = null;

        if (! $share->save()) {
            $errors = $share->getFirstErrors();

            return ['success' => false, 'message' => reset($errors) ?: 'Could not invite user.'];
        }

        return ['success' => true];
    }

    public function actionAjaxUpdateShareRole() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $share = $this->requireManageableShare((int) Yii::$app->request->post('share_id'));
        $role = (string) Yii::$app->request->post('role');

        if (! in_array($role, ReadingListShare::assignableRoles(), true)) {
            return ['success' => false, 'message' => 'Invalid role.'];
        }

        if (! in_array($share->status, [ReadingListShare::STATUS_PENDING, ReadingListShare::STATUS_ACCEPTED], true)) {
            return ['success' => false, 'message' => 'This user is no longer a member. Invite them again instead.'];
        }

        $share->role = $role;
        $share->save(false);

        return ['success' => true];
    }

    public function actionAjaxRevokeShare() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $share = $this->requireManageableShare((int) Yii::$app->request->post('share_id'));

        if (in_array($share->status, [ReadingListShare::STATUS_PENDING, ReadingListShare::STATUS_ACCEPTED], true)) {
            $share->closeWithStatus(ReadingListShare::STATUS_REVOKED);
        }

        return [
            'success' => true,
            // an admin who revoked themselves no longer has access to the list
            'lost_access' => (int) $share->user_id === (int) Yii::$app->user->id,
        ];
    }

    /**
     * Pending invitation of the current user on a list (POST forms).
     */
    private function findOwnPendingShare(): ?ReadingListShare {
        $user_id = Yii::$app->user->id;

        if (! isset($user_id)) {
            return null;
        }

        return ReadingListShare::findOne([
            'reading_list_id' => (int) Yii::$app->request->post('reading_list_id'),
            'user_id' => (int) $user_id,
            'status' => ReadingListShare::STATUS_PENDING,
        ]);
    }

    public function actionAcceptShare() {
        if (Yii::$app->user->isGuest) {
            Url::remember();

            return $this->redirect(['site/login']);
        }

        $share = $this->findOwnPendingShare();

        if ($share === null) {
            throw new \yii\web\NotFoundHttpException('Invitation not found.');
        }

        $share->accept();
        $list = ReadingList::findOne(['id' => (int) $share->reading_list_id]);

        return $this->redirect(['/' . ReadingList::getReadingListUrl((int) $share->reading_list_id, $list->slug ?? null)]);
    }

    public function actionRejectShare() {
        if (Yii::$app->user->isGuest) {
            Url::remember();

            return $this->redirect(['site/login']);
        }

        $share = $this->findOwnPendingShare();

        if ($share !== null) {
            $share->closeWithStatus(ReadingListShare::STATUS_REJECTED);
        }

        return $this->redirect(['/library/list']);
    }

    //####################################################################################################################
    //#                                           LIST-SHARED NOTES                                                     ##
    //####################################################################################################################

    /**
     * Render the notes modal for the list-shared note of a paper. Members who can edit try to
     * acquire the edit lock; if somebody else holds it, the editor opens read-only.
     */
    public function actionLoadListNote() {
        $reading_list_id = (int) Yii::$app->request->get('reading_list_id');
        $paper_id = (int) Yii::$app->request->get('paper_id');
        $list = $this->requireListPermission($reading_list_id, ReadingList::PERM_VIEW_LIST_NOTES);
        $user_id = (int) Yii::$app->user->id;

        $inList = ReadingListPaper::find()->where(['reading_list_id' => $reading_list_id, 'paper_id' => $paper_id])->exists();

        if (! $inList) {
            throw new \yii\web\NotFoundHttpException('Paper not found in this list.');
        }

        $can_edit = $list->can($user_id, ReadingList::PERM_EDIT_LIST_NOTES);
        $lock_acquired = false;

        if ($can_edit) {
            $lock = ReadingListPaperNote::acquireLock($reading_list_id, $paper_id, $user_id);
            $lock_acquired = $lock['acquired'];
            $note = $lock['note'];
        } else {
            $note = ReadingListPaperNote::findFor($reading_list_id, $paper_id);
        }

        $usernames = User::usernamesByIds($note ? [(int) $note->updated_by_user_id, (int) $note->locked_by_user_id] : []);
        $lock_holder = (! $lock_acquired && $note && $note->hasActiveLock()) ? ($usernames[(int) $note->locked_by_user_id] ?? '') : null;

        $paper = (new \yii\db\Query())
            ->select(['title', 'journal', 'year'])
            ->from('pmc_paper')
            ->where(['internal_id' => $paper_id])
            ->one();

        return $this->renderPartial('notes_modal', [
            'editor_content' => $note ? $note->getPlainNotes() : '',
            'paper' => $paper ?: ['title' => '', 'journal' => '', 'year' => ''],
            'tags' => '',
            'reading_status' => null,
            'note_scope' => 'list',
            'reading_list_id' => $reading_list_id,
            'paper_id' => $paper_id,
            'is_readonly' => ! $lock_acquired,
            'can_edit' => $can_edit,
            'lock_holder' => $lock_holder,
            'lock_since' => ($lock_holder !== null) ? $note->locked_at : null,
            'last_edited_by' => ($note && $note->updated_by_user_id) ? ($usernames[(int) $note->updated_by_user_id] ?? '') : null,
            'last_edited_at' => $note->updated_at ?? null,
            'heartbeat_seconds' => ReadingListPaperNote::LOCK_HEARTBEAT_SECONDS,
        ]);
    }

    /**
     * Keep (or try to re-acquire) the edit lock of a list note while the editor is open.
     */
    public function actionAjaxLockListNote() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $reading_list_id = (int) Yii::$app->request->post('reading_list_id');
        $paper_id = (int) Yii::$app->request->post('paper_id');
        $this->requireListPermission($reading_list_id, ReadingList::PERM_EDIT_LIST_NOTES);

        $lock = ReadingListPaperNote::acquireLock($reading_list_id, $paper_id, (int) Yii::$app->user->id);

        return ['success' => true, 'acquired' => $lock['acquired']];
    }

    /**
     * Release the edit lock (modal closed / page left; also called through navigator.sendBeacon).
     */
    public function actionAjaxUnlockListNote() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $user_id = Yii::$app->user->id;

        if (isset($user_id)) {
            ReadingListPaperNote::releaseLock(
                (int) Yii::$app->request->post('reading_list_id'),
                (int) Yii::$app->request->post('paper_id'),
                (int) $user_id
            );
        }

        return ['success' => true];
    }

    public function actionSaveListNote() {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $reading_list_id = (int) Yii::$app->request->post('reading_list_id');
        $paper_id = (int) Yii::$app->request->post('paper_id');
        $this->requireListPermission($reading_list_id, ReadingList::PERM_EDIT_LIST_NOTES);
        $user_id = (int) Yii::$app->user->id;

        $result = ReadingListPaperNote::saveWithLock($reading_list_id, $paper_id, $user_id, Yii::$app->request->post('notes'));

        if (! $result['success']) {
            return $result;
        }

        $html = $result['notes_html'];

        return [
            'success' => true,
            'notes_html' => $html,
            'has_content' => Notes::hasContent($html),
            'updated_by' => User::usernamesByIds([$user_id])[$user_id] ?? '',
            'updated_at' => Yii::$app->formatter->asDatetime(time(), 'medium'),
        ];
    }

    //####################################################################################################################
    //#                                           OLD (DEPRECATED) FAVORITES ACTIONS                                    ##
    //####################################################################################################################

    public function actionFavorites() {
        // Get current user
        $user = Yii::$app->user->id;

        if (! isset($user)) {
            Url::remember();

            return $this->redirect(['site/login']);
        }

        $folder_id = Yii::$app->request->get('id');
        // encode id
        $encoding_prefix = $user . '@123456789';

        //Get bookmark folders
        $folders = UsersFolders::find()->where(['user_id' => $user])->all();

        if (isset($folder_id)) {
            $folder_id = StringHelper::base64UrlDecode($folder_id);
            $folder_id = str_replace($encoding_prefix, '', $folder_id);

            // avoid user accessing other users folders
            $exists = UsersFolders::find()->where(['user_id' => $user, 'id' => $folder_id])->exists();

            if (! $exists and $folder_id != 'null') {
                throw new \yii\web\NotFoundHttpException('Folder not found');
            }

            // misc. bookmarks make request with folder_id : "null"
            $folder_id = ($folder_id === 'null') ? null : $folder_id;

            //Get the bookmarks for the given folder
            $papers = UsersLikes::getUserPapersInFolder($user, $folder_id)->all();
            $folder_contents = SearchForm::get_impact_class($papers);

            if ($folder_id === null) {
                $folder_info['name'] = 'Misc. Bookmarks';
            } else {
                // array  with info about each folder : name, total papers, total read
                $folder_info['name'] = UsersFolders::find()->where(['id' => $folder_id])->one()['name'];
                $folder_info['num_articles'] = UsersLikes::find()->where(['folder_id' => $folder_id])->count();
                $folder_info['total_read'] = UsersLikes::find()->where(['folder_id' => $folder_id, 'reading_status' => 2])->count();
            }
            // convert back to null if needed
            $folder_id = ($folder_id === null) ? 'null' : $folder_id;

            return $this->render('favorites/favorites', [
                'user' => $user,
                'folder_id' => $folder_id,
                'folders' => $folders,
                'folder_contents' => $folder_contents,
                'folder_info' => $folder_info,
                'encoding_prefix' => $encoding_prefix
            ]);
        }

        // total number of bookmarks
        $user_likes_num = UsersLikes::countUserLikes($user);

        return $this->render('favorites/favorites', [
                'user' => $user,
                'folders' => $folders,
                'user_likes_num' => $user_likes_num,
                'encoding_prefix' => $encoding_prefix,
                'highlight_key' => 'Bookmarks'
            ]);
    }

    public function actionCreatefolder() {
        //get the user id
        $user_id = Yii::$app->user->id;

        if (isset($_POST['fname'])) {
            //Create a new instance of the folder model, based on the user's input
            $folder = new UsersFolders();

            //set the id of the connected user
            $folder->user_id = $user_id;

            //set the name of the folder
            $folder->name = $_POST['fname'];

            //Before saving, validate the instance.
            if ($folder->validate()) {
                $folder->save();

                return $this->redirect('favorites');
            }
            $err = $folder->getErrors();

            return $this->render('favorites/create_folder', [
                    'user_id' => $user_id,
                    'err' => $err
                ]);
        }

        return $this->render('favorites/create_folder', [
                'user_id' => $user_id
            ]);
    }

    public function actionEditfolder() {
        $folder_id = Yii::$app->request->post('folder_id'); //get the folder id (from the previously submitted form-button)
        $folder = UsersFolders::find()->where(['id' => $folder_id])->one(); //find the folder of which name will be update

        if (isset($_POST['fname'])) {
            $folder->name = $_POST['fname']; //set the name of the folder
            //Before updating, validate the instance.
            if ($folder->validate()) {
                $folder->update(); //since all are okay, then update in database

                return $this->redirect('favorites');
            }

            $err = $folder->getErrors();

            return $this->render('favorites/edit_folder', ['user_id' => $user_id, 'err' => $err]);
        }
        //if action ignited after form-button click

        return $this->render('favorites/edit_folder', ['folder' => $folder]);
    }

    public function actionRemovefolder() {
        //get the folder id
        $folder_id = Yii::$app->request->post('folder_id');

        // find folder
        $folder = UsersFolders::find()->where(['id' => $folder_id])->one();

        if ($folder !== null) {
            // remove all bookmarks from this folder
            UsersFolders::removeBookmarks($folder_id);

            // delete folder
            $folder->delete();

            return $this->redirect('favorites');
        }
    }

    public function actionMovefolder() {
        //get the user id
        $user_id = Yii::$app->user->id;

        //get the id of the bookmark to be moved
        $bookmark_id = Yii::$app->request->post('bookmark_id');

        //get the bookmark to be moved
        $bookmark = UsersLikes::find()->where(['id' => $bookmark_id])->one();

        if (isset($_POST['fid'])) {
            $folder_id = Yii::$app->request->post('fid');

            // if folder_is === 1, then move folder to not organized section
            $bookmark->folder_id = ($folder_id != -1) ? $folder_id : null;
            $bookmark->update();

            return $this->redirect('favorites');
        }

        //get all folders of current user
        $folders = UsersFolders::find()->where(['user_id' => $user_id])->all();

        //render the move-folder-form
        return $this->render('favorites/move_folder', [
                'bookmark' => $bookmark,
                'folders' => $folders
            ]);
    }

    /*
     * Return folder read percentage & total folder articles
     */
    public function actionAjaxupdatefavorites() {
        $user_id = Yii::$app->user->id;
        $folder_id = Yii::$app->request->post('folder_id');

        // Currently only Non Misc. bookmarks are updated
        // folder_id is unique for every user
        // misc. bookmarks all have same folder_id = NULL
        // if folder id is Null: "where user_id" and "where showit 1" are needed

        $folder_articles = UsersLikes::find()->where(['folder_id' => $folder_id])->count();
        $folder_read = UsersLikes::find()->where(['folder_id' => $folder_id, 'reading_status' => 2])->count();

        $folder_articles_str = $folder_articles . (($folder_articles != 1) ? ' articles' : ' article');
        $percent_read = (empty($folder_articles) ? '' : ' - ' . round(100 * ($folder_read / $folder_articles), 0) . '% read');

        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        return [
            'folder_articles' => $folder_articles,
            'percent_read' => $percent_read,
            'folder_articles_str' => $folder_articles_str
        ];
    }
}
