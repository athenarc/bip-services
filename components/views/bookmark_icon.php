<?php

/*
 * Bookmark icon view
 *
 * (First Version: Aug 2021)
 *
 */

use yii\helpers\Html;
use yii\helpers\Url;

$remove_text = 'Remove from My Library';
$add_text = 'Add to My Library';
$isLiked = $user_liked != null && $user_logged != '';
$own_reading_lists = $own_reading_lists ?? [];
$paper_reading_list_ids = $paper_reading_list_ids ?? [];
$current_reading_list_id = $current_reading_list_id ?? null;
$with_menu = ! empty($with_menu) && $user_logged != '';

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
            <li>
                <label class="reading-list-paper-option">
                    <input type="checkbox"
                           class="js-bookmark-library-toggle"
                           data-paper-id="<?= (int) $id_bookmark ?>"
                           <?= $isLiked ? 'checked' : '' ?> />
                    Add to My Library
                </label>
            </li>
            <?php if (! empty($own_reading_lists)): ?>
                <li role="separator" class="divider"></li>
                <li class="dropdown-header reading-list-paper-menu-header">Add to a reading list</li>
                <?php foreach ($own_reading_lists as $rl): ?>
                    <?php
                        $checked = in_array((int) $rl->id, array_map('intval', $paper_reading_list_ids ?: []), true);
                        $isCurrent = ! empty($current_reading_list_id) && (int) $rl->id === (int) $current_reading_list_id;
                    ?>
                                <li>
                                    <label class="reading-list-paper-option">
                                        <input type="checkbox"
                                               class="js-reading-list-paper-toggle"
                                               data-reading-list-id="<?= (int) $rl->id ?>"
                                               data-paper-id="<?= (int) $id_bookmark ?>"
                                               <?= $checked ? 'checked' : '' ?> />
                                        <span class="reading-list-paper-option-text">
                                            <?php if ($isCurrent): ?><span class="reading-list-paper-current-label">(THIS LIST)</span> <?php endif; ?><?= Html::encode($rl->title) ?>
                                        </span>
                                    </label>
                                </li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </span>
<?php elseif ($isLiked): ?>
    <?= Html::a('<i class="fa-solid fa-bookmark liked-heart" aria-hidden="true"></i>', '#', ['class' => 'my-btn', 'id' => 'a_res_' . $id_bookmark, 'title' => $remove_text]); ?>
<?php else: ?>
    <?= Html::a('<i class="fa-regular fa-bookmark not-liked-heart" aria-hidden="true"></i>', '#', ['class' => 'my-btn', 'id' => 'a_res_' . $id_bookmark, 'title' => $add_text]); ?>
<?php endif; ?>
