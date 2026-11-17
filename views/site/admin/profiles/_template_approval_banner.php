<?php

/**
 * Listing status banner with the actions available to the current user
 * (request listing, list / decline / unlist).
 *
 * @var yii\web\View $this
 * @var app\models\Templates $templateModel
 * @var bool $canEditTemplate
 * @var bool $canApproveTemplate
 * @var bool $canRequestTemplateApproval
 */

use app\models\AdminAccess;
use yii\helpers\Html;

$params = ['id' => $templateModel->id];
$banner = null;

if ($templateModel->isPendingApprovalRequest()) {
    $banner = [
        'class' => 'alert-warning',
        'text' => '<strong>Awaiting administrator review.</strong> This template has been submitted to be listed.',
        'actions' => ! empty($canApproveTemplate) ? [
            Html::a('Decline', array_merge(['reject-template-approval'], $params), [
                'class' => 'btn btn-default btn-sm',
                'data' => ['method' => 'post', 'confirm' => 'Decline this listing request? The editor can revise and submit again.'],
            ]),
            Html::a('<i class="fa-solid fa-check" aria-hidden="true"></i> List template', array_merge(['approve-template'], $params), [
                'class' => 'btn btn-success btn-sm',
                'data' => ['method' => 'post'],
            ]),
        ] : [],
    ];
} elseif (! empty($canRequestTemplateApproval)) {
    $banner = [
        'class' => 'alert-info',
        'text' => 'This template is not listed yet. Request administrator approval when it is ready.',
        'actions' => [
            Html::a('Request to be listed', array_merge(['request-template-approval'], $params), [
                'class' => 'btn btn-success btn-sm',
                'data' => ['method' => 'post', 'confirm' => 'Submit this template to be listed? An admin will review your request.'],
            ]),
        ],
    ];
} elseif (! empty($canApproveTemplate) && $templateModel->isListed()) {
    $banner = [
        'class' => 'alert-success',
        'text' => 'This template is listed: researchers can choose it on their profile.',
        'actions' => [
            Html::a('Unlist', array_merge(['unapprove-template'], $params), [
                'class' => 'btn btn-default btn-sm',
                'data' => ['method' => 'post', 'confirm' => 'Unlist this template? Researchers will no longer be offered it.'],
            ]),
        ],
    ];
} elseif (! empty($canApproveTemplate)) {
    $banner = [
        'class' => 'alert-info',
        'text' => $templateModel->isEditorOwned()
            ? 'This template has not been submitted to be listed yet.'
            : 'This template is not listed yet.',
        'actions' => [
            Html::a('<i class="fa-solid fa-check" aria-hidden="true"></i> List template', array_merge(['approve-template'], $params), [
                'class' => 'btn btn-success btn-sm',
                'data' => ['method' => 'post'],
            ]),
        ],
    ];
} elseif ($templateModel->isListed() && empty($canEditTemplate) && AdminAccess::isTemplateEditorOnly()) {
    $banner = [
        'class' => 'alert-success',
        'text' => '<strong>This template is listed.</strong> Only administrators can change it.',
        'actions' => [],
    ];
}

if ($banner === null) {
    return;
}
?>
<div class="alert <?= $banner['class'] ?> admin-approval-banner">
    <span><?= $banner['text'] ?></span>
    <?php if (! empty($banner['actions'])): ?>
        <span class="admin-page-actions"><?= implode(' ', $banner['actions']) ?></span>
    <?php endif; ?>
</div>
