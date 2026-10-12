<?php

/* @var $this yii\web\View */
/* @var $email string */

use yii\bootstrap\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Resend verification email';
?>
<div class="container site-login">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php if (\Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success"><?= \Yii::$app->session->getFlash('success') ?></div>
    <?php endif; ?>
    <?php if (\Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger"><?= \Yii::$app->session->getFlash('error') ?></div>
    <?php endif; ?>

    <p>Enter the email address you used when signing up. If an unverified account exists, we will send a new confirmation link.</p>

    <?php $form = ActiveForm::begin([
        'id' => 'resend-verification-form',
        'action' => Url::to(['site/resend-verification']),
        'method' => 'post',
        'options' => ['class' => 'form-horizontal'],
    ]); ?>
        <div class="form-group">
            <label class="col-lg-1 control-label" for="resend-email">Email</label>
            <div class="col-lg-3">
                <?= Html::input('email', 'email', $email ?? '', [
                    'id' => 'resend-email',
                    'class' => 'search-box form-control',
                    'required' => true,
                    'autocomplete' => 'email',
                ]) ?>
            </div>
        </div>
        <div class="form-group">
            <div class="col-lg-offset-1 col-lg-11">
                <?= Html::submitButton('Resend', ['class' => 'btn btn-custom-color']) ?>
                <?= Html::a('Back to login', ['site/login'], ['class' => 'btn btn-default', 'style' => 'margin-left: 8px;']) ?>
            </div>
        </div>
    <?php ActiveForm::end(); ?>
</div>
