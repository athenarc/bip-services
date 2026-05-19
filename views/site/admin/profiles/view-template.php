<?php

use app\models\AdminAccess;
use app\models\Elements;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;

/* @var yii\web\View $this */
/* @var app\models\Templates $model */
/* @var app\models\ElementsSearch $searchModel */
/* @var yii\data\ActiveDataProvider $dataProvider */
/* @var array $backUrl */
/* @var string|null $templateReturn */

$this->title = $templateModel->name;

$templateReturn = $templateReturn ?? null;
$backUrl = $backUrl ?? AdminAccess::getTemplateBackUrl($templateModel, $templateReturn);
$templateReturnParams = AdminAccess::templateReturnParams($templateReturn);

\yii\web\YiiAsset::register($this);

?>

<div class="templates-view">
    
    <?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb breadcrumb-admin">
            <?= $this->render('_template_breadcrumb', [
                'templateModel' => $templateModel,
                'pageAction' => 'view',
                'templateUrl' => $templateUrl,
                'templateReturn' => $templateReturn,
            ]) ?>
        </ol>
    </nav>

    <div style="margin-bottom: 15px;">
        <?= $this->render('_template_approval_banner', [
            'templateModel' => $templateModel,
            'canEditTemplate' => ! empty($canEditTemplate),
            'canApproveTemplate' => ! empty($canApproveTemplate),
            'canRequestTemplateApproval' => ! empty($canRequestTemplateApproval),
            'templateReturn' => $templateReturn,
        ]) ?>
    </div>

    <p>
        <?= Html::a('<i class="fa-solid fa-arrow-left"></i> Back', $backUrl, ['class' => 'btn btn-default']) ?>
        <?php if (! empty($canEditTemplate)) : ?>
            <?= Html::a('<i class="fa-solid fa-pen-to-square"></i> Update', array_merge(['update-template', 'id' => $templateModel->id], $templateReturnParams), ['class' => 'btn btn-primary']) ?>
            <?= Html::a('<i class="fa-solid fa-trash-can"></i> Delete', array_merge(['delete-template', 'id' => $templateModel->id], $templateReturnParams), [
                'class' => 'btn btn-danger pull-right',
                'data' => [
                    'confirm' => 'Are you sure you want to delete this item?',
                    'method' => 'post',
                ],
            ]) ?>
        <?php endif ?>
    </p>

    <?= DetailView::widget([
        'model' => $templateModel,
        'attributes' => [
            'name',
            'url_name',
            [
                'label' => 'Owner',
                'value' => function ($model) {
                    return Html::encode($model->getOwnerUsername());
                },
            ],
            'description:html',
            [
                'attribute' => 'language',
                'value' => function ($model) {
                    return Yii::$app->params['languages'][$model->language] ?? 'Unknown'; // Map code to full name
                }
            ],
            [
                'label' => 'Status',
                'format' => 'raw',
                'value' => function ($model) {
                    return $this->render('_template_approval_status', [
                        'model' => $model,
                        'withLabel' => true,
                    ]);
                },
            ],
            [
                'label' => 'Total Users',
                'value' => function () use ($elementsTotalUsers) {
                    if (empty($elementsTotalUsers)) {
                        return '-'; // Return '-' if array is empty
                    }

                    // Get the maximum total_users value
                    $maxUsers = max(array_column($elementsTotalUsers, 'total_users'));

                    return $maxUsers;
                },
            ],
        ],
    ]) ?>

</div>

<div class="elements-index">

    <h2>
        Elements
        <?php if (! empty($canEditTemplate)) : ?>
            <?= Html::a('<i class="fa-solid fa-plus"></i> New element', array_merge(['create-element', 'template_id' => $templateModel->id], $templateReturnParams), ['class' => 'btn btn-success pull-right']) ?>
        <?php endif ?>
    </h2>

    <?= $elementsDataProvider->setSort([
        'defaultOrder' => ['order' => SORT_ASC]
    ]); ?>

    <?= GridView::widget([
        'dataProvider' => $elementsDataProvider,
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            'name',
            'type',
            [
                'label' => 'Total Users',
                'value' => function ($model, $key, $index, $column) use ($elementsTotalUsers) {
                    // Find the matching total_users value
                    $elementId = $model->id;

                    foreach ($elementsTotalUsers as $data) {
                        if ($data['element_id'] == $elementId) {
                            return $data['total_users']; // Return total_users value
                        }
                    }

                    return '-'; // Default to - if no match found
                },
            ],
            [
                'class' => ActionColumn::className(),
                'header' => 'Actions',
                'headerOptions' => ['class' => 'text-right'],
                'contentOptions' => ['class' => 'text-right'],
                'template' => ! empty($canEditTemplate) ? '{view} {update} {delete}' : '{view}',
                'buttons' => [
                    'view' => function ($url, $model, $key) {
                        return Html::a(
                            '<i class="fas fa-eye"></i> View',
                            $url,
                            ['title' => 'View', 'class' => 'btn btn-sm btn-default']
                        );
                    },
                    'update' => function ($url, $model, $key) {
                        return Html::a(
                            '<i class="fas fa-edit"></i> Edit',
                            $url,
                            ['title' => 'Edit', 'class' => 'btn btn-sm btn-primary']
                        );
                    },
                    'delete' => function ($url, $model, $key) {
                        return Html::a(
                            '<i class="fas fa-trash"></i>',
                            $url,
                            [
                                'title' => 'Delete',
                                'class' => 'btn btn-sm btn-danger',
                                'data-confirm' => 'Are you sure you want to delete this item?',
                                'data-method' => 'post',
                            ]
                        );
                    },
                ],
                'urlCreator' => function ($action, Elements $model, $key, $index, $column) use ($templateReturnParams) {
                    $action .= '-element';

                    return Url::toRoute(array_merge(
                        [$action, 'id' => $model->id, 'template_id' => $model->template_id],
                        $templateReturnParams
                    ));
                }
            ],
        ],
    ]); ?>


</div>

<div class="template-feedback-index">
    <h2>Profile Feedback</h2>

    <?php if (! empty($templateFeedback)): ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Profile ORCID</th>
                        <th>Submitted By</th>
                        <th>Feedback</th>
                        <th>Status</th>
                        <th>Created</th>
                        <?php if (! empty($canManageTemplateFeedback)) : ?>
                        <th style="min-width: 260px;">Admin Actions</th>
                        <?php endif ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($templateFeedback as $feedback): ?>
                    <tr>
                        <td><?= (int) $feedback->id ?></td>
                        <td><?= Html::encode($feedback->profile_orcid) ?></td>
                        <td><?= Html::encode($feedback->reporter->email ?? ('User #' . $feedback->reporter_user_id)) ?></td>
                        <td>
                            <?= nl2br(Html::encode($feedback->message)) ?>
                            <?php if (! empty($feedback->admin_note)): ?>
                                <hr style="margin: 8px 0;">
                                <small><strong>Admin note:</strong> <?= nl2br(Html::encode($feedback->admin_note)) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="label <?= $feedback->status === 'pending' ? 'label-warning' : ($feedback->status === 'resolved' ? 'label-success' : 'label-default') ?>">
                                <?= Html::encode(ucfirst($feedback->status)) ?>
                            </span>
                        </td>
                        <td><?= Html::encode($feedback->created_at) ?></td>
                        <?php if (! empty($canManageTemplateFeedback)) : ?>
                        <td>
                            <?php if ($feedback->status === 'pending'): ?>
                                <form method="post" action="<?= Url::to(['update-template-feedback-status', 'id' => $feedback->id, 'template_id' => $templateModel->id]) ?>">
                                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->getCsrfToken()) ?>
                                    <div class="form-group" style="margin-bottom:8px;">
                                        <textarea class="form-control" name="admin_note" rows="2" maxlength="1000" placeholder="Optional note"></textarea>
                                    </div>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-success" type="submit" name="status" value="resolved">Resolve</button>
                                        <button class="btn btn-default" type="submit" name="status" value="denied">Deny</button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <small>
                                    <?= Html::encode($feedback->resolved_at ? ('Updated: ' . $feedback->resolved_at) : 'Updated') ?>
                                    <?php if ($feedback->resolver): ?>
                                        <br>by <?= Html::encode($feedback->resolver->email) ?>
                                    <?php endif; ?>
                                </small>
                                <?php if ($feedback->status !== 'pending'): ?>
                                    <div style="margin-top: 8px;">
                                        <?= Html::a(
        'Delete record',
        ['delete-template-feedback', 'id' => $feedback->id, 'template_id' => $templateModel->id],
        [
                                                'class' => 'btn btn-xs btn-danger',
                                                'data' => [
                                                    'confirm' => 'Remove this answered feedback record from the database?',
                                                    'method' => 'post',
                                                ],
                                            ]
    ) ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <?php endif ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="text-muted">No feedback submitted for this template yet.</p>
    <?php endif; ?>
</div>