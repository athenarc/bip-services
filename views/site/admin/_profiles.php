<?php

use app\models\AdminAccess;
use yii\grid\GridView;
use yii\helpers\Html;

/* @var yii\web\View $this */
/* @var app\models\ProfileTemplateCategoriesSearch $searchModel */
/* @var yii\data\ActiveDataProvider $profilesDataProvider */
/* @var yii\data\ActiveDataProvider|null $templatesDataProvider */
/* @var yii\data\ActiveDataProvider|null $myTemplatesDataProvider */
/* @var yii\data\ActiveDataProvider|null $publicTemplatesDataProvider */

$isTemplateEditorOnly = AdminAccess::isTemplateEditorOnly();
$this->title = $isTemplateEditorOnly ? 'Templates' : 'Profile Template Categories';

?>
<div class="profiles-index">

    <?php if (! $isTemplateEditorOnly) : ?>
        <nav aria-label="breadcrumb" style="position: relative;">
            <ol class="breadcrumb breadcrumb-admin mb-0">
                <li class="breadcrumb-item active">Template categories</li>
            </ol>
            <?php if (AdminAccess::canManageTemplateCategories()) : ?>
                <?= Html::a('<i class="fa-solid fa-plus"></i> New category', ['create-template-category'], ['class' => 'btn btn-success btn-sm', 'style' => 'position: absolute; right: 10px; top: 50%; transform: translateY(-50%);']) ?>
            <?php endif ?>
        </nav>

        <?= GridView::widget([
            'dataProvider' => $profilesDataProvider,
            'options' => [
                'class' => 'admin-table grey-text'
            ],
            'columns' => [
                ['class' => 'yii\grid\SerialColumn'],
                [
                    'attribute' => 'name',
                    'format' => 'raw',
                    'value' => function ($model) {
                        return Html::a(
                            $model->name . ' <i class="fa-solid fa-arrow-right-to-bracket"></i>',
                            ['view-template-category', 'id' => $model->id]
                        );
                    },
                ],
                'description:html',
                [
                    'attribute' => 'visible',
                    'format' => 'raw',
                    'value' => function ($model) {
                        return $model->visible ? '<i class="fa-solid fa-eye" title="Shown"></i>' : '<i class="fa-solid fa-eye-slash" title="Hidden"></i>';
                    },
                ]
            ],
        ]); ?>
    <?php endif ?>

    <?php if ($isTemplateEditorOnly) : ?>
            <?= $this->render('_profiles_templates_section', [
            'title' => 'My templates',
            'templatesDataProvider' => $myTemplatesDataProvider,
            'showCategoryColumn' => true,
            'showNewTemplateButton' => true,
            'emptyText' => 'You have not created any templates yet.',
            'marginTop' => 0,
            'templateReturn' => \app\models\AdminAccess::TEMPLATE_RETURN_PROFILES,
        ]) ?>
        <?= $this->render('_profiles_templates_section', [
            'title' => 'Public templates (read-only access)',
            'templatesDataProvider' => $publicTemplatesDataProvider,
            'showCategoryColumn' => true,
            'emptyText' => 'No approved templates from other editors yet.',
            'templateReturn' => \app\models\AdminAccess::TEMPLATE_RETURN_PROFILES,
        ]) ?>
    <?php elseif (! empty($templatesDataProvider)) : ?>
        <?= $this->render('_profiles_templates_section', [
            'title' => 'Templates',
            'templatesDataProvider' => $templatesDataProvider,
            'showCategoryColumn' => true,
            'showNewTemplateButton' => true,
            'showPendingReviewCount' => true,
            'templateReturn' => \app\models\AdminAccess::TEMPLATE_RETURN_PROFILES,
        ]) ?>
    <?php endif ?>

</div>
