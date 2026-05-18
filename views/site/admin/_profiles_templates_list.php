<?php

use app\models\AdminAccess;
use app\models\AdminStats;
use yii\grid\GridView;
use yii\helpers\Html;

/* @var yii\web\View $this */
/* @var yii\data\ActiveDataProvider $templatesDataProvider */
/* @var bool $showCategoryColumn */
/* @var string $emptyText */
/* @var string|null $templateReturn */

$showCategoryColumn = $showCategoryColumn ?? false;
$templateReturn = $templateReturn ?? null;
$emptyText = $emptyText ?? 'No templates found.';

?>

<?= GridView::widget([
    'dataProvider' => $templatesDataProvider,
    'emptyText' => $emptyText,
    'options' => ['class' => 'admin-table grey-text'],
    'columns' => [
        ['class' => 'yii\grid\SerialColumn'],
        [
            'attribute' => 'approvalStatus',
            'label' => 'Status',
            'format' => 'raw',
            'headerOptions' => ['class' => 'col-fit'],
            'contentOptions' => ['class' => 'col-fit'],
            'value' => function ($model) {
                return $this->render('profiles/_template_approval_status', [
                    'model' => $model,
                    'withLabel' => true,
                ]);
            },
        ],
        [
            'attribute' => 'categoryName',
            'label' => 'Category',
            'visible' => $showCategoryColumn,
            'headerOptions' => ['class' => 'col-fit'],
            'contentOptions' => ['class' => 'col-fit'],
            'value' => function ($model) {
                return Html::encode($model->profileTemplateCategory->name ?? '—');
            },
        ],
        [
            'attribute' => 'name',
            'format' => 'raw',
            'headerOptions' => ['class' => 'col-fit'],
            'contentOptions' => ['class' => 'col-fit'],
            'value' => function ($model) use ($templateReturn) {
                return Html::a(
                    Html::encode($model->name) . ' <i class="fa-solid fa-arrow-right-to-bracket"></i>',
                    array_merge(
                        ['view-template', 'id' => $model->id],
                        AdminAccess::templateReturnParams($templateReturn)
                    )
                );
            },
        ],
        [
            'attribute' => 'ownerUsername',
            'label' => 'Created by',
            'visible' => AdminStats::hasAdminAccess(),
            'headerOptions' => ['class' => 'col-fit'],
            'contentOptions' => ['class' => 'col-fit'],
            'value' => function ($model) {
                return Html::encode($model->getOwnerUsername());
            },
        ],
        'description:html',
        [
            'attribute' => 'visible',
            'format' => 'raw',
            'value' => function ($model) {
                return $model->visible
                    ? '<i class="fa-solid fa-eye" title="Shown"></i>'
                    : '<i class="fa-solid fa-eye-slash" title="Hidden"></i>';
            },
        ],
    ],
]) ?>
