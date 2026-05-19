<?php

use app\models\AdminAccess;
use app\models\Templates;
use yii\helpers\Html;

if (! AdminAccess::canReviewTemplateApproval()) {
    return;
}

$count = (int) Templates::findPendingApprovalQuery()->count();

if ($count === 0) {
    return;
}

$label = $count === 1 ? '1 pending approval' : $count . ' pending approval';

echo ' ' . Html::tag('span', Html::encode($label), [
    'class' => 'label label-warning',
    'style' => 'font-size: 0.55em; vertical-align: middle; margin-left: 10px;',
]);
