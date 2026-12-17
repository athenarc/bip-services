<?php

/**
 * Template editor: elements (drag to order, saved on drop), settings and profile feedback
 * on one page. New templates only show the settings form until they are saved.
 *
 * @var yii\web\View $this
 * @var string $section
 * @var app\models\Templates $templateModel
 * @var app\models\ProfileTemplateCategories[] $templateCategories
 * @var app\models\Elements[] $elements
 * @var array<int, int> $elementUsers element id => number of profiles that filled it in
 * @var app\models\ProfileTemplateFeedback[] $templateFeedback
 * @var string|null $templateUrl Preview on Scholar
 * @var bool $canEditTemplate
 * @var bool $canManageTemplateFeedback
 * @var bool $canApproveTemplate
 * @var bool $canRequestTemplateApproval
 * @var array $backUrl
 */

use app\models\Elements;
use app\models\ProfileTemplateFeedback;
use kartik\select2\Select2;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;

$isNew = $templateModel->isNewRecord;
$category = $templateModel->profileTemplateCategory;
$typeLabels = Elements::typeLabels();
$pendingFeedback = count(array_filter($templateFeedback, static fn ($f) => $f->status === ProfileTemplateFeedback::STATUS_PENDING));
// Open Settings for new templates and after a failed save; Elements otherwise.
$defaultTab = ($isNew || $templateModel->hasErrors()) ? 'settings' : 'elements';
$tabClass = static fn (string $tab): string => $tab === $defaultTab ? 'active' : '';

$this->title = 'BIP! Services - Admin - ' . ($isNew ? 'New template' : $templateModel->name);

$this->registerCssFile('@web/css/admin-scholar.css', ['depends' => [\app\assets\AppAsset::class]]);
$this->registerJsFile('@web/js/third-party/tinymce_8.5.1/tinymce.min.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);
$this->registerJsFile('@web/js/tinymceAdminPanel.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);
$this->registerJsFile('@web/js/third-party/sortablejs/Sortable.min.js', ['position' => View::POS_END]);
$this->registerJsFile('@web/js/admin-sortable.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::class]]);
$this->registerJsFile('@web/js/admin-template-editor.js', ['position' => View::POS_END, 'depends' => [\yii\bootstrap\BootstrapPluginAsset::class]]);
?>

<?= $this->render('../_admin_nav_tabs', ['section' => $section]) ?>

<div id="admin-template-editor" data-default-tab="<?= $defaultTab ?>">
    <div class="admin-page-header">
        <div>
            <ol class="admin-breadcrumb">
                <li><?= Html::a('Profile templates', ['profiles']) ?></li>
                <?php if ($category !== null && $backUrl !== ['profiles']): ?>
                    <li><?= Html::a(Html::encode($category->name), $backUrl) ?></li>
                <?php endif; ?>
            </ol>
            <h2 class="admin-page-title">
                <?= $isNew ? 'New template' : Html::encode($templateModel->getOldAttribute('name')) ?>
                <?php if (! $isNew): ?>
                    <?= $this->render('_template_status_chip', ['model' => $templateModel]) ?>
                <?php endif; ?>
            </h2>
        </div>
        <?php if (! $isNew): ?>
            <div class="admin-page-actions">
                <?php if ($templateUrl !== null): ?>
                    <?= Html::a('<i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Preview on Scholar', $templateUrl, [
                        'class' => 'btn btn-default btn-sm',
                        'target' => '_blank',
                        'rel' => 'noopener',
                    ]) ?>
                    <?= Html::a(
                        '<i class="fa-solid fa-table-columns" aria-hidden="true"></i> View definition',
                        ['scholar/template/' . $templateModel->url_name],
                        [
                            'class' => 'btn btn-default btn-sm',
                            'target' => '_blank',
                            'rel' => 'noopener',
                        ]
                    ) ?>
                <?php endif; ?>
                <?php if ($canEditTemplate): ?>
                    <span class="dropdown">
                        <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="More actions" aria-label="More actions">
                            <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-right">
                            <li>
                                <?= Html::a('<i class="fa-solid fa-trash-can" aria-hidden="true"></i> Delete template', ['delete-template', 'id' => $templateModel->id], [
                                    'class' => 'text-danger',
                                    'data' => [
                                        'confirm' => 'Delete this template and all its elements?',
                                        'method' => 'post',
                                    ],
                                ]) ?>
                            </li>
                        </ul>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php foreach (['success', 'danger'] as $flashType): ?>
        <?php if (Yii::$app->session->hasFlash($flashType)): ?>
            <div class="alert alert-<?= $flashType ?>"><?= Html::encode(Yii::$app->session->getFlash($flashType)) ?></div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if (! $isNew): ?>
        <?= $this->render('_template_approval_banner', [
            'templateModel' => $templateModel,
            'canEditTemplate' => $canEditTemplate,
            'canApproveTemplate' => $canApproveTemplate,
            'canRequestTemplateApproval' => $canRequestTemplateApproval,
        ]) ?>

        <ul class="nav nav-tabs green-nav-tabs admin-editor-tabs" role="tablist">
            <li role="presentation" class="<?= $tabClass('elements') ?>">
                <a href="#elements" aria-controls="elements" role="tab" data-toggle="tab">
                    Elements <span class="badge"><?= count($elements) ?></span>
                </a>
            </li>
            <li role="presentation" class="<?= $tabClass('settings') ?>">
                <a href="#settings" aria-controls="settings" role="tab" data-toggle="tab">Settings</a>
            </li>
            <li role="presentation" class="<?= $tabClass('feedback') ?>">
                <a href="#feedback" aria-controls="feedback" role="tab" data-toggle="tab">
                    Feedback
                    <?php if ($pendingFeedback > 0): ?>
                        <span class="badge is-warning" title="Pending feedback"><?= (int) $pendingFeedback ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    <?php endif; ?>

    <div class="tab-content">
        <?php if (! $isNew): ?>
            <!-- Elements -->
            <div role="tabpanel" class="tab-pane <?= $tabClass('elements') ?>" id="elements">
                <div class="admin-page-header admin-list-header">
                    <p class="admin-page-subtitle">
                        <?php if ($canEditTemplate && count($elements) > 1): ?>
                            <i class="fa fa-bars" aria-hidden="true"></i>
                            Drag elements to change their order on the profile. Changes are saved right away.
                        <?php else: ?>
                            The elements appear on the profile in this order.
                        <?php endif; ?>
                    </p>
                    <?php if ($canEditTemplate): ?>
                        <?= Html::a('<i class="fa-solid fa-plus" aria-hidden="true"></i> Add element', ['create-element', 'template_id' => $templateModel->id], ['class' => 'btn btn-success btn-sm']) ?>
                    <?php endif; ?>
                </div>

                <?php if (empty($elements)): ?>
                    <div class="admin-empty">
                        <i class="fa-solid fa-cubes" aria-hidden="true"></i>
                        This template has no elements yet.
                        <?php if ($canEditTemplate): ?>
                            <br><?= Html::a('Add the first element', ['create-element', 'template_id' => $templateModel->id], ['class' => 'main-green']) ?>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <ul class="admin-card-list" id="admin-element-list"
                        <?php if ($canEditTemplate): ?>
                            data-admin-sortable
                            data-sort-url="<?= Url::to(['reorder-elements', 'template_id' => $templateModel->id]) ?>"
                        <?php endif; ?>>
                        <?php foreach ($elements as $position => $element): ?>
                            <?php
                            $type = $typeLabels[$element->type] ?? ['label' => $element->type, 'icon' => 'fa-cube'];
                            $users = $elementUsers[(int) $element->id] ?? null;
                            $elementUrl = ['update-element', 'id' => $element->id, 'template_id' => $templateModel->id];
                            $firstFacetRow = $element->type === 'Facets' ? ($element->elementFacets[0] ?? null) : null;
                            $inSidebar = $firstFacetRow !== null && $firstFacetRow->hasAttribute('placement')
                                && $firstFacetRow->placement === \app\models\ElementFacets::PLACEMENT_SIDEBAR;
                            ?>
                            <li class="admin-card" data-id="<?= (int) $element->id ?>">
                                <?php if ($canEditTemplate): ?>
                                    <span class="admin-drag-handle" title="Drag to reorder">
                                        <i class="fa fa-bars" aria-hidden="true"></i>
                                    </span>
                                <?php endif; ?>
                                <span class="admin-position"><?= $position + 1 ?></span>
                                <span class="admin-type-icon" title="<?= Html::encode($type['label']) ?>">
                                    <i class="fa-solid <?= Html::encode($type['icon']) ?>" aria-hidden="true"></i>
                                </span>
                                <div class="admin-card-main">
                                    <h3 class="admin-card-title"><?= Html::a(Html::encode($element->name), $elementUrl) ?></h3>
                                    <div class="admin-card-meta">
                                        <span><?= Html::encode($type['label']) ?></span>
                                        <?php if ($inSidebar): ?>
                                            <span class="admin-chip" title="Shown as a filters panel in the profile sidebar"><i class="fa-solid fa-table-columns" aria-hidden="true"></i> Sidebar</span>
                                        <?php endif; ?>
                                        <?php if ($users !== null): ?>
                                            <span title="Profiles that filled in this element"><i class="fa-solid fa-users" aria-hidden="true"></i><?= $users === 1 ? '1 profile' : $users . ' profiles' ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="admin-card-actions">
                                    <?= Html::a(
                                        $canEditTemplate ? '<i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit' : '<i class="fa-solid fa-eye" aria-hidden="true"></i> Open',
                                        $elementUrl,
                                        ['class' => 'btn btn-default btn-sm']
                                    ) ?>
                                    <?php if ($canEditTemplate): ?>
                                        <?= Html::a('<i class="fa-solid fa-trash-can" aria-hidden="true"></i>', ['delete-element', 'id' => $element->id, 'template_id' => $templateModel->id], [
                                            'class' => 'btn btn-default btn-sm text-danger',
                                            'title' => 'Delete element',
                                            'aria-label' => 'Delete element',
                                            'data' => [
                                                'confirm' => 'Delete the element "' . $element->name . '"?' . ($users ? ' Content that ' . $users . ' profile(s) entered in it will be lost.' : ''),
                                                'method' => 'post',
                                            ],
                                        ]) ?>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Settings -->
        <div role="tabpanel" class="tab-pane <?= $tabClass('settings') ?>" id="settings">
            <?php if (! $canEditTemplate): ?>
                <div class="admin-readonly-note">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i>
                    You can view this template, but not change it.
                </div>
            <?php endif; ?>
            <div class="admin-section-card">
                <?php $templateForm = ActiveForm::begin(['id' => 'template-settings-form']); ?>
                    <fieldset class="admin-readonly" <?= $canEditTemplate ? '' : 'disabled' ?>>
                        <div class="row">
                            <div class="col-sm-6">
                                <?= $templateForm->field($templateModel, 'name')->textInput(['maxlength' => true, 'autofocus' => $isNew]) ?>
                            </div>
                            <div class="col-sm-6">
                                <?= $templateForm->field($templateModel, 'url_name')
                                    ->textInput(['maxlength' => true])
                                    ->label('URL name')
                                    ->hint('Used in profile links, e.g. /scholar/profile/&lt;ORCiD&gt;/<strong>' . Html::encode($templateModel->url_name ?: 'url_name') . '</strong>') ?>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-6">
                                <?= $templateForm->field($templateModel, 'profile_template_category_id')
                                    ->dropDownList(ArrayHelper::map($templateCategories, 'id', 'name'), ['prompt' => 'Select category…'])
                                    ->label('Category') ?>
                            </div>
                            <div class="col-sm-6">
                                <?= $templateForm->field($templateModel, 'language')->widget(Select2::class, [
                                    'data' => Yii::$app->params['languages'],
                                    'language' => 'en',
                                    'options' => ['placeholder' => 'Select language…'],
                                    'pluginOptions' => ['allowClear' => false],
                                ]) ?>
                            </div>
                        </div>
                        <?= $templateForm->field($templateModel, 'description')->textarea(['rows' => 6, 'class' => 'rich_text_area_admin']) ?>
                    </fieldset>
                    <?php if ($canEditTemplate): ?>
                        <div class="admin-save-bar">
                            <?= Html::a('Cancel', $isNew ? $backUrl : ['update-template', 'id' => $templateModel->id], ['class' => 'btn btn-default btn-sm']) ?>
                            <?= Html::submitButton(
                                '<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> ' . ($isNew ? 'Create template' : 'Save settings'),
                                ['class' => 'btn btn-success btn-sm']
                            ) ?>
                        </div>
                    <?php endif; ?>
                <?php ActiveForm::end(); ?>
            </div>
        </div>

        <?php if (! $isNew): ?>
            <!-- Feedback -->
            <div role="tabpanel" class="tab-pane <?= $tabClass('feedback') ?>" id="feedback">
                <?php if (empty($templateFeedback)): ?>
                    <div class="admin-empty">
                        <i class="fa-regular fa-comments" aria-hidden="true"></i>
                        No feedback has been submitted for this template yet.
                    </div>
                <?php else: ?>
                    <ul class="admin-card-list">
                        <?php foreach ($templateFeedback as $feedback): ?>
                            <?php
                            $statusClass = [
                                ProfileTemplateFeedback::STATUS_PENDING => 'is-pending',
                                ProfileTemplateFeedback::STATUS_RESOLVED => 'is-listed',
                                ProfileTemplateFeedback::STATUS_DENIED => 'is-unlisted',
                            ][$feedback->status] ?? '';
                            ?>
                            <li class="admin-card">
                                <div class="admin-card-main">
                                    <div class="admin-card-title admin-card-title-sm">
                                        <span class="admin-chip <?= $statusClass ?>"><?= Html::encode(ucfirst($feedback->status)) ?></span>
                                        <span><?= Html::encode($feedback->reporter->email ?? ('User #' . $feedback->reporter_user_id)) ?></span>
                                    </div>
                                    <div class="admin-card-meta">
                                        <span><i class="fa-regular fa-clock" aria-hidden="true"></i><?= Html::encode($feedback->created_at) ?></span>
                                        <span>
                                            <i class="fa-brands fa-orcid" aria-hidden="true"></i>
                                            <?= Html::a(Html::encode($feedback->profile_orcid), Url::to(['scholar/profile/' . $feedback->profile_orcid . '/' . $templateModel->url_name]), ['target' => '_blank', 'rel' => 'noopener']) ?>
                                        </span>
                                    </div>
                                    <p class="admin-feedback-message"><?= Html::encode($feedback->message) ?></p>

                                    <?php if ($feedback->status !== ProfileTemplateFeedback::STATUS_PENDING): ?>
                                        <div class="admin-feedback-note">
                                            <?= Html::encode($feedback->resolved_at ? 'Answered ' . $feedback->resolved_at : 'Answered') ?>
                                            <?php if ($feedback->resolver): ?>
                                                by <?= Html::encode($feedback->resolver->email) ?>
                                            <?php endif; ?>
                                            <?php if (! empty($feedback->admin_note)): ?>
                                                <br><strong>Note:</strong> <?= nl2br(Html::encode($feedback->admin_note)) ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php elseif ($canManageTemplateFeedback): ?>
                                        <form class="admin-feedback-form" method="post" action="<?= Url::to(['update-template-feedback-status', 'id' => $feedback->id, 'template_id' => $templateModel->id]) ?>">
                                            <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->getCsrfToken()) ?>
                                            <textarea class="form-control" name="admin_note" rows="2" maxlength="1000" placeholder="Optional note"></textarea>
                                            <button class="btn btn-success btn-sm" type="submit" name="status" value="<?= ProfileTemplateFeedback::STATUS_RESOLVED ?>">
                                                <i class="fa-solid fa-check" aria-hidden="true"></i> Resolve
                                            </button>
                                            <button class="btn btn-default btn-sm" type="submit" name="status" value="<?= ProfileTemplateFeedback::STATUS_DENIED ?>">Deny</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <?php if ($canManageTemplateFeedback && $feedback->status !== ProfileTemplateFeedback::STATUS_PENDING): ?>
                                    <div class="admin-card-actions">
                                        <?= Html::a('<i class="fa-solid fa-trash-can" aria-hidden="true"></i>', ['delete-template-feedback', 'id' => $feedback->id, 'template_id' => $templateModel->id], [
                                            'class' => 'btn btn-default btn-sm text-danger',
                                            'title' => 'Delete this answered feedback',
                                            'aria-label' => 'Delete this answered feedback',
                                            'data' => [
                                                'confirm' => 'Remove this answered feedback record from the database?',
                                                'method' => 'post',
                                            ],
                                        ]) ?>
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
