<?php

/**
 * Admin > Logos: main logo versions and special editions.
 *
 * @var yii\web\View $this
 * @var array<string, app\models\LogoVersion[]> $logosByType
 */

use app\components\LogoWidget;
use app\models\LogoVersion;
use yii\helpers\Html;

$this->title = 'BIP! Services - Admin - Logos';
$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/identity.css', ['depends' => [\app\assets\AppAsset::class]]);

$sections = [
    LogoVersion::TYPE_SPECIAL => [
        'title' => 'Special editions',
        'subtitle' => 'Anniversaries, Christmas etc. While one is active, it replaces the main logo.',
        'button' => 'New special edition',
    ],
    LogoVersion::TYPE_MAIN => [
        'title' => 'Main logo',
        'subtitle' => 'The evolution of the BIP! logo. The active version is displayed when there is no special edition.',
        'button' => 'New main logo version',
    ],
];
?>
<div id="admin-logos">
    <?= $this->render('_logo_flashes') ?>

    <?php foreach ($sections as $type => $section): ?>
        <div class="admin-page-header">
            <div>
                <h2 class="admin-page-title"><?= Html::encode($section['title']) ?></h2>
                <p class="admin-page-subtitle"><?= Html::encode($section['subtitle']) ?></p>
            </div>
            <div class="admin-page-actions">
                <?= Html::a('<i class="fa-solid fa-plus" aria-hidden="true"></i> ' . Html::encode($section['button']), ['admin-logos/create', 'type' => $type], ['class' => 'btn btn-success btn-sm']) ?>
            </div>
        </div>

        <?php if (empty($logosByType[$type])): ?>
            <div class="admin-empty">Nothing uploaded yet.</div>
        <?php endif; ?>

        <div class="logo-grid">
            <?php foreach ($logosByType[$type] as $logo): ?>
                <?php $isCurrent = $logo->getCurrentPeriod() !== null; ?>
                <article class="logo-card<?= $isCurrent ? ' logo-card--current' : '' ?>">
                    <div class="logo-card__preview"><?= LogoWidget::widget(['logo' => $logo]) ?></div>
                    <h3 class="logo-card__name">
                        <?= Html::a(Html::encode($logo->name), ['admin-logos/edit', 'id' => $logo->id], ['class' => 'main-green']) ?>
                    </h3>
                    <p class="logo-card__meta">
                        <?php if ($isCurrent): ?>
                            <span class="label label-success">Active</span>
                        <?php endif; ?>
                        <?php if (! $logo->is_public): ?>
                            <span class="label label-default">Hidden</span>
                        <?php endif; ?>
                    </p>
                    <ul class="logo-card__periods">
                        <?php foreach ($logo->periods as $period): ?>
                            <li>
                                <?= $period->isScheduled() ? 'Scheduled:' : '' ?>
                                <?= Html::encode(date('j M Y', strtotime($period->starts_at))) ?> –
                                <?= $period->ends_at === null ? 'no end date' : Html::encode(date('j M Y', strtotime($period->ends_at))) ?>
                                <?= $period->is_approximate ? '(approx.)' : '' ?>
                            </li>
                        <?php endforeach; ?>
                        <?php if ($logo->periods === []): ?>
                            <li>Never displayed</li>
                        <?php endif; ?>
                    </ul>
                    <?php if (! empty($logo->creator)): ?>
                        <p class="logo-card__creator"><?= Html::encode($logo->creator) ?></p>
                    <?php endif; ?>
                    <div class="logo-card__actions">
                        <?php if (! $isCurrent): ?>
                            <?= Html::a('Activate', ['admin-logos/activate', 'id' => $logo->id], [
                                'class' => 'btn btn-success btn-xs',
                                'data' => ['method' => 'post', 'confirm' => 'Display this logo on the whole website from now on?'],
                            ]) ?>
                        <?php elseif ($type === LogoVersion::TYPE_SPECIAL): ?>
                            <?= Html::a('Stop', ['admin-logos/deactivate', 'id' => $logo->id], [
                                'class' => 'btn btn-default btn-xs',
                                'data' => ['method' => 'post', 'confirm' => 'Stop displaying this logo and return to the main one?'],
                            ]) ?>
                        <?php endif; ?>
                        <?= Html::a('Preview', ['site/home', 'logo_preview' => $logo->id], ['class' => 'btn btn-default btn-xs', 'target' => '_blank']) ?>
                        <?= Html::a('Edit', ['admin-logos/edit', 'id' => $logo->id], ['class' => 'btn btn-default btn-xs']) ?>
                        <?= Html::a('Download', ['admin-logos/download', 'id' => $logo->id], ['class' => 'btn btn-default btn-xs']) ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
