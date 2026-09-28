<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model app\models\SignupForm */

use yii\bootstrap\ActiveForm;
use yii\captcha\Captcha;
use yii\helpers\Html;
use yii\helpers\Url;

$auth_provider = Yii::$app->session->get('auth_provider');
$auth_id = Yii::$app->session->get('auth_id');
$isOrcidSignup = ! empty($auth_id);

$this->title = 'Sign Up' . ($auth_provider ? ' with ' . $auth_provider : '');

?>
<div class="container site-login">
    <h1><?= Html::encode($this->title) ?></h1>

    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger">
            <?= Yii::$app->session->getFlash('error') ?>
        </div>
    <?php endif; ?>
    <?php if (Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success">
            <?= Yii::$app->session->getFlash('success') ?>
        </div>
    <?php endif; ?>

    <p>Please fill out the following fields to sign up:</p>

    <?php if ($isOrcidSignup): ?>
        <p class="text-info">
            Signing up with ORCID
            <i class="fa-brands fa-orcid" aria-hidden="true"></i>
            <code><?= Html::encode($auth_id) ?></code>
        </p>
    <?php endif; ?>

    <?php $form = ActiveForm::begin([
        'id' => 'signup-form',
        'options' => ['class' => 'form-horizontal'],
        'fieldConfig' => [
            'template' => "{label}\n<div class=\"col-lg-3\">{input}</div>\n<div class=\"col-lg-8\">{error}</div>",
            'labelOptions' => ['class' => 'col-lg-1 control-label'],
        ],
    ]); ?>

        <?= $form->errorSummary($model, ['class' => 'alert alert-danger']) ?>

        <?= $form->field($model, 'username')->textInput([
            'autofocus' => true,
            'maxlength' => 30,
            'class' => 'search-box form-control',
            'autocomplete' => 'username',
        ]) ?>
        <?= $form->field($model, 'email')->textInput([
            'type' => 'email',
            'maxlength' => 50,
            'class' => 'search-box form-control',
            'autocomplete' => 'email',
        ]) ?>

        <?php if (! $isOrcidSignup): ?>
            <?= $form->field($model, 'password')->passwordInput([
                'maxlength' => 50,
                'class' => 'search-box form-control',
                'autocomplete' => 'new-password',
            ]) ?>
            <?= $form->field($model, 'password_repeat')->passwordInput([
                'maxlength' => 50,
                'class' => 'search-box form-control',
                'autocomplete' => 'new-password',
            ]) ?>
        <?php else: ?>
            <?= Html::activeHiddenInput($model, 'auth_provider', ['value' => $auth_provider]) ?>
            <?= Html::activeHiddenInput($model, 'auth_id', ['value' => $auth_id]) ?>
        <?php endif; ?>

        <?= $form->field($model, 'captcha')->widget(Captcha::className()) ?>
        <p class="col-md-offset-1 status-message">Click on the captcha image to refresh it.</p>

        <?php if ($isOrcidSignup): ?>
            <?= $form->field($model, 'create_scholar_profile')->checkbox([
                'template' => "<div class=\"col-lg-offset-1 col-lg-11\">{input} {label}\n{error}</div>",
            ]) ?>
        <?php endif; ?>

        <div class="form-group">
            <div class="col-lg-offset-1 col-lg-11">
                <?= Html::submitButton('Sign Up', ['class' => 'btn btn-custom-color col-lg-3', 'name' => 'signup-button']) ?>
            </div>
        </div>

        <div class="col-lg-offset-1 col-lg-11" style="margin-bottom: 1em;">
            Already have an account? <a href="<?= Url::to(['site/login']) ?>" class="main-green">Log in</a>
        </div>

        You can review our Privacy and Personal Data Settings
        <a href="<?= Url::toRoute(['site/data-policy#personal_data_settings']) ?>" class="main-green">here</a>.

    <?php ActiveForm::end(); ?>

    <?php if (! $isOrcidSignup): ?>
        <div class="orcid-login" style="margin-top: 3em;">
            <p>Or sign up with <?= Html::a('ORCID <i class="fa-brands fa-orcid" title="Sign up with ORCID"></i>', ['site/orcid-login'], ['class' => 'btn btn-default']) ?></p>
        </div>
    <?php endif; ?>
</div>
