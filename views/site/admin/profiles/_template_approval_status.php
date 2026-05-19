<?php

use app\models\Templates;
use yii\helpers\Html;

/* @var Templates $model */
/* @var bool $withLabel */

$withLabel = $withLabel ?? false;

if ($model->isApproved()) {
    $icon = '<i class="fa-solid fa-circle-check text-success" title="Listed"></i>';
    $label = 'Listed';
} elseif ($model->isPendingApprovalRequest()) {
    $icon = '<i class="fa-solid fa-clock text-warning" title="Listing requested — awaiting review"></i>';
    $label = 'Pending approval';
} else {
    $icon = '<i class="fa-solid fa-pen-to-square text-muted" title="Unlisted"></i>';
    $label = 'Unlisted';
}

echo $icon;

if ($withLabel) {
    echo ' ' . Html::tag('span', Html::encode($label), ['class' => 'small text-muted']);
}
