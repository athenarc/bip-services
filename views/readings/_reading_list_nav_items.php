<?php

use yii\helpers\Html;
use yii\helpers\Url;
use app\models\ReadingList;

/** @var array $reading_lists */
/** @var array $saved_reading_list_ids */
/** @var array<int, int> $reading_list_save_counts_by_others reading_list_id => saver count */
/** @var array $reading_list_owner_labels keyed by owner user_id */
/** @var \app\models\ReadingList|null $current_reading_list */
/** @var bool $show_drag_handle */
$reading_list_owner_labels = $reading_list_owner_labels ?? [];
$saved_reading_list_ids = $saved_reading_list_ids ?? [];
$reading_list_save_counts_by_others = $reading_list_save_counts_by_others ?? [];

foreach ($reading_lists as $reading_list) {
    $list_id = $reading_list->id;
    $list_title = $reading_list->title;
    $list_slug = $reading_list->slug;
    $is_orphan = ! empty($reading_list->is_orphan_saved);
    $is_own_list = ! $is_orphan && (int) $reading_list->user_id === (int) Yii::$app->user->id;
    $is_saved_list = in_array((int) $list_id, $saved_reading_list_ids ?? [], true);
    $save_count_by_others = $reading_list_save_counts_by_others[(int) $list_id] ?? 0;
    $list_description = trim((string) ($reading_list->description ?? ''));
    $list_description_title = $list_description !== ''
        ? $list_description
        : 'No description is provided for this reading list.'; ?>
    <li class="toc-item reading-list-item-row<?= $is_orphan ? ' reading-list-nav-orphan' : '' ?> <?= (! $is_orphan && isset($current_reading_list) && $list_id == $current_reading_list->id) ? 'is-active' : '' ?>" data-list-id="<?= (int) $list_id ?>">
        <?php if ($is_orphan): ?>
            <span class="toc-link reading-list-item-inline reading-list-nav-orphan-title">
                <span class="reading-list-item-title"><?= Html::encode($list_title) ?></span>
            </span>
        <?php else: ?>
            <a class="toc-link reading-list-item-inline <?= (isset($current_reading_list) && $list_id == $current_reading_list->id) ? 'green-bip' : '' ?>" href="<?= Url::to([ReadingList::getReadingListUrl($list_id, $list_slug)]) ?>">
                <?php if (! empty($show_drag_handle)): ?>
                    <span class="light-grey-link reading-list-drag-handle" title="Drag to reorder">
                        <i class="fa fa-bars" aria-hidden="true"></i>
                    </span>
                <?php endif; ?>
                <span class="reading-list-item-title"><?= Html::encode($list_title) ?></span>
            </a>
        <?php endif; ?>
        <span class="reading-list-item-actions">
            <?php if ($is_own_list): ?>
                <?php
                    $isListPublic = ! empty($reading_list->is_public);
                    $lockSidebarIcon = $isListPublic ? 'fa-lock-open' : 'fa-lock';
                    $lockSidebarTitle = $isListPublic ? 'Public list' : 'Private list';
                ?>
                <span class="light-grey-link reading-list-sidebar-visibility-icon"
                      data-sidebar-list-id="<?= (int) $list_id ?>"
                      title="<?= Html::encode($lockSidebarTitle) ?>"
                      aria-label="<?= Html::encode($lockSidebarTitle) ?>">
                    <i class="fa-solid <?= $lockSidebarIcon ?>" aria-hidden="true"></i>
                </span>
            <?php endif; ?>
            <?php if ($is_own_list && $save_count_by_others > 0): ?>
                <?php
                    $shared_hover = $save_count_by_others === 1
                        ? 'Saved by 1 other user'
                        : ('Saved by ' . $save_count_by_others . ' other users'); ?>
                <span class="light-grey-link"
                      title="<?= Html::encode($shared_hover) ?>"
                      aria-label="<?= Html::encode($shared_hover) ?>">
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                </span>
            <?php endif; ?>
            <?php if (! $is_orphan && ! $is_own_list && $is_saved_list): ?>
                <?php
                    $owner_uid = (int) $reading_list->user_id;
                    $owner_username = $reading_list_owner_labels[$owner_uid] ?? '';
                    $owner_hover = $owner_username !== ''
                        ? ('List owner: ' . $owner_username)
                        : 'List from another user'; ?>
                <span class="light-grey-link"
                      title="<?= Html::encode($owner_hover) ?>"
                      aria-label="<?= Html::encode($owner_hover) ?>">
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                </span>
            <?php endif; ?>
            <?php if ((! $is_own_list && $is_saved_list) || $is_orphan): ?>
                <form method="POST" action="<?= Url::to(['/library/remove-saved-reading-list']) ?>" class="reading-inline-form">
                    <input type="hidden" name="reading_list_id" value="<?= (int) $list_id ?>">
                    <button type="submit"
                            class="light-grey-link reading-inline-action-btn"
                            title="Remove from saved lists"
                            onclick="return confirm('Remove this list from your saved lists?');">
                        <i class="fa-solid fa-trash fa-xs" aria-hidden="true"></i>
                    </button>
                </form>
            <?php endif; ?>
            <?php if ($is_own_list): ?>
                <a href="<?= Url::to(['/library/delete-reading-list', 'selected_list_id' => $list_id]) ?>"
                   class="light-grey-link"
                   title="Delete reading list"
                   onclick="return confirm('Are you sure you want to delete this reading list?');">
                    <i class="fa-solid fa-trash fa-xs" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </span>
    </li>
    <?php
}
