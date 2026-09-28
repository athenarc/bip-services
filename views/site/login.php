<?php

/* @var $this yii\web\View */
/* @var $form yii\bootstrap\ActiveForm */
/* @var $model app\models\LoginForm */
/* @var $signupModel app\models\SignupForm|null */

use app\components\CustomBootstrapCheckboxList;
use yii\bootstrap\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Login or Register';
$this->registerJsFile('@web/js/indexCarousel.js', ['depends' => [\yii\web\JqueryAsset::className()]]);

// Prepare signup model for the inline form
if (! isset($signupModel)) {
    $signupModel = new \app\models\SignupForm();
}
$auth_provider = $signupModel->auth_provider ?: Yii::$app->session->get('auth_provider');
$auth_id = $signupModel->auth_id ?: Yii::$app->session->get('auth_id');
$isOrcidSignup = ! empty($auth_id);
// Prefer the login panel whenever a login attempt produced errors/verification state,
// even if ?signup=1 or an ORCID signup session is still active.
$forceLogin = $model->hasErrors() || ! empty($model->needsEmailVerification);
$showSignup = ! $forceLogin && (
    $isOrcidSignup ||
    $signupModel->hasErrors() ||
    (string) Yii::$app->request->get('signup', '') === '1'
);
?>
<div class="container site-login" style="margin-top: 40px; margin-bottom: 60px;">

    <?php if (Yii::$app->session->hasFlash('success')): ?>
        <div class="alert alert-success"><?= Yii::$app->session->getFlash('success') ?></div>
    <?php endif; ?>
    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <div class="alert alert-danger"><?= Yii::$app->session->getFlash('error') ?></div>
    <?php endif; ?>
    <?php if (Yii::$app->session->hasFlash('warning')): ?>
        <div class="alert alert-warning"><?= Yii::$app->session->getFlash('warning') ?></div>
    <?php endif; ?>

    <?php if ($model->postMsg != '' && $model->postMsg != null): ?>
        <div class="alert alert-warning"><?= Html::encode($model->postMsg) ?></div>
    <?php endif; ?>

    <div class="row" style="display: flex; flex-wrap: wrap; align-items: stretch;">
        <!-- LEFT COLUMN: Features & Carousel -->
        <div class="col-md-7" style="padding-right: 40px; display: flex; flex-direction: column;">
            <div style="margin-bottom: 30px;">
                <h1 style="color: var(--main-color); font-weight: bold; margin-top: 0;">Welcome to BIP! Services</h1>
                <p style="font-size: 1.2em; color: #555; line-height: 1.6;">
                    Log in or register to unlock advanced features, including creating a researcher profile, personalising your UI experience, using AI-powered tools, and creating reading lists.
                </p>
            </div>

            <div class="panel panel-default" style="border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05); border: none; flex: 1; display: flex; flex-direction: column;">
                <div class="panel-body" style="padding: 0; display: flex; flex-direction: column; flex: 1; justify-content: center;">
                    <div class="bip-carousel" style="padding: 20px;">
                        <div class="bip-carousel-inner">
                            <!-- Feature 1: Profiles -->
                            <div class="bip-carousel-item text-center">
                                <?= Html::img('@web/img/scholar-profile-example.png', ['class' => 'img-responsive', 'style' => 'max-height: 250px; object-fit: contain; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin: 0 auto 20px auto;', 'alt' => 'Researcher Profile Placeholder']) ?>
                                <h3 style="color: var(--main-color); margin-top: 0; font-weight: bold;">Researcher Profiles</h3>
                                <p style="color: #666; padding: 0 20px; font-size: 1.1em;">Create a comprehensive public profile that highlights your academic impact, tracks your career evolution, and showcases your most influential work.</p>
                            </div>
                            <!-- Feature 2: AI Tools -->
                            <div class="bip-carousel-item text-center">
                                <?= Html::img('@web/img/ai-summaries-example.png', ['class' => 'img-responsive', 'style' => 'max-height: 250px; object-fit: contain; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin: 0 auto 20px auto;', 'alt' => 'AI Features Placeholder']) ?>
                                <h3 style="color: var(--main-color); margin-top: 0; font-weight: bold;">AI-Powered Summaries</h3>
                                <p style="color: #666; padding: 0 20px; font-size: 1.1em;">Leverage our advanced AI tools to instantly summarize top search results and digest complex topics in a fraction of the time.</p>
                            </div>
                            <!-- Feature 3: Reading lists -->
                            <div class="bip-carousel-item text-center">
                                <?= Html::img('@web/img/list-example.png', ['class' => 'img-responsive', 'style' => 'max-height: 250px; object-fit: contain; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin: 0 auto 20px auto;', 'alt' => 'Reading Lists Placeholder']) ?>
                                <h3 style="color: var(--main-color); margin-top: 0; font-weight: bold;">Curated Reading Lists</h3>
                                <p style="color: #666; padding: 0 20px; font-size: 1.1em;">Organize your literature by saving papers to custom reading lists, making it easy to track references for your next big project.</p>
                            </div>
                        </div>

                        <div class="bip-dots" style="margin-top: 20px; text-align: center;">
                            <span class="dot active" data-slide="0"></span>
                            <span class="dot" data-slide="1"></span>
                            <span class="dot" data-slide="2"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top: 20px; text-align: center; display: flex; justify-content: center; gap: 15px; flex-wrap: wrap;">
                <a href="<?= Url::to(['/site/help', '#' => 'bip-account']) ?>" class="btn btn-default" style="border-radius: 6px; font-weight: bold; border-color: var(--main-color); color: var(--main-color); padding: 10px 20px; transition: all 0.3s ease;">
                    <i class="fa fa-info-circle"></i> Learn more about BIP! Services accounts
                </a>
                <a href="<?= Url::to(['/site/data-policy']) ?>" class="btn btn-default" style="border-radius: 6px; font-weight: bold; border-color: var(--main-color); color: var(--main-color); padding: 10px 20px; transition: all 0.3s ease;">
                    <i class="fa fa-shield"></i> BIP! Services data & privacy policy
                </a>
            </div>
        </div>

        <!-- RIGHT COLUMN: Forms -->
        <div class="col-md-5">
            <div class="panel panel-default" style="border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #eaeaea; background: #fff; overflow: visible;">

                <!-- LOGIN CONTAINER -->
                <div id="login-container" class="panel-body" style="padding: 40px 30px;<?= $showSignup ? ' display: none;' : '' ?>">
                    <h2 style="margin-top: 0; margin-bottom: 25px; color: #333; text-align: center; font-weight: bold;">Account Login</h2>

                    <?php $form = ActiveForm::begin([
                        'id' => 'login-form',
                        'action' => Url::to(['site/login']),
                        'options' => ['class' => 'form-vertical'],
                        'validateOnBlur' => false,
                        'fieldConfig' => [
                            'template' => "{label}\n{input}\n{error}",
                            'labelOptions' => ['style' => 'font-weight: 600; color: #555;'],
                        ],
                    ]); ?>

                    <?php if ($model->needsEmailVerification): ?>
                        <?php
                            $user = $model->getUser();
                            $resendEmail = $user ? $user->email : '';
                        ?>
                        <div class="alert alert-warning">
                            Please verify your email before logging in. Check your inbox for the confirmation link.
                            <?= Html::a('Resend verification email', ['site/resend-verification', 'email' => $resendEmail], [
                                'class' => 'main-green',
                                'style' => 'margin-left: 6px;',
                            ]) ?>
                        </div>
                    <?php else: ?>
                        <?= $form->errorSummary($model, ['class' => 'alert alert-danger']) ?>
                    <?php endif; ?>

                    <?= $form->field($model, 'username')->textInput([
                        'autofocus' => true,
                        'maxlength' => 30,
                        'class' => 'form-control search-box',
                        'style' => 'border-radius: 6px; padding: 10px; height: auto;',
                        'placeholder' => 'Username or Email',
                        'autocomplete' => 'username',
                    ]) ?>

                    <?= $form->field($model, 'password')->passwordInput([
                        'maxlength' => 50,
                        'class' => 'form-control search-box',
                        'style' => 'border-radius: 6px; padding: 10px; height: auto;',
                        'placeholder' => 'Password',
                        'autocomplete' => 'current-password',
                    ]) ?>

                    <div style="text-align: right; margin-top: -10px; margin-bottom: 15px;">
                        <a href="<?= Url::to(['site/requestreset']) ?>" class="main-green" style="font-size: 0.9em; font-weight: 600;">Forgot Password?</a>
                    </div>

                    <div style="margin-bottom: 25px; white-space: nowrap;">
                        <?= CustomBootstrapCheckboxList::widget(['name' => 'rememberMe', 'model' => $model, 'form' => $form, 'item_class' => 'checkbox checkbox-custom checkbox-inline']); ?>
                    </div>

                    <div class="form-group" style="margin-bottom: 25px;">
                        <?= Html::submitButton('Log In', ['class' => 'btn btn-custom-color btn-block', 'name' => 'login-button', 'style' => 'border-radius: 6px; font-weight: bold; font-size: 1.1em; padding: 12px;']) ?>
                    </div>

                    <div style="text-align: center; border-bottom: 1px solid #eee; padding-bottom: 25px; margin-bottom: 25px;">
                        <span style="color: #777;">Don't have an account?</span>
                        <a href="javascript:void(0);" onclick="document.getElementById('login-container').style.display='none'; document.getElementById('signup-container').style.display='block';" class="main-green" style="font-weight: bold; font-size: 1.1em;">Sign up</a>
                    </div>

                    <?php ActiveForm::end(); ?>

                    <div class="orcid-login" style="text-align: center;">
                        <p style="color: #777; margin-bottom: 15px; font-weight: 600;">Or login with</p>
                        <?= Html::a('ORCID <i class="fa-brands fa-orcid" style="color: #A6CE39;" title="Show profile on ORCID"></i>', ['site/orcid-login'], [
                            'class' => 'btn btn-default btn-block btn-balloon',
                            'style' => 'position: relative; border-radius: 6px; padding: 12px; font-weight: bold; border-color: #ddd; color: #555; background-color: #f9f9f9;',
                            'data-balloon' => 'Authenticate securely using your ORCID iD'
                        ]) ?>
                    </div>
                </div>

                <!-- SIGNUP CONTAINER -->
                <div id="signup-container" class="panel-body" style="padding: 40px 30px;<?= $showSignup ? '' : ' display: none;' ?>">
                    <h2 style="margin-top: 0; margin-bottom: 25px; color: #333; text-align: center; font-weight: bold;">Create Account</h2>

                    <?php if ($isOrcidSignup): ?>
                        <div class="alert alert-info" style="margin-bottom: 20px;">
                            Signing up with ORCID
                            <i class="fa-brands fa-orcid" style="color: #A6CE39;" aria-hidden="true"></i>
                            <code><?= Html::encode($auth_id) ?></code>
                        </div>
                    <?php endif; ?>

                    <?php $signupForm = ActiveForm::begin([
                        'id' => 'signup-form',
                        'action' => Url::to(['site/signup']),
                        'options' => ['class' => 'form-vertical'],
                        'validateOnBlur' => false,
                        'fieldConfig' => [
                            'template' => "{label}\n{input}\n{error}",
                            'labelOptions' => ['style' => 'font-weight: 600; color: #555;'],
                        ],
                    ]); ?>

                    <?= $signupForm->errorSummary($signupModel, ['class' => 'alert alert-danger']) ?>

                    <?= $signupForm->field($signupModel, 'username')->textInput([
                        'maxlength' => 30,
                        'class' => 'form-control search-box',
                        'style' => 'border-radius: 6px; padding: 10px; height: auto;',
                        'placeholder' => 'Username',
                        'autocomplete' => 'username',
                    ]) ?>
                    <?= $signupForm->field($signupModel, 'email')->textInput([
                        'type' => 'email',
                        'maxlength' => 50,
                        'class' => 'form-control search-box',
                        'style' => 'border-radius: 6px; padding: 10px; height: auto;',
                        'placeholder' => 'Email address',
                        'autocomplete' => 'email',
                    ]) ?>

                    <?php if (! $isOrcidSignup): ?>
                        <?= $signupForm->field($signupModel, 'password')->passwordInput([
                            'maxlength' => 50,
                            'class' => 'form-control search-box',
                            'style' => 'border-radius: 6px; padding: 10px; height: auto;',
                            'placeholder' => 'Password',
                            'autocomplete' => 'new-password',
                        ]) ?>
                        <?= $signupForm->field($signupModel, 'password_repeat')->passwordInput([
                            'maxlength' => 50,
                            'class' => 'form-control search-box',
                            'style' => 'border-radius: 6px; padding: 10px; height: auto;',
                            'placeholder' => 'Confirm password',
                            'autocomplete' => 'new-password',
                        ]) ?>
                    <?php else: ?>
                        <?= Html::activeHiddenInput($signupModel, 'auth_provider', ['value' => $auth_provider]) ?>
                        <?= Html::activeHiddenInput($signupModel, 'auth_id', ['value' => $auth_id]) ?>
                    <?php endif; ?>

                    <?= $signupForm->field($signupModel, 'captcha')->widget(\yii\captcha\Captcha::className(), [
                        'options' => ['class' => 'form-control', 'style' => 'border-radius: 6px; padding: 10px; height: auto;']
                    ]) ?>
                    <p style="font-size: 0.9em; color: #777; margin-top: -10px; margin-bottom: 20px;">Click on the captcha image to refresh it.</p>

                    <?php if ($isOrcidSignup): ?>
                        <div style="margin-bottom: 20px;">
                            <?= $signupForm->field($signupModel, 'create_scholar_profile')->checkbox([
                                'template' => "{input} {label}\n{error}",
                            ]) ?>
                        </div>
                    <?php endif; ?>

                    <p style="font-size: 0.9em; color: #777; margin-bottom: 20px;">
                        After signing up, we’ll send a confirmation link to your email. You must verify it before logging in.
                    </p>

                    <div class="form-group" style="margin-bottom: 25px;">
                        <?= Html::submitButton('Sign Up', ['class' => 'btn btn-custom-color btn-block', 'name' => 'signup-button', 'style' => 'border-radius: 6px; font-weight: bold; font-size: 1.1em; padding: 12px;']) ?>
                    </div>

                    <div style="text-align: center; font-size: 0.95em; color: #777; margin-bottom: 25px;">
                        You can review our Privacy and Personal Data Settings <a href="<?= Url::toRoute(['site/data-policy', '#' => 'personal_data_settings']) ?>" class="main-green">here</a>.
                    </div>

                    <div style="text-align: center; border-top: 1px solid #eee; padding-top: 25px;<?= $isOrcidSignup ? '' : ' border-bottom: 1px solid #eee; padding-bottom: 25px; margin-bottom: 25px;' ?>">
                        <span style="color: #777;">Already have an account?</span>
                        <a href="javascript:void(0);" onclick="document.getElementById('signup-container').style.display='none'; document.getElementById('login-container').style.display='block';" class="main-green" style="font-weight: bold; font-size: 1.1em;">Log In</a>
                    </div>

                    <?php ActiveForm::end(); ?>

                    <?php if (! $isOrcidSignup): ?>
                        <div class="orcid-login" style="text-align: center;">
                            <p style="color: #777; margin-bottom: 15px; font-weight: 600;">Or sign up with</p>
                            <?= Html::a('ORCID <i class="fa-brands fa-orcid" style="color: #A6CE39;" title="Sign up with ORCID"></i>', ['site/orcid-login'], [
                                'class' => 'btn btn-default btn-block btn-balloon',
                                'style' => 'position: relative; border-radius: 6px; padding: 12px; font-weight: bold; border-color: #ddd; color: #555; background-color: #f9f9f9;',
                                'data-balloon' => 'Create your account securely using your ORCID iD'
                            ]) ?>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>
