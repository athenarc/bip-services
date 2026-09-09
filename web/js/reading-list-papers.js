(function ($) {
    'use strict';

    function csrfToken() {
        return $('meta[name="csrf-token"]').attr('content') ||
            (window.yii && window.yii.getCsrfToken ? window.yii.getCsrfToken() : '');
    }

    function postListAction(url, data) {
        return $.ajax({
            url: url,
            method: 'POST',
            dataType: 'json',
            data: $.extend({}, data, { _csrf: csrfToken() }),
        });
    }

    function currentReadingListId() {
        const raw = $('#current_reading_list_id').val();
        if (raw === undefined || raw === null || raw === '') {
            return 0;
        }
        return parseInt(String(raw), 10) || 0;
    }

    function formatCount(n) {
        try {
            return Number(n).toLocaleString();
        } catch (e) {
            return String(n);
        }
    }

    function updateResultsCountAfterRemove() {
        const $count = $('#readings-results-count');
        if (!$count.length) {
            return { total: 0, pageCount: 0 };
        }

        const pageSize = parseInt(String($count.data('page-size') || '20'), 10) || 20;
        let total = parseInt(String($count.data('total-count') || '0'), 10) || 0;
        total = Math.max(0, total - 1);
        $count.data('total-count', total);

        const pageCount = total === 0 ? 0 : Math.ceil(total / pageSize);
        let label = formatCount(total) + ' results';
        if (pageCount > 1) {
            label += ' (' + formatCount(pageCount) + ' pages)';
        }
        $count.find('.js-readings-results-label').text(label);

        // Page-number links stay until navigation; hide pager when only one page left.
        if (pageCount <= 1) {
            $('#readings-results-pager').empty();
        }

        return { total: total, pageCount: pageCount };
    }

    function goToPreviousPageOrReload() {
        const $count = $('#readings-results-count');
        const pageParam = String($count.data('page-param') || 'page');
        const url = new URL(window.location.href);
        const currentPage = parseInt(String(url.searchParams.get(pageParam) || '1'), 10) || 1;

        if (currentPage > 1) {
            if (currentPage === 2) {
                url.searchParams.delete(pageParam);
            } else {
                url.searchParams.set(pageParam, String(currentPage - 1));
            }
            window.location.href = url.toString();
            return;
        }

        window.location.reload();
    }

    function fadeOutPaper(paperId) {
        $('#res_' + paperId).fadeOut(200, function () {
            $(this).remove();
            const stats = updateResultsCountAfterRemove();
            const remainingOnPage = $('#results_tbl .panel').length;

            if (stats.total === 0 || remainingOnPage === 0) {
                goToPreviousPageOrReload();
            }
        });
    }

    $(document).on('change', '.js-reading-list-paper-toggle', function (e) {
        e.stopPropagation();
        const $input = $(this);
        const listId = parseInt(String($input.data('reading-list-id') || '0'), 10);
        const paperId = parseInt(String($input.data('paper-id') || '0'), 10);
        if (!listId || !paperId) {
            return;
        }

        const checked = $input.is(':checked');
        const url = appBaseUrl + (checked
            ? '/library/add-paper-to-reading-list'
            : '/library/remove-paper-from-reading-list');

        $input.prop('disabled', true);
        postListAction(url, {
            reading_list_id: listId,
            paper_id: paperId,
        }).done(function () {
            // On a list page, unchecking the current list removes the paper from view.
            if (!checked && listId === currentReadingListId()) {
                fadeOutPaper(paperId);
            }
        }).fail(function () {
            $input.prop('checked', !checked);
        }).always(function () {
            $input.prop('disabled', false);
        });
    });

    // Keep dropdown open while toggling checkboxes
    $(document).on('click', '.reading-list-paper-menu', function (e) {
        e.stopPropagation();
    });

    // Explicit "Remove from this list" (list page bookmark menu)
    $(document).on('click', '.js-bookmark-remove-from-list', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $link = $(this);
        const listId = parseInt(String($link.data('reading-list-id') || '0'), 10);
        const paperId = parseInt(String($link.data('paper-id') || '0'), 10);
        if (!listId || !paperId) {
            return;
        }

        $link.addClass('disabled').css('pointer-events', 'none');
        postListAction(appBaseUrl + '/library/remove-paper-from-reading-list', {
            reading_list_id: listId,
            paper_id: paperId,
        }).done(function () {
            // Uncheck the matching list checkbox if present
            $('.js-reading-list-paper-toggle[data-reading-list-id="' + listId + '"][data-paper-id="' + paperId + '"]')
                .prop('checked', false);
            if (listId === currentReadingListId()) {
                fadeOutPaper(paperId);
            }
        }).fail(function () {
            $link.removeClass('disabled').css('pointer-events', '');
        });
    });
})(jQuery);
