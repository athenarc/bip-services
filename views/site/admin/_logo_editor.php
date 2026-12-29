<?php

/**
 * Admin > Logos editor (create / update).
 *
 * @var yii\web\View $this
 * @var app\models\LogoVersion $logo
 * @var app\models\LogoVersionPeriod $period New period, to be added
 */

use app\components\LogoWidget;
use app\models\LogoVersion;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title = 'BIP! Services - Admin - Logos';
$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/identity.css', ['depends' => [\app\assets\AppAsset::class]]);

$isNew = $logo->isNewRecord;
$typeLabel = LogoVersion::typeLabels()[$logo->type];
$toInput = static function (?string $date): string {
    return empty($date) ? '' : str_replace(' ', 'T', substr($date, 0, 16));
};
?>
<div id="admin-logo-editor">
    <?= $this->render('_logo_flashes') ?>

    <ol class="breadcrumb breadcrumb-admin">
        <li><?= Html::a('Logos', ['admin-logos/index']) ?></li>
        <li class="active"><?= Html::encode($isNew ? 'New: ' . $typeLabel : $logo->getOldAttribute('name')) ?></li>
    </ol>

    <div class="row">
        <div class="col-md-7">
            <div class="panel panel-default">
                <div class="panel-heading"><?= Html::encode($typeLabel) ?></div>
                <div class="panel-body">
                    <?php $form = ActiveForm::begin(['id' => 'logo-form', 'options' => ['enctype' => 'multipart/form-data']]); ?>
                    <?= $form->field($logo, 'file')->fileInput(['accept' => '.svg,.png,.jpg,.jpeg,.webp']) ?>
                    <?= $form->field($logo, 'name')->textInput(['maxlength' => true]) ?>
                    <?= $form->field($logo, 'description')->textarea(['rows' => 3]) ?>
                    <?= $form->field($logo, 'creator')->textarea(['rows' => 2]) ?>
                    <?= $form->field($logo, 'tooltip')->textInput(['maxlength' => true]) ?>
                    <?= $form->field($logo, 'link_url')->textInput(['maxlength' => true]) ?>
                    <?= $form->field($logo, 'is_public')->checkbox() ?>
                    <?php if ($isNew): ?>
                        <p class="grey-text">
                            Leave the dates empty to upload the logo without displaying it.
                            Use past dates to add an older logo to the history.
                        </p>
                        <?= $form->field($period, 'starts_at')->input('datetime-local', ['value' => $toInput($period->starts_at)]) ?>
                        <?= $form->field($period, 'ends_at')->input('datetime-local', ['value' => $toInput($period->ends_at)]) ?>
                        <?= $form->field($period, 'is_approximate')->checkbox() ?>
                    <?php endif; ?>
                    <?= Html::submitButton($isNew ? 'Upload' : 'Save', ['class' => 'btn btn-sm btn-custom-color']) ?>
                    <?php ActiveForm::end(); ?>
                </div>
            </div>
        </div>

        <?php if (! $isNew): ?>
            <div class="col-md-5">
                <div class="panel panel-default">
                    <div class="panel-heading">Preview</div>
                    <div class="panel-body text-center">
                        <?= LogoWidget::widget(['logo' => $logo]) ?>
                        <div class="logo-card__actions">
                            <?= Html::a('Preview on the website', ['site/home', 'logo_preview' => $logo->id], ['class' => 'btn btn-default btn-xs', 'target' => '_blank']) ?>
                            <?= Html::a('Download', ['admin-logos/download', 'id' => $logo->id], ['class' => 'btn btn-default btn-xs']) ?>
                            <?= Html::a('Delete', ['admin-logos/delete', 'id' => $logo->id], [
                                'class' => 'btn btn-danger btn-xs',
                                'data' => ['method' => 'post', 'confirm' => 'Delete this logo and its history?'],
                            ]) ?>
                        </div>
                    </div>
                </div>

                <div class="panel panel-default">
                    <div class="panel-heading">Displayed periods</div>
                    <div class="panel-body">
                        <p class="grey-text">
                            Recorded automatically when activating a logo. Add a future period to schedule it, or correct past ones.
                            An empty end means until another one starts.
                        </p>
                        <?php foreach (array_merge($logo->periods, [$period]) as $item): ?>
                            <?= Html::beginForm(['admin-logos/save-period', 'id' => $logo->id, 'period_id' => $item->id], 'post', ['class' => 'logo-period-form']) ?>
                            <?= Html::activeInput('datetime-local', $item, 'starts_at', [
                                'id' => null,
                                'value' => $toInput($item->starts_at),
                                'class' => 'form-control input-sm',
                                'aria-label' => 'Displayed from',
                                'required' => true,
                            ]) ?>
                            <?= Html::activeInput('datetime-local', $item, 'ends_at', [
                                'id' => null,
                                'value' => $toInput($item->ends_at),
                                'class' => 'form-control input-sm',
                                'aria-label' => 'Displayed until',
                            ]) ?>
                            <?= Html::activeCheckbox($item, 'is_approximate', ['id' => null, 'label' => 'Approximate']) ?>
                            <?= Html::submitButton($item->isNewRecord ? 'Add' : 'Save', ['class' => 'btn btn-default btn-sm']) ?>
                            <?php if (! $item->isNewRecord): ?>
                                <?= Html::a('<i class="fa-solid fa-trash" aria-hidden="true"></i>', ['admin-logos/delete-period', 'id' => $logo->id, 'period_id' => $item->id], [
                                    'class' => 'grey-link',
                                    'aria-label' => 'Delete period',
                                    'data' => ['method' => 'post', 'confirm' => 'Delete this period?'],
                                ]) ?>
                            <?php endif; ?>
                            <?= Html::endForm() ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
