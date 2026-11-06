<?php

use yii\helpers\Html;
use yii\helpers\Url;
use app\models\ReadingList;
use app\models\ReadingListShare;

/** @var array $reading_lists */
/** @var array $saved_reading_list_ids */
/** @var array<int, int> $reading_list_save_counts_by_others reading_list_id => saver count */
/** @var array $reading_list_owner_labels keyed by owner user_id */
/** @var \app\models\ReadingList|null $current_reading_list */
/** @var bool $show_drag_handle */
/** @var array<int, array{accepted: int, pending: int}> $reading_list_share_counts own lists sharing summary */
/** @var array<int, string> $reading_list_member_roles reading_list_id => role of the viewer (accepted shares) */
/** @var array<int, array{role: string, invited_by_user_id: int}> $pending_invitation_info pending invitations */
$reading_list_owner_labels = $reading_list_owner_labels ?? [];
$reading_list_share_counts = $reading_list_share_counts ?? [];
$reading_list_member_roles = $reading_list_member_roles ?? [];
$pending_invitation_info = $pending_invitation_info ?? [];
$saved_reading_list_ids = $saved_reading_list_ids ?? [];
$reading_list_save_counts_by_others = $reading_list_save_counts_by_others ?? [];

foreach ($reading_lists as $reading_list) {
    $list_id = $reading_list->id;
    $list_title = $reading_list->title;
    $list_slug = $reading_list->slug;
    $is_orphan = ! empty($reading_list->is_orphan_saved);
    $is_own_list = ! $is_orphan && (int) $reading_list->user_id === (int) Yii::$app->user->id;
    $is_saved_list = in_array((int) $list_id, $saved_reading_list_ids ?? [], true);
    $pending_info = (! $is_orphan && ! $is_own_list) ? ($pending_invitation_info[(int) $list_id] ?? null) : null;
    $is_pending = $pending_info !== null;
    $member_role = $reading_list_member_roles[(int) $list_id] ?? null;
    $share_counts = $is_own_list ? ($reading_list_share_counts[(int) $list_id] ?? null) : null;
    $save_count_by_others = $reading_list_save_counts_by_others[(int) $list_id] ?? 0;
    $list_description = trim((string) ($reading_list->description ?? ''));
    $list_description_title = $list_description !== ''
        ? $list_description
        : 'No description is provided for this reading list.'; ?>
    <li class="toc-item reading-list-item-row<?= $is_orphan ? ' reading-list-nav-orphan' : '' ?><?= $is_pending ? ' reading-list-nav-pending' : '' ?> <?= (! $is_orphan && isset($current_reading_list) && $list_id == $current_reading_list->id) ? 'is-active' : '' ?>" <?= $is_pending ? 'data-pending-list-id' : 'data-list-id' ?>="<?= (int) $list_id ?>">
        <?php if ($is_orphan): ?>
            <span class="toc-link reading-list-item-inline reading-list-nav-orphan-title">
                <span class="reading-list-item-title"><?= Html::encode($list_title) ?></span>
            </span>
        <?php else: ?>
            <a class="toc-link reading-list-item-inline <?= (isset($current_reading_list) && $list_id == $current_reading_list->id) ? 'green-bip' : '' ?>" href="<?= Url::to([ReadingList::getReadingListUrl($list_id, $list_slug)]) ?>">
                <?php if ($is_pending): ?>
                    <?php
                        $inviter = $reading_list_owner_labels[(int) $pending_info['invited_by_user_id']] ?? '';
                        $invite_hover = 'Invited by ' . $inviter . ' as ' . ReadingListShare::roleLabel($pending_info['role']); ?>
                    <span class="reading-list-invite-icon"
                          title="<?= Html::encode($invite_hover) ?>"
                          aria-label="<?= Html::encode($invite_hover) ?>">
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                    </span>
                <?php elseif (! empty($show_drag_handle)): ?>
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
            <?php if ($share_counts !== null): ?>
                <?php
                    $share_hover = 'Shared with ' . $share_counts['accepted'] . ' user' . ($share_counts['accepted'] === 1 ? '' : 's')
                        . ($share_counts['pending'] > 0 ? ' (' . $share_counts['pending'] . ' pending)' : ''); ?>
                <span class="light-grey-link"
                      title="<?= Html::encode($share_hover) ?>"
                      aria-label="<?= Html::encode($share_hover) ?>">
                    <i class="fa-solid fa-user-group" aria-hidden="true"></i>
                </span>
            <?php endif; ?>
            <?php if ($is_pending): ?>
                <form method="POST" action="<?= Url::to(['/library/accept-share']) ?>" class="reading-inline-form">
                    <input type="hidden" name="reading_list_id" value="<?= (int) $list_id ?>">
                    <button type="submit"
                            class="light-grey-link reading-inline-action-btn reading-list-invite-accept"
                            title="Accept invitation"
                            aria-label="Accept invitation">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                    </button>
                </form>
                <form method="POST" action="<?= Url::to(['/library/reject-share']) ?>" class="reading-inline-form">
                    <input type="hidden" name="reading_list_id" value="<?= (int) $list_id ?>">
                    <button type="submit"
                            class="light-grey-link reading-inline-action-btn reading-list-invite-reject"
                            title="Reject invitation"
                            aria-label="Reject invitation"
                            onclick="return confirm('Reject the invitation to this list? You will not have access to it.');">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </form>
            <?php endif; ?>
            <?php if ($member_role !== null && ! $is_orphan): ?>
                <?php
                    $role_owner = $reading_list_owner_labels[(int) $reading_list->user_id] ?? '';
                    $role_hover = 'Your role: ' . ReadingListShare::roleLabel($member_role)
                        . ($role_owner !== '' ? ' (list owner: ' . $role_owner . ')' : ''); ?>
                <span class="light-grey-link"
                      title="<?= Html::encode($role_hover) ?>"
                      aria-label="<?= Html::encode($role_hover) ?>">
                    <i class="fa-solid <?= ReadingListShare::roleIcon($member_role) ?>" aria-hidden="true"></i>
                </span>
            <?php endif; ?>
            <?php if (! $is_orphan && ! $is_own_list && $is_saved_list && $member_role === null): ?>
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
                            onclick="return confirm('<?= $member_role !== null
                                ? 'Remove this shared list from your saved lists? You will lose access to it and need a new invitation to get it back.'
                                : 'Remove this list from your saved lists?' ?>');">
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
