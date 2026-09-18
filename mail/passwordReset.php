<?php

/*
 * Simple password reset message with link
 *
 * @author Hlias
 */
use yii\helpers\Html;
use yii\helpers\Url;

?>

<p class="text-info">
    Dear <?= $username ?>, we have received a password reset request from your account@BIP!
</p>
<p class="text-info">
    To reset your password, please visit the <?= Html::a('following link', Url::toRoute(['site/passreset', 'token' => $token], true), ['data-method' => 'post']) ?>
</p>


