<?php

use yii\helpers\Html;

/* @var yii\web\View $this */
/* @var yii\data\ActiveDataProvider $templatesDataProvider */
/* @var string $title */
/* @var bool $showCategoryColumn */
/* @var bool $showNewTemplateButton */
/* @var string $emptyText */
/* @var int $marginTop */
/* @var bool $showPendingReviewCount */
/* @var string|null $templateReturn */

$showCategoryColumn = $showCategoryColumn ?? true;
$templateReturn = $templateReturn ?? null;
$showPendingReviewCount = $showPendingReviewCount ?? false;
$showNewTemplateButton = $showNewTemplateButton ?? false;
$emptyText = $emptyText ?? 'No templates found.';
$marginTop = $marginTop ?? 40;

?>
<div class="templates-index"<?= $marginTop > 0 ? ' style="margin-top:' . (int) $marginTop . 'px"' : '' ?>>
    <nav aria-label="breadcrumb" style="position: relative;">
        <ol class="breadcrumb breadcrumb-admin mb-0">
            <li class="breadcrumb-item active">
                <?= Html::encode($title) ?>
                <?php if ($showPendingReviewCount) : ?>
                    <?= $this->render('profiles/_template_pending_review_badge') ?>
                <?php endif ?>
            </li>
        </ol>
        <?php if ($showNewTemplateButton) : ?>
            <?= Html::a('<i class="fa-solid fa-plus"></i> New template', ['create-template'], ['class' => 'btn btn-success btn-sm', 'style' => 'position: absolute; right: 10px; top: 50%; transform: translateY(-50%);']) ?>
        <?php endif ?>
    </nav>
    <?= $this->render('_profiles_templates_list', [
        'templatesDataProvider' => $templatesDataProvider,
        'showCategoryColumn' => $showCategoryColumn,
        'emptyText' => $emptyText,
        'templateReturn' => $templateReturn,
    ]) ?>
</div>
