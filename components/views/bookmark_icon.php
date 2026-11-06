<?php

/*
 * Bookmark icon view
 *
 * (First Version: Aug 2021)
 *
 */

use yii\helpers\Html;
use yii\helpers\Url;

$remove_text = 'Remove from bookmarks';
$add_text = 'Add to bookmarks';
$isLiked = $user_liked != null && $user_logged != '';
$own_reading_lists = $own_reading_lists ?? [];
$paper_reading_list_ids = array_map('intval', $paper_reading_list_ids ?? []);
$current_reading_list_id = $current_reading_list_id ?? null;
$with_menu = ! empty($with_menu) && $user_logged != '';
$onListPage = ! empty($current_reading_list_id);
$show_add_new_list = ! empty($show_add_new_list);

?>

<?php if ($user_logged == ''): ?>
    <?= Html::a('<i class="fa-regular fa-bookmark" aria-hidden="true"></i>', Url::to(['site/likeunavailable']), ['data-method' => 'post', 'class' => 'my-btn', 'id' => $id_bookmark, 'title' => $add_text]); ?>
<?php elseif ($with_menu): ?>
    <span class="dropdown reading-list-paper-dropdown bookmark-library-dropdown">
        <a href="#"
           class="my-btn dropdown-toggle"
           data-toggle="dropdown"
           id="a_res_<?= Html::encode($id_bookmark) ?>"
           title="<?= $isLiked ? $remove_text : $add_text ?>"
           aria-haspopup="true"
           aria-expanded="false">
            <?php if ($isLiked): ?>
                <i class="fa-solid fa-bookmark liked-heart" aria-hidden="true"></i>
            <?php else: ?>
                <i class="fa-regular fa-bookmark not-liked-heart" aria-hidden="true"></i>
            <?php endif; ?>
        </a>
        <ul class="dropdown-menu reading-list-paper-menu" data-paper-id="<?= (int) $id_bookmark ?>">
            <li class="bookmark-library-status-item">
                <div class="bookmark-library-status-msg js-bookmark-library-status" role="status" aria-live="polite"></div>
            </li>
            <li class="js-bookmark-remove-item"<?= $isLiked ? '' : ' style="display:none;"' ?>>
                <a href="#" class="reading-list-paper-option js-bookmark-remove grey-link" data-paper-id="<?= (int) $id_bookmark ?>">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i> Remove from bookmarks
                </a>
            </li>
            <?php if ($onListPage): ?>
                <li class="js-bookmark-remove-from-list-item">
                    <a href="#"
                       class="reading-list-paper-option js-bookmark-remove-from-list grey-link"
                       data-reading-list-id="<?= (int) $current_reading_list_id ?>"
                       data-paper-id="<?= (int) $id_bookmark ?>">
                        <i class="fa-solid fa-square-minus" aria-hidden="true"></i> Remove from this list
                    </a>
                </li>
            <?php else: ?>
                <li role="separator" class="divider js-bookmark-lists-divider"<?= $isLiked ? '' : ' style="display:none;"' ?>></li>
                <li class="dropdown-header reading-list-paper-menu-header js-bookmark-lists-header main-green"<?= $isLiked ? '' : ' style="display:none;"' ?>>Organise in lists</li>
                <?php if (empty($own_reading_lists)): ?>
                <li class="js-no-lists-yet-item"<?= $isLiked ? '' : ' style="display:none;"' ?>>
                    <span class="reading-list-paper-empty grey-text">No lists yet</span>
                </li>
                <?php endif; ?>
                <?php foreach ($own_reading_lists as $rl): ?>
                    <?php $checked = in_array((int) $rl->id, $paper_reading_list_ids, true); ?>
                    <li class="js-reading-list-option">
                        <label class="reading-list-paper-option grey-text">
                            <input type="checkbox"
                                   class="js-reading-list-paper-toggle"
                                   data-reading-list-id="<?= (int) $rl->id ?>"
                                   data-paper-id="<?= (int) $id_bookmark ?>"
                                   <?= $checked ? 'checked' : '' ?>
                                   <?= $isLiked ? '' : 'disabled' ?> />
                            <span class="reading-list-paper-option-text">
                                <?= Html::encode($rl->title) ?>
                                <?php if ((int) $rl->user_id !== (int) $user_logged): ?>
                                    <i class="fa-solid fa-user-group light-grey-link" title="Shared list (you are an admin)" aria-label="Shared list (you are an admin)"></i>
                                <?php endif; ?>
                            </span>
                        </label>
                    </li>
                <?php endforeach; ?>
                <?php if ($show_add_new_list): ?>
                <li class="js-add-new-list-item"<?= $isLiked ? '' : ' style="display:none;"' ?>>
                    <a href="#" class="reading-list-paper-option js-add-new-list-toggle">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Add new list
                    </a>
                    <div class="bookmark-add-new-list-form js-add-new-list-form" style="display:none;">
                        <input type="text"
                               class="form-control input-sm js-add-new-list-title"
                               maxlength="100"
                               placeholder="Name your list"
                               autocomplete="off" />
                        <button type="button" class="btn btn-success btn-xs js-add-new-list-submit">Add</button>
                    </div>
                </li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
    </span>
<?php elseif ($isLiked): ?>
    <?= Html::a('<i class="fa-solid fa-bookmark liked-heart" aria-hidden="true"></i>', '#', ['class' => 'my-btn', 'id' => 'a_res_' . $id_bookmark, 'title' => $remove_text]); ?>
<?php else: ?>
    <?= Html::a('<i class="fa-regular fa-bookmark not-liked-heart" aria-hidden="true"></i>', '#', ['class' => 'my-btn', 'id' => 'a_res_' . $id_bookmark, 'title' => $add_text]); ?>
<?php endif; ?>
