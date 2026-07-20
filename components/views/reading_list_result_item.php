<?php

use yii\helpers\Html;
use yii\helpers\Url;

$item = $this->context;

?>

<div id="res_<?= $item->id ?>" class="panel panel-default text-left">
    <div class="panel-heading">
        <div class="row">
            <!-- title -->
            <div id="res_<?= $item->id ?>_t" class="col-md-8 col-lg-9"
                <?php if (strlen($item->title) > 90) { ?> title="<?= $item->title ?>" <?php } ?>>
                
                <?= Html::a(
    Yii::$app->bipstring->lowerize(Yii::$app->bipstring->shortenString($item->title, 90)) . ' <small><i class="fa fa-info-circle" aria-hidden="true"></i></small>',
    Url::to(['/library/list/' . $item->id]),
    ['class' => 'main-green', 'title' => 'Show reading list', 'target' => '_blank']
); ?>
            </div>
        </div>
    </div>

    <div class="panel-body">

        <div>
            <!-- user -->
            <span id="res_<?= $item->id ?>_o" class="grey-text">
            <i class="fa-solid fa-user" title="User"></i> <?= Html::encode($item->user ? $item->user->username : 'Unknown') ?> 
            </span>
        </div>
    </div>
</div>