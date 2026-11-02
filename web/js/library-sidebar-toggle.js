/**
 * BIP Library: collapsible side panels ("Bookmarks & lists" and "Filters").
 *
 * The state is kept as CSS classes on <html> (so it can be applied in <head>,
 * before the first paint) and persisted in localStorage, separately for
 * desktop (>= 992px) and mobile/tablet (< 992px) layouts:
 *   - lib-collapse-lists   : the lists panel is collapsed
 *   - lib-collapse-filters : the filters panel is collapsed
 *
 * Defaults: expanded on desktop, collapsed on mobile/tablet.
 *
 * Which panels exist is passed through data attributes of the <script> tag:
 *   data-lists="1|0"  data-filters="1|0"
 */
(function () {
    'use strict';

    var script = document.currentScript;
    var cfg = {
        lists: !!script && script.getAttribute('data-lists') === '1',
        filters: !!script && script.getAttribute('data-filters') === '1'
    };

    var STORAGE_KEY = 'bipLibrarySidebarState';
    var root = document.documentElement;
    var desktopQuery = window.matchMedia('(min-width: 992px)');

    var defaults = {
        desktop: { lists: false, filters: false },
        mobile: { lists: true, filters: true }
    };

    function loadState() {
        var state = {
            desktop: { lists: defaults.desktop.lists, filters: defaults.desktop.filters },
            mobile: { lists: defaults.mobile.lists, filters: defaults.mobile.filters }
        };
        try {
            var saved = JSON.parse(window.localStorage.getItem(STORAGE_KEY) || 'null');
            if (saved && typeof saved === 'object') {
                ['desktop', 'mobile'].forEach(function (mode) {
                    ['lists', 'filters'].forEach(function (panel) {
                        if (saved[mode] && typeof saved[mode][panel] === 'boolean') {
                            state[mode][panel] = saved[mode][panel];
                        }
                    });
                });
            }
        } catch (e) { /* storage unavailable or corrupted: fall back to defaults */ }
        return state;
    }

    function saveState() {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch (e) { /* ignore (private mode, quota, ...) */ }
    }

    var state = loadState();

    function currentMode() {
        return desktopQuery.matches ? 'desktop' : 'mobile';
    }

    function isCollapsed(panel) {
        return !!cfg[panel] && state[currentMode()][panel];
    }

    function apply() {
        var listsCollapsed = isCollapsed('lists');
        var filtersCollapsed = isCollapsed('filters');

        root.classList.toggle('lib-collapse-lists', listsCollapsed);
        root.classList.toggle('lib-collapse-filters', filtersCollapsed);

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
