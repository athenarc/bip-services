<?php

/**
 * @var app\models\LogoVersion $logo
 * @var string $dateFormat
 */

use app\components\LogoWidget;
use yii\helpers\Html;

?>
<article class="logo-card">
    <div class="logo-card__preview"><?= LogoWidget::widget(['logo' => $logo]) ?></div>
    <h4 class="logo-card__name"><?= Html::encode($logo->name) ?></h4>
    <ul class="logo-card__periods">
        <?php foreach ($logo->getPastPeriods() as $period): ?>
            <li><?= Html::encode($period->getLabel($dateFormat)) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php if (! empty($logo->description)): ?>
        <p class="logo-card__description"><?= nl2br(Html::encode($logo->description)) ?></p>
    <?php endif; ?>
    <?php if (! empty($logo->creator)): ?>
        <p class="logo-card__creator"><?= Html::encode($logo->creator) ?></p>
    <?php endif; ?>
</article>
