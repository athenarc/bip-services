<?php

use yii\helpers\Url;

/**
 * Accept / Reject invitation forms for a shared reading list.
 *
 * @var int $reading_list_id
 * @var bool $show_labels true = title bar with "Accept"/"Reject" text; false = sidebar icon-only
 */
$show_labels = $show_labels ?? false;
$button_class = $show_labels
    ? 'grey-link reading-inline-action-btn'
    : 'light-grey-link reading-inline-action-btn';
$list_id = (int) $reading_list_id;
?>
<form method="POST" action="<?= Url::to(['/library/accept-share']) ?>" class="reading-inline-form">
    <input type="hidden" name="reading_list_id" value="<?= $list_id ?>">
    <button type="submit"
            class="<?= $button_class ?><?= $show_labels ? '' : ' reading-list-invite-accept' ?>"
            <?php if (! $show_labels): ?>title="Accept invitation" aria-label="Accept invitation"<?php endif; ?>>
        <i class="fa-solid fa-check" aria-hidden="true"></i><?php if ($show_labels): ?>
            Accept
        <?php endif; ?>
    </button>
</form>
<form method="POST" action="<?= Url::to(['/library/reject-share']) ?>" class="reading-inline-form">
    <input type="hidden" name="reading_list_id" value="<?= $list_id ?>">
    <button type="submit"
            class="<?= $button_class ?><?= $show_labels ? '' : ' reading-list-invite-reject' ?>"
            <?php if (! $show_labels): ?>title="Reject invitation" aria-label="Reject invitation"<?php endif; ?>
            onclick="return confirm('Reject the invitation to this list? You will not have access to it.');">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i><?php if ($show_labels): ?>
            Reject
        <?php endif; ?>
    </button>
</form>
