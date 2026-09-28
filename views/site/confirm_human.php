<?php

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

    <?= Html::beginForm(Url::to(['site/confirm-human']), 'post') ?>
        <?= Html::hiddenInput('returnUrl', $returnUrl) ?>
        <?= Html::submitButton('Continue to BIP', [
            'class' => 'btn btn-custom-color btn-lg',
        ]) ?>
    <?= Html::endForm() ?>

    <p class="text-muted" style="margin-top:16px; font-size:13px;">
        After you continue, this check will not appear again for a while in this browser.
    </p>
</div>
