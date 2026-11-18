/**
 * BIP sidebars: collapsible side panels (Library "Bookmarks & lists" / "Filters",
 * Finder "Filters", Scholar "Template" / "Sections").
 *
 * The state is kept as CSS classes on <html> (so it can be applied in <head>,
 * before the first paint) and persisted in localStorage, separately for
 * desktop (>= 992px) and mobile/tablet (< 992px) layouts:
 *   - lib-collapse-<panel> : the <panel> panel is collapsed
 *
 * Defaults: expanded on desktop, collapsed on mobile/tablet.
 *
 * Configuration through data attributes of the <script> tag:
 *   data-panels="a,b"       panels present on the page (toggled by [data-library-panel="a"])
 *   data-storage-key="..."  localStorage key (default: bipLibrarySidebarState)
 * Legacy attributes (Library/Finder), used when data-panels is absent:
 *   data-lists="1|0"  data-filters="1|0"
 */
(function () {
    'use strict';

    var script = document.currentScript;

    function attr(name) {
        return script ? script.getAttribute(name) : null;
    }

    var panels = [];
    var panelsAttr = attr('data-panels');
    if (panelsAttr !== null) {
        panels = panelsAttr.split(',').map(function (p) { return p.trim(); }).filter(Boolean);
    } else {
        if (attr('data-lists') === '1') { panels.push('lists'); }
        if (attr('data-filters') === '1') { panels.push('filters'); }
    }

    var cfg = {};
    panels.forEach(function (p) { cfg[p] = true; });

    var STORAGE_KEY = attr('data-storage-key') || 'bipLibrarySidebarState';
    var root = document.documentElement;
    var desktopQuery = window.matchMedia('(min-width: 992px)');

    function loadState() {
        var state = { desktop: {}, mobile: {} };
        panels.forEach(function (p) {
            state.desktop[p] = false;
            state.mobile[p] = true;
        });
        try {
            var saved = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || 'null');
            if (saved && typeof saved === 'object') {
                ['desktop', 'mobile'].forEach(function (mode) {
                    panels.forEach(function (panel) {
                        if (saved[mode] && typeof saved[mode][panel] === 'boolean') {
                            state[mode][panel] = saved[mode][panel];
                        }
                    });
                });
            }
        } catch (e) { /* storage unavailable or corrupted: fall back to defaults */ }
        return state;
    }

    var state = loadState();

    function saveState() {
        try {
            // Merge into what is stored, so panels absent from this page keep their saved state.
            var saved = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || 'null');
            if (!saved || typeof saved !== 'object') { saved = {}; }
            ['desktop', 'mobile'].forEach(function (mode) {
                if (!saved[mode] || typeof saved[mode] !== 'object') { saved[mode] = {}; }
                panels.forEach(function (p) { saved[mode][p] = state[mode][p]; });
            });
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(saved));
        } catch (e) { /* ignore (private mode, quota, ...) */ }
    }

    function currentMode() {
        return desktopQuery.matches ? 'desktop' : 'mobile';
    }

    function isCollapsed(panel) {
        return !!cfg[panel] && state[currentMode()][panel];
    }

    function apply() {
        panels.forEach(function (panel) {
            root.classList.toggle('lib-collapse-' + panel, isCollapsed(panel));
        });

        document.querySelectorAll('[data-library-panel]').forEach(function (btn) {
            var panel = btn.getAttribute('data-library-panel') || '';
            var collapsed = isCollapsed(panel);
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            btn.setAttribute('title', (collapsed ? 'Expand ' : 'Collapse ') + (btn.getAttribute('data-library-label') || 'panel'));
        });
    }

    // Apply right away (this script runs in <head>) to avoid a flash of the expanded layout.
    apply();

    document.addEventListener('DOMContentLoaded', apply);

    document.addEventListener('click', function (e) {
        var target = e.target;
        var button = (target instanceof Element) ? target.closest('[data-library-panel]') : null;
        if (!button) { return; }
        e.preventDefault();

        var panel = button.getAttribute('data-library-panel') || '';
        if (!cfg[panel]) { return; }

        var mode = currentMode();
        state[mode][panel] = !state[mode][panel];
        saveState();
        apply();
    });

    var onViewportChange = function () { apply(); };
    if (desktopQuery.addEventListener) {
        desktopQuery.addEventListener('change', onViewportChange);
    } else if (desktopQuery.addListener) {
        desktopQuery.addListener(onViewportChange); // older Safari
    }
})();
