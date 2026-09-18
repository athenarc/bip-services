<?php

use yii\helpers\Html;
use yii\helpers\Url;

?>

<p class="text-info">
    Dear <?= Html::encode($username) ?>, welcome to BIP! Services.
</p>
<p class="text-info">
    Please confirm your email address by visiting the <?= Html::a('following link', Url::toRoute(['site/verify-email', 'token' => $token], true)) ?>.
</p>
<p class="text-info">
    This link expires in 24 hours. If you did not create an account, you can ignore this message.
</p>
