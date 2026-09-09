<?php

/*
 * Widget for displaying bookmark icon
 *
 *
 *
 *
 * (First version: Aug 2021)
 */

// ---------------------------------------------------------------------------- #

/*
 * Define the namespace of the widget
 */

namespace app\components;

/*
 * Includes
 */
use yii\base\Widget;

/*
 * The widget class
 */
class BookmarkIcon extends Widget {
    /*
     * Widget properties
     */
    public $user_liked;

    public $user_logged;

    public $id_bookmark;

    /** When true and user is logged in, show dropdown with library + reading lists */
    public $with_menu = false;

    /** @var array */
    public $own_reading_lists = [];

    /** @var int[] */
    public $paper_reading_list_ids = [];

    /** @var int|null */
    public $current_reading_list_id;

    /** Show inline "Add new list" in the organise menu */
    public $show_add_new_list = false;

    /*
     * Widget initialisation a.k.a. setting widget properties
     */
    public function init() {
        parent::init();
    }

    /*
     * Running the widget a.k.a. rendering results
     */
    public function run() {
        return $this->render('bookmark_icon', [
            'user_liked' => $this->user_liked,
            'user_logged' => $this->user_logged,
            'id_bookmark' => $this->id_bookmark,
            'with_menu' => $this->with_menu,
            'own_reading_lists' => $this->own_reading_lists,
            'paper_reading_list_ids' => $this->paper_reading_list_ids,
            'current_reading_list_id' => $this->current_reading_list_id,
            'show_add_new_list' => $this->show_add_new_list,
        ]);
    }
}
