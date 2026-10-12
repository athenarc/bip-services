<?php

use yii\captcha\Captcha;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $returnUrl string */

$this->title = 'Confirm you are human';
?>
<div class="container" style="max-width:640px; margin-top:48px; margin-bottom:48px;">
    <h1><?= Html::encode($this->title) ?></h1>
    <p>
        You opened this page without a normal browser referrer (for example a direct link or bookmark).
        To protect the site from automated scrapers, please confirm you want to continue.
    </p>

    <?php if (Yii::$app->session->hasFlash('error')): ?>
        <p class="text-danger"><?= Html::encode(Yii::$app->session->getFlash('error')) ?></p>
    <?php endif; ?>

    <?= Html::beginForm(Url::to(['site/confirm-human']), 'post') ?>
        <?= Html::hiddenInput('returnUrl', $returnUrl) ?>
        <div class="form-group">
            <label for="captcha">Verification Code</label>
            <?= Captcha::widget([
                'name' => 'captcha',
                'captchaAction' => 'site/captcha',
                'options' => [
                    'class' => 'form-control',
                    'style' => 'border-radius: 6px; padding: 10px; height: auto;',
                    'id' => 'captcha',
                ],
            ]) ?>
            <p style="font-size: 0.9em; color: #777; margin-top: 8px;">
                Click on the captcha image to refresh it.
            </p>
        </div>
        <?= Html::submitButton('Continue to BIP', [
            'class' => 'btn btn-custom-color btn-lg',
        ]) ?>
    <?= Html::endForm() ?>

    <p class="text-muted" style="margin-top:16px; font-size:13px;">
        After you continue, this check will not appear again for about a day in this browser.
    </p>
</div>
