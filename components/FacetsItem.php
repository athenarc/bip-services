<?php

/*
 * Define the namespace of the widget
 */

namespace app\components;

/*
 * Includes
 */
use app\models\Elements;
use yii\base\Widget;

/*
 * The widget class
 */
class FacetsItem extends Widget {
    /*
     * Widget properties
     */

    public $edit_perm;

    public $result;

    public $formId;

    public $selected_topics;

    // public $selected_tags;
    public $selected_roles;

    public $selected_accesses;

    public $selected_types;

    public $current_cv_narrative;

    public $researcher;

    public $element_config;

    public $for_print;

    public $selected_per_list;

    public $facets_linked_to_lists;

    /** This Facets element's id (for unique container ids when multiple facets link to the same list). */
    public $facet_element_id;

    /** Render as a filters panel in the profile sidebar (facets_sidebar.php) instead of the body box. */
    public $sidebar = false;

    /** Sidebar panel: title (the element's name) and collapse key. */
    public $panel_title;

    public $panel_key;

    /** Background colour of the element's box (key of Elements::BACKGROUNDS); defaults to the element config; ignored for print. */
    public $background;

    /*
     * Widget initialisation a.k.a. setting widget properties
     */
    public function init() {
        parent::init();
    }

    /*
     * Running the widget
     */
    public function run() {
        // Check if this Facets box is linked to a specific Contributions List (non-PDF)
        if (! $this->for_print) {
            $linked_id = $this->element_config['linked_contribution_element_id'] ?? null;

            if ($linked_id && isset($this->result['contributions_lists'][$linked_id])) {
                // Overwrite result to only use the specific contribution list works
                $this->result['papers'] = $this->result['contributions_lists'][$linked_id]['works'] ?? [];
                $this->result['topics'] = $this->result['contributions_lists'][$linked_id]['topics'] ?? [];
                $this->result['roles'] = $this->result['contributions_lists'][$linked_id]['roles'] ?? [];
                $this->result['accesses'] = $this->result['contributions_lists'][$linked_id]['accesses'] ?? [];
                $this->result['types'] = $this->result['contributions_lists'][$linked_id]['types'] ?? [];
            }
        }

        $data = [
            'edit_perm' => $this->edit_perm,
            'result' => $this->result,
            'formId' => $this->formId,
            'selected_topics' => $this->selected_topics,
            'selected_roles' => $this->selected_roles,
            'selected_accesses' => $this->selected_accesses,
            'selected_types' => $this->selected_types,
            'current_cv_narrative' => $this->current_cv_narrative,
            'researcher' => $this->researcher,
            'element_config' => $this->element_config,
            'selected_per_list' => $this->selected_per_list,
            'facet_element_id' => $this->facet_element_id,
            // Extra classes for the element's box ('' = no colour).
            'background_class' => Elements::backgroundClass($this->background ?? ($this->element_config['_background'] ?? null)),
        ];

        if ($this->for_print) {
            return $this->render('pdf/facets_item', $data);
        }

        if ($this->sidebar) {
            return $this->render('facets_sidebar', $data + [
                'panel_title' => (string) ($this->panel_title ?: 'Filters'),
                'panel_key' => (string) ($this->panel_key ?: 'facets-' . (int) $this->facet_element_id),
            ]);
        }

        return $this->render('facets_item', $data);
    }
}
