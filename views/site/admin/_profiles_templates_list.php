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
            'attribute' => 'listingStatus',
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
            'format' => 'raw',
            'visible' => $showCategoryColumn,
            'headerOptions' => ['class' => 'col-fit'],
            'contentOptions' => ['class' => 'col-fit'],
            'value' => function ($model) {
                $category = $model->profileTemplateCategory;

                if ($category === null) {
                    return '—';
                }

                $name = Html::encode($category->name);

                if ($category->visible) {
                    return $name;
                }

                return $name . ' <i class="fa-solid fa-eye-slash text-muted" title="Category hidden"></i>';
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
    ],
]) ?>
