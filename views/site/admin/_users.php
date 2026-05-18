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
                'attribute' => 'auth_provider',
                'value' => static fn (User $model) => $model->auth_provider ?: '—',
            ],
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
                        ['site/admin-update-user-role', 'id' => $model->id],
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
                'attribute' => 'registered_at',
                'format' => ['datetime', 'php:Y-m-d H:i'],
            ],
            [
                'attribute' => 'last_login',
                'format' => ['datetime', 'php:Y-m-d H:i'],
            ],
            [
                'attribute' => 'last_visited',
                'format' => ['datetime', 'php:Y-m-d H:i'],
            ],
        ],
    ]) ?>
</div>
