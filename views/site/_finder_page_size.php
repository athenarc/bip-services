<?php

use app\models\SearchForm;
use yii\helpers\Html;

/**
 * Page-size dropdown for Finder ("N at a time"), shown next to Show more.
 *
 * @var int|null $pageSize
 */

$pageSize = SearchForm::resolvePageSize($pageSize ?? null);
$pageSizeOptions = [];
foreach (SearchForm::PAGE_SIZES as $size) {
    $pageSizeOptions[$size] = $size . ' at a time';
}
?>
<?= Html::dropDownList(
    'per-page',
    $pageSize,
    $pageSizeOptions,
    [
        'id' => 'finder-page-size',
        'class' => 'form-control finder-ordering-select finder-page-size-select',
        'aria-label' => 'Number of results to load at a time',
        'onchange' => '$(this).closest(\'form\').submit()',
    ]
) ?>
