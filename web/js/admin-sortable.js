/**
 * Admin drag-to-order lists, saved on drop (like the Library sidebar lists).
 *
 * Markup:
 *   <ul data-admin-sortable data-sort-url="/admin/reorder-elements?template_id=3">
 *     <li data-id="12"><span class="admin-drag-handle">…</span> …</li>
 *   </ul>
 *
 * On drop the ids are posted as `ids[]`. On failure the list goes back to its
 * previous order and the server message is shown. Requires SortableJS.
 */
(function ($) {
    'use strict';

    function showStatus(message, isError) {
        let $status = $('#admin-sort-status');
        if (!$status.length) {
            $status = $('<div id="admin-sort-status" class="admin-sort-status" role="status" aria-live="polite"></div>')
                .appendTo('body');
        }
        $status
            .text(message)
            .toggleClass('is-error', !!isError)
            .addClass('is-visible');
        clearTimeout($status.data('timer'));
        $status.data('timer', setTimeout(() => { $status.removeClass('is-visible'); }, isError ? 5000 : 2000));
    }

    function currentIds(list) {
        return Array.from(list.querySelectorAll(':scope > [data-id]')).map(item => item.getAttribute('data-id'));
    }

    function restoreOrder(list, ids) {
        ids.forEach(id => {
            const item = list.querySelector(`:scope > [data-id="${CSS.escape(id)}"]`);
            if (item) { list.appendChild(item); }
        });
    }

    function initList(list) {
        const url = list.getAttribute('data-sort-url');
        const Sortable = /** @type {any} */ (window).Sortable;
        if (!url || typeof Sortable === 'undefined') { return; }

        let orderBeforeDrag = currentIds(list);

        Sortable.create(list, {
            handle: '.admin-drag-handle',
            draggable: '[data-id]',
            animation: 150,
            ghostClass: 'admin-sortable-ghost',
            chosenClass: 'admin-sortable-chosen',
            onStart: () => { orderBeforeDrag = currentIds(list); },
            onEnd: () => {
                const ids = currentIds(list);
                if (ids.join(',') === orderBeforeDrag.join(',')) { return; }

                list.classList.add('is-saving');
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: { ids: ids, _csrf: $('meta[name="csrf-token"]').attr('content') },
                    dataType: 'json',
                })
                    .done(res => {
                        if (res && res.success) {
                            showStatus(res.message || 'Order saved.', false);
                            list.dispatchEvent(new CustomEvent('admin-sortable:saved', { bubbles: true }));
                        } else {
                            restoreOrder(list, orderBeforeDrag);
                            showStatus((res && res.message) || 'The order could not be saved.', true);
                        }
                    })
                    .fail(() => {
                        restoreOrder(list, orderBeforeDrag);
                        showStatus('The order could not be saved.', true);
                    })
                    .always(() => { list.classList.remove('is-saving'); });
            },
        });
    }

    $(() => {
        document.querySelectorAll('[data-admin-sortable]').forEach(initList);
    });
})(jQuery);
