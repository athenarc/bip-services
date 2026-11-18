/**
 * Admin template editor (views/site/admin/profiles/template-editor.php):
 *  - opens the tab named in the URL hash (#elements, #settings, #feedback) and keeps
 *    the hash in sync, so redirects such as "Element saved" land on the right tab;
 *  - renumbers the element positions after a drag-to-order save.
 */
(function ($) {
    'use strict';

    $(() => {
        const $editor = $('#admin-template-editor');
        if (!$editor.length) { return; }

        const $tabs = $editor.find('.admin-editor-tabs a[data-toggle="tab"]');
        const hash = window.location.hash;

        if (hash && $tabs.filter(`[href="${hash}"]`).length) {
            $tabs.filter(`[href="${hash}"]`).tab('show');
        }

        $tabs.on('shown.bs.tab', function () {
            if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', $(this).attr('href'));
            }
        });

        $editor.on('admin-sortable:saved', '#admin-element-list', function () {
            $(this).children('[data-id]').each(function (index) {
                $(this).find('.admin-position').text(index + 1);
            });
        });
    });
})(jQuery);
