<?php

use yii\helpers\Html;

/* @var yii\web\View $this */
/* @var string $doi */
/* @var string $content */
?>
<div class="panel panel-default">
    <div class="panel-body about-citation-panel-body">
        <div class="about-citation-panel-row">
            <div class="about-citation-panel-text"><?= $content ?></div>
            <div class="bip-embed" data-doi="<?= Html::encode($doi) ?>"></div>
        </div>
    </div>
</div>
