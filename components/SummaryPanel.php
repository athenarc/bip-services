<?php

namespace app\components;

use Yii;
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
     * Model id => label for the per-run model select.
     *
     * @var array
     */
    public $aiModelOptions = [];

    /**
     * Default model id (usually the user's Settings choice).
     *
     * @var string
     */
    public $defaultModel = '';

    /**
     * Widget initialisation.
     */
    public function init() {
        parent::init();

        if (empty($this->aiModelOptions) && ! Yii::$app->user->isGuest && Yii::$app->user->identity) {
            $user = Yii::$app->user->identity;
            $this->aiModelOptions = $user->aiModelOptions();
            $this->defaultModel = $user->getAiModel();
        }
    }

    /**
     * Running the widget.
     */
    public function run() {
        return $this->render('summary_panel', [
            'mode' => $this->mode === 'modal' ? 'modal' : 'collapse',
            'aiModelOptions' => $this->aiModelOptions,
            'defaultModel' => $this->defaultModel,
        ]);
    }
}
