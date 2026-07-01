<?php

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
class ReadingListResultItem extends Widget {
    /*
     * Widget properties
     */

    public $id;

    public $title;

    public $description;

    public $slug;

    public $user;           // User model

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
        return $this->render('reading_list_result_item');
    }
}
