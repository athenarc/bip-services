<?php

use app\models\AdminAccess;
use app\models\Templates;
use yii\helpers\Html;

/* @var yii\web\View $this */
/* @var Templates $templateModel */
/* @var bool $canEditTemplate */
/* @var bool $canApproveTemplate */
/* @var bool $canRequestTemplateApproval */
/* @var string|null $templateReturn */

$templateReturn = $templateReturn ?? null;
$templateReturnParams = AdminAccess::templateReturnParams($templateReturn);
$templateActionParams = array_merge(['id' => $templateModel->id], $templateReturnParams);

if (Yii::$app->session->hasFlash('success')) : ?>
    <div class="alert alert-success"><?= Yii::$app->session->getFlash('success') ?></div>
<?php endif ?>

<?php if (Yii::$app->session->hasFlash('danger')) : ?>
    <div class="alert alert-danger"><?= Yii::$app->session->getFlash('danger') ?></div>
<?php endif ?>

<?php if ($templateModel->isPendingApprovalRequest()) : ?>
    <div class="alert alert-warning" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <span>
            <strong>Awaiting administrator review.</strong>
            <?php if (empty($canEditTemplate)) : ?>
                This template has been submitted to be listed.
            <?php endif ?>
        </span>
        <?php if (! empty($canApproveTemplate)) : ?>
            <span>
                <?= Html::a('Decline', array_merge(['reject-template-approval'], $templateActionParams), [
                    'class' => 'btn btn-default btn-sm',
                    'data' => [
                        'method' => 'post',
                        'confirm' => 'Decline this listing request? The editor can revise and submit again.',
                    ],
                ]) ?>
                <?= Html::a('List', array_merge(['approve-template'], $templateActionParams), [
                    'class' => 'btn btn-success btn-sm',
                    'data' => ['method' => 'post'],
                ]) ?>
            </span>
        <?php endif ?>
    </div>
<?php elseif (! empty($canRequestTemplateApproval)) : ?>
    <div class="alert alert-info" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <span>This template is not listed yet. Request administrator approval when it is ready.</span>
        <?= Html::a('Request to be listed', array_merge(['request-template-approval'], $templateActionParams), [
            'class' => 'btn btn-success btn-sm',
            'data' => [
                'method' => 'post',
                'confirm' => 'Submit this template to be listed? An admin will review your request.',
            ],
        ]) ?>
    </div>
<?php elseif (! empty($canApproveTemplate) && $templateModel->isApproved()) : ?>
    <div class="alert alert-success" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <span>This template is listed.</span>
        <?= Html::a('Unlist', array_merge(['unapprove-template'], $templateActionParams), [
            'class' => 'btn btn-warning btn-sm',
            'data' => ['method' => 'post'],
        ]) ?>
    </div>
<?php elseif (! empty($canApproveTemplate) && ! $templateModel->isApproved() && ! $templateModel->isPendingApprovalRequest()) : ?>
    <div class="alert alert-info" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <span>
            <?php if ($templateModel->isEditorOwned()) : ?>
                This template has not been submitted to be listed yet.
            <?php else : ?>
                This template is not listed yet.
            <?php endif ?>
        </span>
        <?= Html::a('List', array_merge(['approve-template'], $templateActionParams), [
            'class' => 'btn btn-success btn-sm',
            'data' => ['method' => 'post'],
        ]) ?>
    </div>
<?php elseif ($templateModel->isApproved() && empty($canEditTemplate) && AdminAccess::isTemplateEditorOnly()) : ?>
    <div class="alert alert-success">
        <strong>This template is listed.</strong> Only administrators can update it.
    </div>
<?php elseif (! empty($canEditTemplate)) : ?>
    <?php // No banner for editable unlisted templates owned by the editor.?>
<?php endif ?>
