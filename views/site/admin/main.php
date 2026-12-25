<?php

$this->title = 'BIP! Services - Admin';

?>

<?= $this->render('_admin_nav_tabs', ['section' => $section]) ?>

<?php if ($section === 'overview') : ?>
    <?= $this->render('_overview', $overview_data) ?>

<?php elseif ($section === 'users') : ?>
    <?= $this->render('_users', $users_data) ?>

<?php elseif ($section === 'indicators') : ?>
    <?= $this->render('_indicators', $indicators_data) ?>

<?php elseif ($section === 'spaces') : ?>
    <?= $this->render((($spaces_data['mode'] ?? 'list') === 'edit') ? '_spaces_editor' : '_spaces', $spaces_data) ?>

<?php elseif ($section === 'profiles') : ?>
    <?= $this->render('_profiles', $profiles_data) ?>

<?php elseif ($section === 'logos') : ?>
    <?= $this->render($logos_data['mode'] === 'edit' ? '_logo_editor' : '_logos', $logos_data) ?>

<?php elseif ($section === 'options') : ?>
    <?= $this->render('_options', $options_data) ?>

<?php endif ?>