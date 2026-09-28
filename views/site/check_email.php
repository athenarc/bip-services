<?php

/* @var $this yii\web\View */
/* @var $email string */
/* @var $username string */

use yii\bootstrap\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Confirm your email';
?>
<div class="container site-login">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php if (\Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success"><?= \Yii::$app->session->getFlash('success') ?></div>
    <?php endif; ?>
    <?php if (\Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger"><?= \Yii::$app->session->getFlash('error') ?></div>
    <?php endif; ?>

    <p>
        We sent a confirmation link to
        <strong><?= Html::encode($email) ?></strong>
        <?php if (! empty($username)): ?>
            for account <strong><?= Html::encode($username) ?></strong>
        <?php endif; ?>.
        Please open that email and click the link to activate your account.
    </p>
    <p class="text-muted">The link expires in 24 hours. You can request a new one below if needed.</p>

    <?php $form = ActiveForm::begin([
        'id' => 'resend-verification-form',
        'action' => Url::to(['site/resend-verification']),
        'method' => 'post',
    ]); ?>
        <?= Html::hiddenInput('email', $email) ?>
        <div class="form-group">
            <?= Html::submitButton('Resend verification email', ['class' => 'btn btn-custom-color']) ?>
            <?= Html::a('Back to login', ['site/login'], ['class' => 'btn btn-default', 'style' => 'margin-left: 8px;']) ?>
        </div>
    <?php ActiveForm::end(); ?>
</div>
