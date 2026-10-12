<?php

/* @var $this yii\web\View */
/* @var $missing_papers array visible (non-hidden) records of the missing_works table */
/* @var $hidden_missing_papers array hidden records; only passed for the profile owner */
/* @var $edit_perm bool true when the viewer is the researcher the profile belongs to */

use yii\helpers\Html;

$hidden_missing_papers = $hidden_missing_papers ?? [];
$edit_perm = $edit_perm ?? false;

// Counters never include hidden works. Other users never receive them.
$missing_num = count($missing_papers);
$all_missing = $edit_perm ? array_merge($missing_papers, $hidden_missing_papers) : $missing_papers;

usort($all_missing, function ($a, $b) {
    return [(int) $b['year'], (string) $a['title']] <=> [(int) $a['year'], (string) $b['title']];
});
?>
<div id="missing-works-section" class="missing-works-section">
    <hr>
    <h3>
        <span role="button" data-toggle="popover" data-placement="auto" title="Missing works"
              data-content="<div>This list contains works retrieved from ORCiD that BIP! software do not contain in its database</div>">
            Missing works (<span id="missing-works-count"><?= $missing_num ?></span>)
            <small><i class="fa fa-question-circle light-grey-link" aria-hidden="true"></i></small>
        </span>
    </h3>
    <table class="table table-hover">
        <tbody>
            <?php foreach ($all_missing as $paper): ?>
                <?php
                    $title = trim((string) ($paper['title'] ?? ''));
                    $journal = trim((string) ($paper['journal_title'] ?? ''));
                    $type = trim((string) ($paper['type'] ?? ''));
                    $typeLabel = $type === '' ? 'N/A' : ucfirst(strtolower(str_replace(['_', '-'], ' ', $type)));
                    $year = (int) ($paper['year'] ?? 0);
                    $isHidden = (bool) $paper['is_hidden'];
                    
                    $rowClass = 'text-left missing-work-row';
                    if ($isHidden || !empty($paper['intid_fwd'])) {
                        $rowClass .= ' missing-work-hidden';
                    }
                ?>
                <tr class="<?= $rowClass ?>">
                    <td class="col-xs-10 missing-work-details">
                        <div<?= strlen($title) > 90 ? ' title="' . Html::encode($title) . '"' : '' ?>>
                            <?= $title === '' ? 'N/A' : Html::encode(Yii::$app->bipstring->shortenString($title, 180)) ?>
                        </div>
                        <div class="year-venue-bookmarks">
                            <span><?= Html::encode($typeLabel) ?></span> &middot;
                            <span<?= strlen($journal) > 60 ? ' title="' . Html::encode($journal) . '"' : '' ?>>
                                <?= $journal === '' ? 'N/A' : Html::encode(Yii::$app->bipstring->shortenString($journal, 60)) ?>
                            </span> &middot;
                            <span><?= $year === 0 ? 'N/A' : $year ?></span>
                        </div>
                        <?php if (! empty($paper['created_at'])): ?>
                            <small class="text-muted">
                                Retrieved from ORCiD on <?= Html::encode(substr($paper['created_at'], 0, 10)) ?>
                            </small>
                        <?php endif; ?>
                    </td>
                    <?php if ($edit_perm): ?>
                        <td class="col-xs-2 text-right">
                            <?php if (!empty($paper['intid_fwd'])): ?>
                                <small class="text-muted" style="display:inline-block; text-align:right; font-size:10px; line-height:1.2;">
                                    Mapped based on author and title to BIP! entry.
                                    <?php if (!empty($paper['is_year_mismatch'])): ?>
                                        <br><i>(match done despite small year misalignment)</i>
                                    <?php endif; ?>
                                </small>
                            <?php else: ?>
                                <button type="button" class="btn btn-xs btn-default toggle-missing-work-btn"
                                        data-missing-work-id="<?= (int) $paper['id'] ?>"
                                        title="<?= $isHidden ? 'Show this work again to everyone viewing your profile.' : 'Hide this work from everyone but you.' ?>">
                                    <?= $isHidden ? '<i class="fa fa-eye"></i> Unhide' : '<i class="fa fa-eye-slash"></i> Hide' ?>
                                </button>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
