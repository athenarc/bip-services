<?php

/**
 * Compact view of an Indicators element: one row per indicator category with an
 * icon + number chip per indicator, styled after the profile toolbar buttons.
 *  - hover/focus: the indicator name appears above the chip (CSS only, no layout shift);
 *  - click: popover with the intuition (same content as the verbose view);
 *  - "Hidden" indicators of a category are grouped under a ⋯ chip;
 *  - notes: _indicators_notes.php (shared with the verbose view).
 * Values come from IndicatorsItem::buildItems(). Styles: css/profile-indicators.css,
 * behaviour: js/indicators-compact.js (plus the global js/popover.js and js/animateIndicators.js).
 *
 * @var yii\web\View $this
 * @var array $indicators intuition texts, [semantics][name]
 * @var array $element_config per-indicator config entries
 * @var array $items IndicatorsItem::buildItems()
 * @var string $background_class '' or the classes of the chosen background colour
 * @var bool $edit_perm
 * @var int $works_num
 * @var int $missing_papers_num
 * @var bool $show_missing_works
 * @var array $rag_data
 * @var mixed $current_cv_narrative
 */

use app\components\IndicatorsItem;
use yii\helpers\Html;
use yii\helpers\Url;

$this->registerCssFile('@web/css/profile-backgrounds.css');
$this->registerCssFile('@web/css/apicuron-prs-popover.css', ['depends' => [\yii\bootstrap\BootstrapAsset::className()]]);
$this->registerCssFile('@web/css/profile-indicators.css');
$this->registerJsFile('@web/js/indicators-compact.js', ['depends' => [\yii\web\JqueryAsset::class]]);

// Categories in their configured order, indicators in their configured order.
$entries = array_values($element_config);
usort($entries, fn ($a, $b) => [$a['semantics_order'], $a['indicator_order']] <=> [$b['semantics_order'], $b['indicator_order']]);

$groups = [];

foreach ($entries as $entry) {
    if ($entry['status'] === 'Disabled') {
        continue;
    }
    $semantics = $entry['indicator']['semantics'];
    $groups[$semantics][$entry['status'] === 'Hidden' ? 'hidden' : 'shown'][] = $entry['indicator']['name'];
}

$emptyItem = ['value' => null, 'exponent' => null, 'unit' => null, 'note' => '', 'footer' => '', 'rag' => false, 'icon' => null];

/** Final value as the count-up animation shows it (grouped thousands), for display and width. */
$formatValue = function ($value): string {
    if ($value === null || $value === '' || $value === '-') {
        return '-';
    }

    if (is_numeric($value)) {
        $decimals = (strpos((string) $value, '.') !== false) ? strlen(substr(strrchr((string) $value, '.'), 1)) : 0;

        return number_format((float) $value, $decimals, '.', ',');
    }

    return (string) $value;
};

$icon = function (string $name, string $extraClass = ''): string {
    $html = '<span class="ic-icon ' . $extraClass . '" aria-hidden="true"><i class="fa-solid ' . (IndicatorsItem::ICONS[$name] ?? 'fa-chart-simple') . '"></i>';

    $badge = IndicatorsItem::ICON_BADGES[$name] ?? null;

    if ($badge !== null && strncmp($badge, 'fa-', 3) === 0) {
        $html .= '<i class="fa-solid ' . $badge . ' ic-icon-badge"></i>';
    } elseif ($badge !== null) {
        $html .= '<span class="ic-icon-badge ic-icon-badge-text">' . Html::encode($badge) . '</span>';
    }

    return $html . '</span>';
};

/** Popover body: same content as the verbose view. */
$popoverContent = function (string $semantics, string $name, array $item) use ($indicators): string {
    return $item['note']
        . '<div><span class=\'green-bip\'>Intuition:</span> ' . ($indicators[$semantics][$name] ?? '')
        . ' <a target=\'_blank\' class=\'green-bip\' href=\'' . Url::toRoute(['site/indicators', '#' => str_replace(' ', '_', $name)]) . '\'> <i class=\'fa fa-external-link-square\' aria-hidden=\'true\'></i></a></div>'
        . ($item['footer'] ?? '');
};

$ragButton = function (string $name) use ($edit_perm): string {
    return Html::button('<i class="fa-solid ' . ($edit_perm ? 'fa-pen-to-square' : 'fa-eye') . '" aria-hidden="true"></i>', [
        'class' => 'ic-rag-btn',
        'data-toggle' => 'modal',
        'data-target' => '#academic-age-datepicker-modal',
        'title' => $edit_perm ? 'Edit inactive periods' : 'View inactive periods',
        'aria-label' => ($edit_perm ? 'Edit' : 'View') . ' inactive periods (' . $name . ')',
    ]);
};

?>

<?php if (! empty($groups)): ?>
<div class="indicators-compact<?= $background_class ? ' ' . $background_class : '' ?>">
    <?php foreach ($groups as $semantics => $group): ?>
        <div class="ic-group">
            <div class="ic-group-label"><?= Html::encode($semantics) ?></div>
            <div class="ic-chips">
                <?php foreach ($group['shown'] ?? [] as $name): ?>
                    <?php
                        $item = $items[$name] ?? $emptyItem;
                        $display = $formatValue($item['value']);
                        $animate = is_numeric($item['value']);
                        $suffix = ($item['exponent'] !== null ? $item['exponent'] : '') . ($item['unit'] ?? '');
                    ?>
                    <span class="ic-chip-wrap">
                        <button type="button"
                                class="ic-chip"
                                data-ic-label="<?= Html::encode($name) ?>"
                                aria-label="<?= Html::encode($name . ': ' . $display . $suffix) ?>"
                                data-toggle="popover"
                                data-placement="auto bottom"
                                title="<?= Html::encode('<b>' . $name . '</b>') ?>"
                                data-content="<?= Html::encode($popoverContent($semantics, $name, $item)) ?>">
                            <?= $icon($name) ?>
                            <span class="ic-value">
                                <?php if ($animate): ?>
                                    <span class="ic-number animate-indicator" data-target="<?= Html::encode($item['value']) ?>" style="min-width: <?= mb_strlen($display) ?>ch">0</span>
                                <?php else: ?>
                                    <span class="ic-number"><?= Html::encode($display) ?></span>
                                <?php endif; ?>
                                <?php if ($item['exponent'] !== null): ?><span class="ic-exponent"><?= Html::encode($item['exponent']) ?></span><?php endif; ?>
                                <?php if ($item['unit'] !== null): ?><span class="ic-unit"><?= Html::encode($item['unit']) ?></span><?php endif; ?>
                            </span>
                        </button>
                        <?php if ($item['rag']): ?><?= $ragButton($name) ?><?php endif; ?>
                    </span>
                <?php endforeach; ?>

                <?php if (! empty($group['hidden'])): ?>
                    <?php
                        $rows = '';

                        foreach ($group['hidden'] as $name) {
                            $item = $items[$name] ?? $emptyItem;
                            $suffix = ($item['exponent'] !== null ? $item['exponent'] : '') . ($item['unit'] ?? '');
                            $rows .= '<li>' . $icon($name, 'ic-icon-sm')
                                . '<span class="ic-more-value">' . Html::encode($formatValue($item['value']) . $suffix) . '</span>'
                                . '<span class="ic-more-name">' . Html::encode($name) . '</span>'
                                . ($item['rag'] ? $ragButton($name) : '')
                                . '</li>';
                        }
                        $hiddenLabel = 'More ' . mb_strtolower($semantics) . ' indicators';
                    ?>
                    <span class="ic-chip-wrap">
                        <button type="button"
                                class="ic-chip ic-chip-more"
                                data-ic-label="<?= Html::encode($hiddenLabel) ?>"
                                aria-label="<?= Html::encode($hiddenLabel . ' (' . count($group['hidden']) . ')') ?>"
                                data-toggle="popover"
                                data-placement="auto bottom"
                                title="<?= Html::encode('<b>' . $hiddenLabel . '</b>') ?>"
                                data-content="<?= Html::encode('<ul class="ic-more-list">' . $rows . '</ul><div class="ic-more-hint">What each indicator means: <a target=\'_blank\' class=\'green-bip\' href=\'' . Url::to(['site/indicators']) . '\'>Indicators page <i class=\'fa fa-external-link-square\' aria-hidden=\'true\'></i></a></div>') ?>">
                            <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                        </button>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?= $this->render('_indicators_notes', [
        'missing_papers_num' => $missing_papers_num,
        'show_missing_works' => $show_missing_works,
        'current_cv_narrative' => $current_cv_narrative ?? null,
    ]) ?>

    <?= $this->render('_indicators_rag_modal', ['element_config' => $element_config, 'edit_perm' => $edit_perm, 'rag_data' => $rag_data]) ?>
</div>
<?php endif; ?>
