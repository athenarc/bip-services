<?php

/* @var $this yii\web\View */

use app\models\User;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

$this->title = 'BIP! Services - Settings';
$this->registerJsFile('@web/js/profile_visibility.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerJsFile('@web/js/settings.js', ['position' => View::POS_END, 'depends' => [\yii\web\JqueryAsset::className()]]);
$this->registerCssFile('@web/css/on-off-my-switch.css');
$this->registerJsFile('@web/js/settings.js', ['depends' => [\yii\web\JqueryAsset::class]]);
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 col-md-offset-2 col-sm-10 col-sm-offset-1 col-xs-12">
            <div class="help-text-left">
                <h2>Settings</h2>
                <hr>
                <h3>Finder</h3>
                <div class="list-group list-group-shadow">
                    <div class="list-group-item">
                        <div class="flex-wrap items-center justify-between">
                            <div>
                                <span class="grey-text"><b>Result ranking</b></span>
                                <div class="text-muted-settings">Choose how Finder orders results when you search with keywords.</div>
                            </div>
                            <div>
                                <?= Html::dropDownList(
                                    'keyword_relevance',
                                    (int) ($user->keyword_relevance ?? User::KEYWORD_RELEVANCE_COMBINED),
                                    User::keywordRelevanceModes(),
                                    [
                                        'id' => 'keyword-relevance-select',
                                        'class' => 'form-control',
                                        'style' => 'min-width: 220px;',
                                        'onchange' => "updateSettingSelect(this, 'keyword_relevance', '" . Url::to(['/user/update-setting']) . "')",
                                    ]
                                ) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <h3>Scholar</h3>
                    <div class="list-group list-group-shadow">
                        <?php if ($has_profile == false): ?>
                                <div class="list-group-item">
                                    <div>Your BIP! Scholar profile is not currently linked to ORCiD.</div>
                                    <div>Please, navigate to <a class='green-bip' href='<?= Url::to(['scholar/index']) ?>'>BIP! Scholar</a>, link your profile with your ORCiD, and start using our service.</div>
                                </div>
                        <?php else: ?>
                            <div class="list-group-item">
                                <div class="flex-wrap items-center justify-between">
                                    <div>
                                        <span class="grey-text"><b>Profile visibility</b></span>
                                        <span id = "profile-visibility-text" class="badge badge-outline badge-success"><?= ($user->researcher->is_public) ? 'Public' : 'Private' ?></span>
                                        <div class="text-muted-settings">Toggle the visibility of your Scholar profile.</div>
                                    </div>
                                    <div class="my-switch">
                                        <input type="checkbox" id="settings-public-switch" class="my-switch-input" <?= ($user->researcher->is_public) ? 'checked' : '' ?> >
                                        <label for="settings-public-switch" class="my-switch-slider"></label>
                                    </div>
                                </div>
                            </div>

                            <div class="list-group-item">
                                <div class="flex-wrap items-center justify-between">
                                    <div>
                                    <div class="grey-text"><b>Unlink your profile</b></div>
                                        <div class="text-muted-settings">Unlink your Scholar profile from ORCiD.</div>
                                    </div>
                                    <?= Html::a('<i class="fa fa-unlink" aria-hidden="true"></i>', ['site/settings', 'unlink_profile' => true], ['id' => 'settings-unlink-switch', 'class' => 'btn btn-sm btn-default']) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <h3>Privacy</h3>
                <div class="list-group list-group-shadow">
                    <div class="list-group-item">
                        <div class="flex-wrap items-center justify-between">
                            <div>
                            <div class="grey-text"><b>Manage your privacy settings</b></div>
                                <div class="text-muted-settings">Opt in or out from Matomo and/or Google Analytics.</div>
                            </div>
                            <?= Html::a('<i class="fa fa-lg fa-external-link-square"></i>', ['site/privacy-settings'], ['class' => 'main-green']) ?>
                        </div>
                    </div>
                    <div class="list-group-item">
                        <div class="flex-wrap items-center justify-between">
                            <div>
                            <div class="grey-text"><b>Review our Privacy and Cookie Policy</b></div>
                                <div class="text-muted-settings">Review our policy for the information that we collect.</div>
                            </div>
                            <?= Html::a('<i class="fa fa-lg fa-external-link-square"></i>', ['site/data-policy'], ['class' => 'main-green']) ?>
                        </div>
                    </div>
                </div>
                <h3>Account</h3>
                <div class="list-group list-group-shadow">
                    <div class="list-group-item">
                        <div class="flex-wrap items-center justify-between">
                            <div>
                                <span class="grey-text"><b>AI assistant</b></span>
                                <div class="text-muted-settings">Enable AI assistance to explore smarter and more adaptive features.</div>
                            </div>
                            <div class="my-switch">
                                <input
                                    id="ai-features-toggle"
                                    type="checkbox"
                                    class="my-switch-input"
                                    <?= ($user->ai_features) ? 'checked' : '' ?>
                                    onchange="confirmAiAssistantToggle(this, '<?= Url::to(['/user/update-setting']) ?>')"
                                >
                                <label for="ai-features-toggle" class="my-switch-slider"></label>
                            </div>
                        </div>
                        <div id="ai-model-chooser" class="ai-model-chooser"<?= $user->ai_features ? '' : ' style="display:none;"' ?>>
                            <a href="#" id="ai-model-toggle-link" class="main-green">Choose model</a>
                            <div id="ai-model-setting" class="ai-model-subsetting" style="display:none;">
                                <div class="flex-wrap items-center justify-between">
                                    <div>
                                        <span class="grey-text"><b>AI model</b></span>
                                        <div class="text-muted-settings">Local models run on BIP! infrastructure.</div>
                                    </div>
                                    <div>
                                        <?= Html::dropDownList(
                                            'ai_model',
                                            $user->getAiModel(),
                                            $user->aiModelOptions(),
                                            [
                                                'id' => 'ai-model-select',
                                                'class' => 'form-control',
                                                'style' => 'min-width: 260px;',
                                                'onchange' => "updateSettingSelect(this, 'ai_model', '" . Url::to(['/user/update-setting']) . "')",
                                            ]
                                        ) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="list-group-item">
                        <div class="flex-wrap items-center justify-between">
                            <div>
                            <div class="grey-text"><b>Change password</b></div>
                                <div class="text-muted-settings">Manage your account security by changing your current password.</div>
                            </div>
                            <?= Html::a('<i class="fa fa-lg fa-external-link-square"></i>', ['site/change-password'], ['class' => 'main-green']) ?>
                        </div>
                    </div>
                    <div class="list-group-item">
                        <div class="flex-wrap items-center justify-between">
                            <div style="flex: 1; min-width: 220px;">
                                <span class="grey-text"><b>API authentication token</b></span>
                                <div class="text-muted-settings">Generate a user token to authenticate API requests.</div>
                                <input
                                    id="api-token-input"
                                    type="text"
                                    class="form-control"
                                    value="<?= Html::encode($user->auth_token ?? '') ?>"
                                    readonly
                                />
                            </div>
                            <div class="text-right" style="min-width: 180px; display: flex; flex-direction: column; align-items: flex-end; gap: 10px;">
                                <button
                                    id="create-api-token-btn"
                                    class="btn btn-custom-color btn-sm"
                                    data-generate-url="<?= Url::to(['/user/generate-api-token']) ?>"
                                    type="button"
                                >
                                    <i class="fa-solid fa-shuffle"></i> New token
                                </button>
                                <a id="copy-api-token-btn" class="btn btn-default btn-sm" role="button" data-toggle="tooltip" data-placement="auto">
                                    <i class="fa fa-copy" aria-hidden="true"></i> Copy
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
