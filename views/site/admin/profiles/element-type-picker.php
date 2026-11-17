<?php

/**
 * First step of "Add element": choose the element type.
 *
 * @var yii\web\View $this
 * @var string $section
 * @var app\models\Templates $templateModel
 */

use app\models\Elements;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'BIP! Services - Admin - Add element';
$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
$templateUrl = ['update-template', 'id' => $templateModel->id, '#' => 'elements'];
?>

<?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

<?php if (Yii::$app->session->hasFlash('success')): ?>
    <div class="alert alert-success"><?= Html::encode(Yii::$app->session->getFlash('success')) ?></div>
<?php endif; ?>

<div class="admin-page-header">
    <div>
        <ol class="admin-breadcrumb">
            <li><?= Html::a('Profile templates', ['profiles']) ?></li>
            <li><?= Html::a(Html::encode($templateModel->name), $templateUrl) ?></li>
        </ol>
        <h2 class="admin-page-title">Add element</h2>
        <p class="admin-page-subtitle">Choose what kind of element to add. It is added at the end of the template; you can drag it into place afterwards.</p>
    </div>
    <div class="admin-page-actions">
        <?= Html::a('Cancel', $templateUrl, ['class' => 'btn btn-default btn-sm']) ?>
    </div>
</div>

<div class="admin-type-grid">
    <?php foreach (Elements::typeLabels() as $type => $info): ?>
        <a class="admin-type-card" href="<?= Url::to(['create-element', 'template_id' => $templateModel->id, 'type' => $type]) ?>">
            <span class="admin-type-icon"><i class="fa-solid <?= Html::encode($info['icon']) ?>" aria-hidden="true"></i></span>
            <span>
                <strong><?= Html::encode($info['label']) ?></strong>
                <span class="admin-type-card-desc"><?= Html::encode($info['description']) ?></span>
            </span>
        </a>
    <?php endforeach; ?>
</div>
