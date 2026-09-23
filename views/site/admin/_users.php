<?php

use app\models\User;
use yii\grid\GridView;
use yii\helpers\Html;

/* @var yii\web\View $this */
/* @var app\models\UserSearch $searchModel */
/* @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Users';
$roleLabels = User::roleLabels();
$currentUserId = (int) Yii::$app->user->id;
?>

<?php if ($message = Yii::$app->session->getFlash('success')) : ?>
    <div class="alert alert-success"><?= Html::encode($message) ?></div>
<?php endif ?>
<?php if ($message = Yii::$app->session->getFlash('error')) : ?>
    <div class="alert alert-danger"><?= Html::encode($message) ?></div>
<?php endif ?>

<div class="users-index">
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            'id',
            'username',
            'email',
            [
                'attribute' => 'role',
                'filter' => array_merge(['' => 'All'], $roleLabels),
                'format' => 'raw',
                'value' => static function (User $model) use ($roleLabels, $currentUserId) {
                    if ($model->id === $currentUserId) {
                        return Html::tag(
                            'span',
                            Html::encode($roleLabels[$model->role] ?? $model->role),
                            ['class' => 'label label-default', 'title' => 'You cannot change your own role here.']
                        );
                    }

                    return Html::beginForm(
                        ['admin/update-user-role', 'id' => $model->id],
                        'post',
                        ['class' => 'admin-user-role-form']
                    )
                        . Html::dropDownList(
                            'role',
                            $model->role,
                            $roleLabels,
                            ['class' => 'form-control input-sm', 'onchange' => 'this.form.submit()']
                        )
                        . Html::endForm();
                },
            ],
            [
                'attribute' => 'ai_attempts_today',
                'label' => 'AI today',
                'filter' => false,
                'contentOptions' => ['class' => 'text-right'],
                'headerOptions' => ['class' => 'text-right'],
                'value' => static function (User $model) {
                    return (int) ($model->ai_attempts_today ?? 0);
                },
            ],
            [
                'attribute' => 'ai_attempts_total',
                'label' => 'AI total',
                'filter' => false,
                'contentOptions' => ['class' => 'text-right'],
                'headerOptions' => ['class' => 'text-right'],
                'value' => static function (User $model) {
                    return (int) ($model->ai_attempts_total ?? 0);
                },
            ],
            [
                'attribute' => 'scholar_is_public',
                'label' => 'Scholar profile',
                'filter' => false,
                'value' => static function (User $model) {
                    if ($model instanceof \app\models\UserSearch) {
                        return $model->getScholarProfileLabel();
                    }

                    if (! isset($model->scholar_is_public) || $model->scholar_is_public === null || $model->scholar_is_public === '') {
                        return '—';
                    }

                    return ((int) $model->scholar_is_public === 1) ? 'public' : 'private';
                },
            ],
            [
                'attribute' => 'bookmarks_count',
                'label' => 'Bookmarks',
                'filter' => false,
                'contentOptions' => ['class' => 'text-right'],
                'headerOptions' => ['class' => 'text-right'],
                'value' => static function (User $model) {
                    return (int) ($model->bookmarks_count ?? 0);
                },
            ],
            [
                'attribute' => 'lists_created',
                'label' => 'Lists created',
                'filter' => false,
                'contentOptions' => ['class' => 'text-right'],
                'headerOptions' => ['class' => 'text-right'],
                'value' => static function (User $model) {
                    return (int) ($model->lists_created ?? 0);
                },
            ],
            [
                'attribute' => 'lists_saved',
                'label' => 'Lists saved',
                'filter' => false,
                'contentOptions' => ['class' => 'text-right'],
                'headerOptions' => ['class' => 'text-right'],
                'value' => static function (User $model) {
                    return (int) ($model->lists_saved ?? 0);
                },
            ],
            [
                'attribute' => 'registered_at',
                'format' => ['datetime', 'php:Y-m-d H:i'],
            ],
            [
                'attribute' => 'last_visited',
                'format' => ['datetime', 'php:Y-m-d H:i'],
            ],
        ],
    ]) ?>
</div>
