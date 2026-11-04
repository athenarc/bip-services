<?php

namespace app\components;

use yii\base\Widget;

/**
 * SummaryPanel widget
 * Renders the AI summary panel with controls for generating and copying summaries.
 *
 * @property string $mode 'collapse' (inline Bootstrap collapse) or 'modal'
 */
class SummaryPanel extends Widget {
    /**
     * Display mode: 'collapse' or 'modal'.
     *
     * @var string
     */
    public $mode = 'collapse';

    /**
     * Widget initialisation.
     */
    public function init() {
        parent::init();
    }

    /**
     * Running the widget.
     */
    public function run() {
        return $this->render('summary_panel', [
            'mode' => $this->mode === 'modal' ? 'modal' : 'collapse',
        ]);
    }
}
