<?php

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;

/* @var yii\web\View $this */
/* @var app\models\TemplatesSearch $searchModel */
/* @var yii\data\ActiveDataProvider $dataProvider */
/* @var app\models\ProfileTemplateCategories $templateCategoryModel */
/* @var bool $canManageTemplateCategories */

$this->title = $templateCategoryModel->name;

\yii\web\YiiAsset::register($this);

?>
<div class="profile-template-categories-view">
    
    <?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb breadcrumb-admin">
            <li class="breadcrumb-item"><?= Html::a('Template categories', Url::to(['profiles'])) ?></li>
            <li class="breadcrumb-item"><?= Html::encode($this->title) ?></li>
            <li class="breadcrumb-item active">view</li>
        </ol>
    </nav>

    <p>
        <?= Html::a('<i class="fa-solid fa-arrow-left"></i> Back', ['profiles'], ['class' => 'btn btn-default']) ?>
        <?php if ($canManageTemplateCategories) : ?>
            <?= Html::a('<i class="fa-solid fa-pen-to-square"></i> Update', ['update-template-category', 'id' => $templateCategoryModel->id], ['class' => 'btn btn-primary']) ?>
            <?= Html::a('<i class="fa-solid fa-trash-can"></i> Delete', ['delete-template-category', 'id' => $templateCategoryModel->id], [
                'class' => 'btn btn-danger pull-right',
                'data' => [
                    'confirm' => 'Are you sure you want to delete this item?',
                    'method' => 'post',
                ],
            ]) ?>
        <?php endif ?>
    </p>

    <?= DetailView::widget([
        'model' => $templateCategoryModel,
        'attributes' => [
            'name',
            'description:html',
            [
                'attribute' => 'visible',
                'format' => 'raw',
                'value' => function ($model) {
                    return $model->visible ? '<i class="fa-solid fa-eye" title="Shown"></i>' : '<i class="fa-solid fa-eye-slash" title="Hidden"></i>';
                },
            ],
        ],
    ]) ?>

</div>

<div class="templates-index">

   <nav aria-label="breadcrumb" style="position: relative;">
       <ol class="breadcrumb breadcrumb-admin mb-0">
           <li class="breadcrumb-item active">
               Templates
               <?= $this->render('_template_pending_review_badge') ?>
           </li>
       </ol>
       <?= Html::a(
        '<i class="fa-solid fa-plus"></i> New template',
        ['create-template', 'profile_template_category_id' => $templateCategoryModel->id],
        ['class' => 'btn btn-success btn-sm', 'style' => 'position: absolute; right: 10px; top: 50%; transform: translateY(-50%);']
    ) ?>
   </nav>

   <?= $this->render('../_profiles_templates_list', [
       'templatesDataProvider' => $templateDataProvider,
       'showCategoryColumn' => false,
   ]) ?>
 
</div>
