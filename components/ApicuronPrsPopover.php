<?php

namespace app\components;

use yii\base\Widget;

/**
 * HTML body for the Software pull requests Bootstrap popover.
 */
class ApicuronPrsPopover extends Widget
{
    /** @var array<int, array> */
    public $prs = [];

    /** @var string|null */
    public $resource_id;

    public function run()
    {
        return $this->render('apicuron_prs_popover', [
            'prs' => $this->prs,
            'resource_id' => $this->resource_id,
        ]);
    }
}
