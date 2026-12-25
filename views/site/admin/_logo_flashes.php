<?php

use yii\helpers\Html;

?>
<?php foreach (['success', 'danger'] as $type): ?>
    <?php if (Yii::$app->session->hasFlash($type)): ?>
        <div class="alert alert-<?= $type ?>"><?= Html::encode(Yii::$app->session->getFlash($type)) ?></div>
    <?php endif; ?>
<?php endforeach; ?>
