<?php

/**
 * Collapsed-state rules for the sidebar Facets panels (one per element, so they cannot
 * be written statically in css/library-sidebar-toggle.css). Same rules as the Sections
 * panel there, plus the Filters-specific ones of the Library panel. Output: plain CSS.
 *
 * @var int[] $elementIds
 */

$sel = function (string $suffix = '', bool $inCol = false) use ($elementIds): string {
    return implode(",\n", array_map(function ($id) use ($suffix, $inCol) {
        $col = $inCol ? ' .scholar-layout-row .scholar-sidebar-col' : '';

        return "html.lib-collapse-facets-{$id} #scholar-profile{$col} #scholar-facets-panel-{$id}" . $suffix;
    }, $elementIds));
};
?>
<?= $sel(' .library-panel-body') ?> { display: none !important; }
<?= $sel(' .library-panel-chevron') ?> { transform: rotate(-90deg); }
<?= $sel() ?> { padding-top: 12px; padding-bottom: 12px; }
<?= $sel(' .library-panel-header') ?> { padding-bottom: 0; margin-bottom: 0; border-bottom: none; }
@media (max-width: 991px) {
<?= $sel('', true) ?> {
    box-sizing: border-box !important; height: 52px !important; min-height: 52px !important; max-height: 52px !important;
    margin: 0 !important; padding: 0 14px !important;
    display: flex !important; flex-direction: row !important; align-items: center !important; justify-content: stretch !important;
    flex: 1 1 calc(50% - 4px);
}
<?= $sel(' .library-panel-header') ?> { flex: 1 1 auto; min-width: 0; margin: 0 !important; padding: 0 !important; border: 0 !important; min-height: 0 !important; }
<?= $sel(' .facets-panel-title') ?> { margin: 0 !important; padding: 0 !important; }
<?= $sel(' .library-panel-toggle') ?> { min-height: 0; padding: 0; }
<?= $sel(' .facets-clear-all-btn') ?> { display: none !important; }
}
