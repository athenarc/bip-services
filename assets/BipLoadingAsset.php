<?php

namespace app\assets;

use yii\web\AssetBundle;
use yii\web\JqueryAsset;

/**
 * Shared loading indicator styles + pager navigation hook
 * (toggle .bip-loading.is-visible / #loading_results in views/JS).
 */
class BipLoadingAsset extends AssetBundle {
    public $basePath = '@webroot';

    public $baseUrl = '@web';

    public $css = [
        'css/bip-loading.css',
    ];

    public $js = [
        'js/bip-loading-nav.js',
    ];

    public $depends = [
        JqueryAsset::class,
    ];
}
