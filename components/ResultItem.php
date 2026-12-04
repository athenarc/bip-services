<?php

/*
 * Define the namespace of the widget
 */

namespace app\components;

/*
 * Includes
 */
use app\models\Notes;
use yii\base\Widget;

/*
 * The widget class
 */
class ResultItem extends Widget {
    /*
     * Widget properties
     */

    public $internal_id;

    public $edit_perm;

    public $doi;

    public $dois_num;

    public $openaire_id;

    public $title;

    public $authors;

    public $journal;

    public $year;

    public $user_id;

    public $reading_status;

    public $reading_status_choices;

    public $tags;

    public $notes;

    public $pop_score;

    public $inf_score;

    public $imp_score;

    public $cc_score;

    public $pop_class;

    public $inf_class;

    public $imp_class;

    public $cc_class;

    public $impact_indicators;

    // public $citations;
    public $show;

    public $involvements;

    public $involved;

    public $is_oa;

    public $type;

    public $pubmed_types;

    public $search_context;

    public $software_metadata;

    public $concepts;

    public $annotations;

    public $relations;

    public $has_dataset;

    public $has_software;

    public $space_url_suffix;

    public $space_annotation_db;

    public $for_print;

    public $view_mode = 'full'; // 'full', 'compact', 'minimal'

    /** When shown inside a scholar contributions list: the linked list element_id (for facet updates). */
    public $contribution_list_id;

    public $paper_rank;

    public $enable_like_dislike_records;

    public $enable_like_dislike_annotations;

    public $user_vote_record; // 'like', 'dislike', or null

    public $profile_owner_user_id;

    /** @var array<\app\models\ReadingList> */
    public $own_reading_lists = [];

    /** @var int[] reading list ids that already contain this paper (for the current user) */
    public $paper_reading_list_ids = [];

    /** @var int|null list currently being viewed (label in add-to-list menu) */
    public $current_reading_list_id;

    /**
     * When true (Finder / Library), bookmark opens a combined remove + reading-lists menu.
     * When false, bookmark is a direct like/unlike control.
     */
    public $bookmark_with_menu = false;

    /** Show "Add new list" inside the bookmark organise menu (Finder only). */
    public $show_add_new_list = false;

    /**
     * Whether the private-notes slot is shown (notes are the current user's own). When null,
     * falls back to edit_perm (owner of the library / list).
     */
    public $can_private_note;

    /** Show the list-shared note slot (shared reading lists). */
    public $show_list_note = false;

    /** @var array{notes: string, updated_by: string, updated_at: string|null}|null list-shared note */
    public $list_note;

    /** Whether the current user may edit the list-shared note (owner, admin, curator). */
    public $can_edit_list_note = false;

    /** Show a "Remove from this list" control (list editors who are not the owner, e.g. admins). */
    public $can_remove_from_list = false;

    /** Workflow class (e.g. CWL, Galaxy); derived from software_metadata.main_tech when source = workflowhub */
    public $workflow_class;

    /** APICURON pull-request count for this software work (Scholar, optional). */
    public $apicuron_pr_count;

    /** @var array<int, array>|null PR detail rows for the modal (entity_uri, activity_name, …). */
    public $apicuron_prs;

    /** APICURON resource_id for https://apicuron.org/resources/{id}. */
    public $apicuron_resource_id;

    /*
     * Widget initialisation a.k.a. setting widget properties
     */
    public function init() {
        parent::init();

        if ($this->notes !== null && $this->notes !== '') {
            $this->notes = Notes::decrypt($this->notes);
        }

        // main_tech is fetched with other software_metadata fields; expose as workflow_class only for WorkflowHub
        if ($this->workflow_class === null) {
            $this->workflow_class = WorkflowHubHelper::getWorkflowClass($this->software_metadata);
        }
    }

    /*
     * Running the widget
     */
    public function run() {
        if ($this->for_print) {
            return $this->render('pdf/result_item');
        }

        // Choose template based on view mode
        switch ($this->view_mode) {
            case 'compact':
                return $this->render('result_item_compact');
            case 'minimal':
                return $this->render('result_item_minimal');
            case 'full':
            default:
                return $this->render('result_item');
        }
    }
}
