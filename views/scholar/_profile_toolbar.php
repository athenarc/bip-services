<?php

/**
 * Scholar profile action toolbar (Library-style icon buttons that expand on hover):
 * ORCiD link, visibility, report, template feedback and the More menu.
 * Styles: css/search-strategy-export.css (.bip-toolbar-*), JS hooks keep their ids:
 *   #profile-visibility-toggle (js/profile_visibility.js)
 *   #pdf-download-link, #loading-spinner (js/scholarPdfExport.js)
 *
 * @var yii\web\View $this
 * @var app\models\Templates $template
 * @var app\models\Researcher $researcher
 * @var bool $edit_perm
 */

use yii\helpers\Html;
use yii\helpers\Url;

$isGuest = Yii::$app->user->isGuest;
$isPublic = ! empty($researcher->is_public);
$visibilityTitle = $isPublic
    ? 'This profile is publicly visible (Click to make private)'
    : 'This profile is only visible to you (Click to make public)';
$visibilityLabel = $isPublic ? 'Make private' : 'Make public';
$btnClass = 'btn btn-default export-search-strategy-btn finder-toolbar-expand-btn';
?>
<div class="bip-toolbar-actions scholar-profile-toolbar">
    <span class="bip-toolbar-btn-wrap">
        <a class="<?= $btnClass ?> scholar-orcid-btn"
           href="https://orcid.org/<?= Html::encode($researcher->orcid) ?>"
           target="_blank"
           rel="noopener"
           title="Show this profile on ORCiD"
           aria-label="Show this profile on ORCiD (opens in a new tab)">
            <i class="fa-brands fa-orcid" aria-hidden="true"></i>
            <span class="finder-toolbar-btn-label">ORCiD</span>
        </a>
    </span>

    <?php if ($edit_perm): ?>
        <span class="bip-toolbar-btn-wrap">
            <button type="button"
                    id="profile-visibility-toggle"
                    class="<?= $btnClass ?> bip-toolbar-visibility-btn <?= $isPublic ? 'is-public' : 'is-private' ?>"
                    title="<?= Html::encode($visibilityTitle) ?>"
                    aria-label="<?= Html::encode($visibilityTitle) ?>">
                <i class="fa-solid <?= $isPublic ? 'fa-lock-open' : 'fa-lock' ?>" aria-hidden="true"></i>
                <span class="finder-toolbar-btn-label"><?= Html::encode($visibilityLabel) ?></span>
            </button>
        </span>
    <?php endif; ?>

    <?php if (! $edit_perm && ! $isGuest): ?>
        <span class="bip-toolbar-btn-wrap">
            <button type="button"
                    class="<?= $btnClass ?>"
                    data-toggle="modal"
                    data-target="#reportProfileModal"
                    title="Report this profile"
                    aria-label="Report this profile">
                <i class="fa-solid fa-flag" aria-hidden="true"></i>
                <span class="finder-toolbar-btn-label">Report</span>
            </button>
        </span>
    <?php endif; ?>

    <?php if (! $isGuest && $template->isHidden()): ?>
        <span class="bip-toolbar-btn-wrap">
            <button type="button"
                    class="<?= $btnClass ?>"
                    data-toggle="modal"
                    data-target="#templateFeedbackModal"
                    title="Send feedback to template creator"
                    aria-label="Send feedback to template creator">
                <i class="fa-solid fa-comment-dots" aria-hidden="true"></i>
                <span class="finder-toolbar-btn-label">Template feedback</span>
            </button>
        </span>
    <?php endif; ?>

    <span class="bip-toolbar-btn-wrap dropdown bip-toolbar-more-wrap">
        <button type="button"
                id="scholar-profile-more-btn"
                class="<?= $btnClass ?> dropdown-toggle"
                data-toggle="dropdown"
                aria-haspopup="true"
                aria-expanded="false"
                title="More actions"
                aria-label="More actions">
            <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
            <span class="finder-toolbar-btn-label">More</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-right bip-toolbar-more-menu" aria-labelledby="scholar-profile-more-btn">
            <?php if ($edit_perm): ?>
                <li class="dropdown-header">Export</li>
                <li>
                    <a href="<?= Url::to(['scholar/export-pdf', 'orcid' => $researcher->orcid, 'template_url_name' => $template->url_name]) ?>"
                       id="pdf-download-link"
                       onclick="animatePdfExportIcon(event);">
                        <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                        <i id="loading-spinner" class="fa fa-spinner fa-spin" style="display: none;" aria-hidden="true"></i>
                        Export PDF
                    </a>
                </li>
                <li role="separator" class="divider"></li>
            <?php endif; ?>
            <li class="dropdown-header">Account</li>
            <li>
                <a href="<?= Url::to(['site/settings']) ?>">
                    <i class="fa-solid fa-gears" aria-hidden="true"></i>
                    Settings
                </a>
            </li>
        </ul>
    </span>
</div>
