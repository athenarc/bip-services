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
                <a href="#" class="reading-list-paper-option js-bookmark-remove" data-paper-id="<?= (int) $id_bookmark ?>">
                    Remove from bookmarks
                </a>
            </li>
            <?php if ($onListPage): ?>
                <li class="js-bookmark-remove-from-list-item">
                    <a href="#"
                       class="reading-list-paper-option js-bookmark-remove-from-list"
                       data-reading-list-id="<?= (int) $current_reading_list_id ?>"
                       data-paper-id="<?= (int) $id_bookmark ?>">
                        Remove from this list
                    </a>
                </li>
            <?php elseif (! empty($own_reading_lists)): ?>
                <li role="separator" class="divider js-bookmark-lists-divider"<?= $isLiked ? '' : ' style="display:none;"' ?>></li>
                <li class="dropdown-header reading-list-paper-menu-header">Organise in lists</li>
                <?php foreach ($own_reading_lists as $rl): ?>
                    <?php $checked = in_array((int) $rl->id, $paper_reading_list_ids, true); ?>
                    <li>
                        <label class="reading-list-paper-option">
                            <input type="checkbox"
                                   class="js-reading-list-paper-toggle"
                                   data-reading-list-id="<?= (int) $rl->id ?>"
                                   data-paper-id="<?= (int) $id_bookmark ?>"
                                   <?= $checked ? 'checked' : '' ?>
                                   <?= $isLiked ? '' : 'disabled' ?> />
                            <span class="reading-list-paper-option-text">
                                <?= Html::encode($rl->title) ?>
                            </span>
                        </label>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li class="bookmark-library-empty-lists">
                    <div class="bookmark-library-status-msg is-info">
                        No reading lists yet. Create one from My Library to organise papers here.
                    </div>
                </li>
            <?php endif; ?>
        </ul>
    </span>
<?php elseif ($isLiked): ?>
    <?= Html::a('<i class="fa-solid fa-bookmark liked-heart" aria-hidden="true"></i>', '#', ['class' => 'my-btn', 'id' => 'a_res_' . $id_bookmark, 'title' => $remove_text]); ?>
<?php else: ?>
    <?= Html::a('<i class="fa-regular fa-bookmark not-liked-heart" aria-hidden="true"></i>', '#', ['class' => 'my-btn', 'id' => 'a_res_' . $id_bookmark, 'title' => $add_text]); ?>
<?php endif; ?>
