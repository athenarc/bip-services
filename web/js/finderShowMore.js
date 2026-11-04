/* global appBaseUrl */
(function ($) {
    'use strict';

    function appBase() {
        return (typeof appBaseUrl !== 'undefined' && appBaseUrl) ? appBaseUrl : '';
    }

    function formatCount(n) {
        try {
            return Number(n).toLocaleString();
        } catch (e) {
            return String(n);
        }
    }

    function buildRequestUrl(baseUrl, nextPage) {
        const params = new URLSearchParams(window.location.search || '');
        params.set('page', String(nextPage));
        if (!nextPage || nextPage < 1) {
            params.delete('page');
        }

        // Space suffix lives in the /search/<suffix> path, not always in the query string.
        if (!params.get('space_url_suffix')) {
            const fromInput = String($('#space_url_suffix').val() || '').trim();
            if (fromInput) {
                params.set('space_url_suffix', fromInput);
            }
        }

        const qs = params.toString();
        const url = baseUrl || `${appBase()}/site/ajax-finder-results`;
        return qs ? `${url}?${qs}` : url;
    }

    function setLoading($btn, loading) {
        $btn.prop('disabled', loading);
        $btn.find('.finder-show-more-label').toggle(!loading);
        $btn.find('.finder-show-more-loading').toggle(loading);
    }

    function appendPaperIds(ids) {
        const $btn = $('#summarizeBtn');
        if (!$btn.length || !Array.isArray(ids) || !ids.length) {
            return;
        }
        let existing = [];
        try {
            existing = JSON.parse($btn.attr('data-paper-ids') || '[]');
        } catch (e) {
            existing = [];
        }
        if (!Array.isArray(existing)) {
            existing = [];
        }
        const merged = existing.concat(ids);
        $btn.attr('data-paper-ids', JSON.stringify(merged));
    }

    function updateShowingCount() {
        const loaded = $('#finder-results-list .panel').length;
        $('#finder-results-loaded').text(formatCount(loaded));
    }

    $(document).on('click', '#finder-show-more', function () {
        const $btn = $(this);
        if ($btn.data('loading')) {
            return;
        }

        const nextPage = parseInt($btn.attr('data-next-page'), 10) || 2;
        const pageCount = parseInt($btn.attr('data-page-count'), 10) || 0;
        const url = buildRequestUrl($btn.attr('data-url'), nextPage);

        $btn.data('loading', true);
        setLoading($btn, true);

        $.ajax({
            url: url,
            method: 'GET',
            dataType: 'json',
        }).done(function (resp) {
            if (!resp || !resp.success) {
                window.alert((resp && resp.error) || 'Could not load more results.');
                return;
            }

            if (resp.html) {
                $('#finder-results-list').append(resp.html);
            }
            appendPaperIds(resp.paper_ids || []);
            updateShowingCount();

            const loadedPage = typeof resp.page === 'number' ? resp.page : (nextPage - 1);
            const hasMore = !!resp.has_more;
            const newPageCount = typeof resp.page_count === 'number' ? resp.page_count : pageCount;

            $btn.attr('data-next-page', String(loadedPage + 2)); // next 1-based page
            $btn.attr('data-page-count', String(newPageCount));
            if (typeof resp.total_count === 'number') {
                $btn.attr('data-total-count', String(resp.total_count));
                $('#finder-results-total').text(formatCount(resp.total_count));
            }

            if (!hasMore) {
                $btn.remove();
            }
        }).fail(function () {
            window.alert('Could not load more results. Please try again.');
        }).always(function () {
            $btn.data('loading', false);
            if ($btn.closest('body').length) {
                setLoading($btn, false);
            }
        });
    });
}(jQuery));
