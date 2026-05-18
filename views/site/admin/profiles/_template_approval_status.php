<?php

use app\models\Templates;
use yii\helpers\Html;

/* @var Templates $model */
/* @var bool $withLabel */

$withLabel = $withLabel ?? false;

if ($model->isApproved()) {
    $icon = '<i class="fa-solid fa-circle-check text-success" title="Approved"></i>';
    $label = 'Approved';
} elseif ($model->isPendingApprovalRequest()) {
    $icon = '<i class="fa-solid fa-clock text-warning" title="Approval requested — awaiting admin review"></i>';
    $label = 'Pending review';
} else {
    $icon = '<i class="fa-solid fa-pen-to-square text-muted" title="Not yet submitted for approval"></i>';
    $label = 'In progress';
}

echo $icon;

if ($withLabel) {
    echo ' ' . Html::tag('span', Html::encode($label), ['class' => 'small text-muted']);
}
