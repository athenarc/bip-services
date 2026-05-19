<?php

use yii\helpers\Html;

/** @var array $member */
/** @var bool $showRole */
$showRole = $showRole ?? true;
?>

<div class="col-sm-6 col-md-4 team-member-col">
    <article class="team-member-card">
        <div class="team-member-card__avatar">
            <?= Html::img($member['imgUrl'], [
                'alt' => $member['name'],
                'class' => 'team-member-card__photo',
            ]) ?>
        </div>

        <div class="team-member-card__body">
            <h4 class="team-member-card__name"><?= Html::encode($member['name']) ?></h4>

            <?php if ($showRole && ! empty($member['role'])): ?>
                <?php
                    $roleParts = explode('&', $member['role']);
                    $primaryRole = trim($roleParts[0]);
                    $secondaryRole = isset($roleParts[1]) ? trim($roleParts[1]) : null;
                ?>
                <p class="team-member-card__role">
                    <?= Html::encode($primaryRole) ?>
                    <?php if ($secondaryRole): ?>
                        <span class="mobile-hidden-role"> & <?= Html::encode($secondaryRole) ?></span>
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <?= $this->render('_team_member_links', ['member' => $member]) ?>
        </div>
    </article>
</div>
