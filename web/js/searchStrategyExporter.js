/**
 * BIP! Finder - Search Strategy Export UI
 *
 * Thin client: gathers query/filters, calls site/ajax-export-search-strategy,
 * and populates the export modal. Parsing/serialization runs on the server.
 */
(function ($) {
    'use strict';

    if (typeof $ === 'undefined') {
        return;
    }

    function csrfToken() {
        return $('meta[name="csrf-token"]').attr('content') ||
            (window.yii && window.yii.getCsrfToken ? window.yii.getCsrfToken() : '');
    }

    function appBase() {
        if (typeof window.appBaseUrl === 'string') {
            return window.appBaseUrl;
        }
        if (typeof appBaseUrl === 'string') {
            return appBaseUrl;
        }
        return '';
    }

    function copyTextToClipboard(text, buttonElement) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => showCopyFeedback(buttonElement))
                .catch(() => fallbackCopyText(text, buttonElement));
        } else {
            fallbackCopyText(text, buttonElement);
        }
    }

    function fallbackCopyText(text, buttonElement) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.top = '0';
        textArea.style.left = '0';
        textArea.style.position = 'fixed';
        textArea.style.opacity = '0';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            showCopyFeedback(buttonElement);
        } catch (err) {
            // Ignore
        }
        document.body.removeChild(textArea);
    }

    function showCopyFeedback(btn) {
        if (!btn) {
            return;
        }
        const $btn = $(btn);
        const originalHtml = $btn.html();
        $btn.html('<i class="fa fa-check text-success"></i> Copied!');
        $btn.addClass('btn-success').removeClass('btn-default');
        setTimeout(() => {
            $btn.html(originalHtml);
            $btn.removeClass('btn-success').addClass('btn-default');
        }, 2000);
    }

    function checkedValues(nameNeedle) {
        const values = [];
        // Legacy named checkboxes.
        $(`#search-form input[type="checkbox"][name*="${nameNeedle}"]:checked`).each(function () {
            values.push(String($(this).val()));
        });
        // Readings/Finder facet pattern: enabled hidden input => selected.
        $(`#search-form input[type="hidden"][name="${nameNeedle}[]"], #search-form input[type="hidden"][name="${nameNeedle}"]`).each(function () {
            if (this.disabled) {
                return;
            }
            const v = String($(this).val() || '');
            if (v !== '' && values.indexOf(v) === -1) {
                values.push(v);
            }
        });
        return values;
    }

    function selectedFilterRadio(nameNeedle, fallback) {
        const checked = $(`#search-form input[name*="${nameNeedle}"]:checked`).val();
        if (checked !== undefined && checked !== null && checked !== '') {
            return checked;
        }
        // Impact filters may be condensed selects (Finder facets panel).
        const selected = $(`#search-form select[name="${nameNeedle}"], #search-form select[name*="[${nameNeedle}]"]`).val();
        if (selected !== undefined && selected !== null && selected !== '') {
            return selected;
        }
        return fallback;
    }

    function selectedTopicValues() {
        const values = [];
        $('#search-form input[name="topics[]"], #search-form input[name="topics"]').each(function () {
            const v = String($(this).val() || '').trim();
            if (v !== '') {
                values.push(v);
            }
        });
        return values;
    }

    function normalizePubmedTypes(raw) {
        if (raw === undefined || raw === null || raw === '') {
            return [];
        }
        const parts = Array.isArray(raw) ? raw : [raw];
        const values = [];
        parts.forEach(part => {
            String(part).split(',').forEach(token => {
                const v = token.trim();
                if (v !== '') {
                    values.push(v);
                }
            });
        });
        return values;
    }

    function selectedPubmedTypeValues() {
        const values = [];
        $('#search-form input[name="pubmed_types[]"], #search-form input[name="pubmed_types"], #filter-pubmed-types-hidden').each(function () {
            normalizePubmedTypes($(this).val()).forEach(v => {
                if (values.indexOf(v) === -1) {
                    values.push(v);
                }
            });
        });
        return values;
    }

    function gatherPageSearchContext() {
        const startYearVal = parseInt(String($('#start_year_input').val() || ''), 10) || 0;
        const endYearVal = parseInt(String($('#end_year_input').val() || ''), 10) || 0;

        let totalCount = 0;
        const $resultsHdr = $('.results-header');
        if ($resultsHdr.length) {
            const text = $resultsHdr.text().replace(/,/g, '');
            const m = text.match(/(\d+)\s+results/i);
            if (m && m[1]) {
                totalCount = parseInt(m[1], 10);
            }
        }

        return {
            start_year: startYearVal,
            end_year: endYearVal,
            type: checkedValues('type'),
            is_oa: checkedValues('is_oa'),
            pubmed_types: selectedPubmedTypeValues(),
            topics: selectedTopicValues(),
            popularity: selectedFilterRadio('popularity', 'all'),
            influence: selectedFilterRadio('influence', 'all'),
            impulse: selectedFilterRadio('impulse', 'all'),
            cc: selectedFilterRadio('cc', 'all'),
            ordering: String(
                $('#search-form select[name*="ordering"]').val()
                || selectedFilterRadio('ordering', 'popularity')
            ),
            totalResults: totalCount,
        };
    }

    function gatherSearchParams() {
        const searchParams = {};
        const formData = $('#search-form').serializeArray();
        formData.forEach(item => {
            if (!item.name || item.value === '' || item.name === '_csrf') {
                return;
            }
            let key = item.name;
            if (key.endsWith('[]')) {
                key = key.slice(0, -2);
            } else {
                const match = key.match(/\[([^\]]+)\]/);
                if (match) {
                    key = match[1];
                }
            }
            // Keep multi-select filters as arrays so URLs use type[]= / is_oa[]= / topics[]= / pubmed_types[]=
            if (key === 'pubmed_types') {
                if (!Array.isArray(searchParams.pubmed_types)) {
                    searchParams.pubmed_types = [];
                }
                normalizePubmedTypes(item.value).forEach(v => {
                    if (searchParams.pubmed_types.indexOf(v) === -1) {
                        searchParams.pubmed_types.push(v);
                    }
                });
                return;
            }
            const multiKeys = { type: true, is_oa: true, topics: true, annotations: true, provided_by: true };
            if (multiKeys[key] || item.name.endsWith('[]')) {
                if (!Array.isArray(searchParams[key])) {
                    searchParams[key] = searchParams[key] !== undefined ? [searchParams[key]] : [];
                }
                searchParams[key].push(item.value);
            } else if (searchParams[key]) {
                if (Array.isArray(searchParams[key])) {
                    searchParams[key].push(item.value);
                } else {
                    searchParams[key] = [searchParams[key], item.value];
                }
            } else {
                searchParams[key] = item.value;
            }
        });
        return searchParams;
    }

    function buildFinderSearchUrl(searchParams) {
        const target = `${appBase()}/site/index`;
        if (!searchParams) {
            return target;
        }
        const clean = {};
        Object.keys(searchParams).forEach(k => {
            const v = searchParams[k];
            if (v !== null && v !== undefined && v !== '' && !(Array.isArray(v) && v.length === 0)) {
                clean[k] = v;
            }
        });
        const qs = $.param(clean);
        return target + (qs ? `?${qs}` : '');
    }

    function gatherCurrentSearchStrategy() {
        const $searchInput = $('#search-form input[name*="keywords"]');
        const searchVal = $searchInput.val();
        const query = typeof searchVal === 'string' ? searchVal.trim() : String(searchVal || '').trim();
        const context = gatherPageSearchContext();
        const searchParams = gatherSearchParams();
        return {
            query,
            context,
            search_params: searchParams,
            finder_url: buildFinderSearchUrl(searchParams),
        };
    }

    function enrichContextFromStrategy(strategy) {
        const context = Object.assign({}, (strategy && strategy.context) || {});
        const searchParams = (strategy && strategy.search_params) || {};

        ['popularity', 'influence', 'impulse', 'cc', 'ordering'].forEach(key => {
            if ((context[key] === undefined || context[key] === null || context[key] === '')
                && searchParams[key] !== undefined && searchParams[key] !== null && searchParams[key] !== '') {
                context[key] = searchParams[key];
            }
        });

        if ((!context.type || context.type.length === 0) && searchParams.type) {
            context.type = Array.isArray(searchParams.type) ? searchParams.type : [searchParams.type];
        }
        if ((!context.is_oa || context.is_oa.length === 0) && searchParams.is_oa) {
            context.is_oa = Array.isArray(searchParams.is_oa) ? searchParams.is_oa : [searchParams.is_oa];
        }
        if ((!context.topics || context.topics.length === 0) && searchParams.topics) {
            context.topics = Array.isArray(searchParams.topics) ? searchParams.topics : [searchParams.topics];
        }
        if ((!context.pubmed_types || context.pubmed_types.length === 0) && searchParams.pubmed_types) {
            context.pubmed_types = normalizePubmedTypes(searchParams.pubmed_types);
        }
        if ((!context.start_year || context.start_year === 0) && searchParams.start_year) {
            context.start_year = parseInt(searchParams.start_year, 10) || 0;
        }
        if ((!context.end_year || context.end_year === 0) && searchParams.end_year) {
            context.end_year = parseInt(searchParams.end_year, 10) || 0;
        }

        return context;
    }

    function renderDifferences(containerSelector, differences, warnings) {
        const $container = $(containerSelector);
        $container.empty();

        if (warnings && warnings.length > 0) {
            const $warnBox = $('<div class="alert alert-warning"></div>');
            $warnBox.append('<strong><i class="fa fa-exclamation-triangle"></i> Warning:</strong><ul style="margin: 6px 0 0 18px; padding: 0;"></ul>');
            const $ul = $warnBox.find('ul');
            warnings.forEach(w => $ul.append($('<li></li>').text(w)));
            $container.append($warnBox);
        }

        if (differences && differences.length > 0) {
            const $diffBox = $('<div class="alert alert-warning"></div>');
            $diffBox.append('<strong><i class="fa fa-exclamation-triangle"></i> Differences from BIP! Finder:</strong><ul style="margin: 6px 0 0 18px; padding: 0;"></ul>');
            const $ul = $diffBox.find('ul');
            differences.forEach(d => $ul.append($('<li></li>').text(d)));
            $container.append($diffBox);
        }
    }

    function populateExportModal(result, finderUrl) {
        $('#export-methods-pre').text(result.methodsRecord || '');
        $('#export-pubmed-pre').text((result.translations && result.translations.pubmed && result.translations.pubmed.query) || '');
        $('#export-openalex-pre').text((result.translations && result.translations.openalex && result.translations.openalex.query) || '');
        $('#export-scopus-pre').text((result.translations && result.translations.scopus && result.translations.scopus.query) || '');
        $('#export-wos-pre').text((result.translations && result.translations.wos && result.translations.wos.query) || '');

        const t = result.translations || {};
        renderDifferences('#export-pubmed-diff', t.pubmed && t.pubmed.differences, t.pubmed && t.pubmed.warnings);
        renderDifferences('#export-openalex-diff', t.openalex && t.openalex.differences, t.openalex && t.openalex.warnings);
        renderDifferences('#export-scopus-diff', t.scopus && t.scopus.differences, t.scopus && t.scopus.warnings);
        renderDifferences('#export-wos-diff', t.wos && t.wos.differences, t.wos && t.wos.warnings);

        const jsonContent = (result.haddaway && result.haddaway.json) ? result.haddaway.json : '';
        $('#export-download-json-btn').data('json-content', jsonContent);

        if (finderUrl) {
            $('#export-search-again-btn').attr('href', finderUrl).show();
        } else {
            $('#export-search-again-btn').hide();
        }

        $('#exportSearchStrategyModal').modal('show');
    }

    function requestExport(query, context, finderUrl) {
        const postData = {
            query: query || '',
            context: JSON.stringify(context || {}),
        };
        const token = csrfToken();
        if (token) {
            postData._csrf = token;
        }

        return $.ajax({
            url: `${appBase()}/site/ajax-export-search-strategy`,
            type: 'POST',
            dataType: 'json',
            data: postData,
        }).done(res => {
            if (res && res.success) {
                populateExportModal(res, finderUrl || null);
            } else {
                window.alert((res && res.error) || 'Could not export the search strategy.');
            }
        }).fail(() => {
            window.alert('Could not export the search strategy. Please try again.');
        });
    }

    $(document).on('click', '.export-search-strategy-trigger', e => {
        e.preventDefault();
        const $searchInput = $('#search-form input[name*="keywords"]');
        const searchVal = $searchInput.val();
        const query = typeof searchVal === 'string' ? searchVal.trim() : String(searchVal || '').trim();
        const context = gatherPageSearchContext();
        // No "Search again" on Finder — user is already on the search.
        requestExport(query, context, null);
    });

    $(document).on('click', '.reading-list-strategy-trigger', function (e) {
        e.preventDefault();
        const raw = $(this).attr('data-strategy') || $(this).data('strategy');
        if (!raw) {
            return;
        }
        let strategy = raw;
        if (typeof strategy === 'string') {
            try {
                strategy = JSON.parse(strategy);
            } catch (err) {
                return;
            }
        }
        if (!strategy || !strategy.query) {
            return;
        }
        const context = enrichContextFromStrategy(strategy);
        const finderUrl = strategy.finder_url
            || (strategy.search_params ? buildFinderSearchUrl(strategy.search_params) : null);
        requestExport(strategy.query, context, finderUrl);
    });

    // Save results to BIP! Library (unchanged flow; strategy snapshot still client-built)
    $(document).on('click', '.save-results-library-trigger', e => {
        e.preventDefault();
        $('#save-library-error-msg').hide().empty();
        $('#save-library-loading').hide();
        $('#save-library-success').hide();
        $('#save-library-form-container').show();
        $('#save-library-submit-btn').show().prop('disabled', false);
        $('#save-library-open-list-btn').hide().attr('href', '#');
        $('#save-library-cancel-btn').text('Cancel');

        const $resultsHdr = $('.results-header');
        if ($resultsHdr.length) {
            const text = $resultsHdr.text().replace(/,/g, '');
            const m = text.match(/(\d+)\s+results/i);
            if (m && m[1]) {
                $('#save-library-count').text(Number(m[1]).toLocaleString());
            }
        }

        $('#saveResultsToLibraryModal').modal('show');
    });

    $(document).on('click', '#save-library-submit-btn', () => {
        const title = String($('#save-library-list-title').val() || '').trim();
        if (!title) {
            $('#save-library-error-msg').text('Please enter a title for the reading list.').show();
            $('#save-library-list-title').focus();
            return;
        }

        const description = String($('#save-library-list-description').val() || '').trim();
        const strategy = gatherCurrentSearchStrategy();

        $('#save-library-error-msg').hide().empty();
        $('#save-library-form-container').hide();
        $('#save-library-submit-btn').prop('disabled', true).hide();
        $('#save-library-loading').show();

        const postData = {
            title,
            description,
            search_strategy: JSON.stringify(strategy),
        };

        const formSerialized = $('#search-form').serializeArray();
        formSerialized.forEach(item => {
            if (item.name && item.name !== '_csrf' && !(item.name in postData)) {
                postData[item.name] = item.value;
            }
        });

        const token = csrfToken();
        if (token) {
            postData._csrf = token;
        }

        let queryString = window.location.search || '';
        const spaceVal = $('#space_url_suffix').val();
        if (spaceVal && !queryString.includes('space_url_suffix=')) {
            const joinChar = queryString ? '&' : '?';
            queryString = `${queryString}${joinChar}space_url_suffix=${encodeURIComponent(spaceVal)}`;
        }

        $.ajax({
            url: `${appBase()}/site/ajax-save-search-results-to-list${queryString}`,
            type: 'POST',
            dataType: 'json',
            data: postData,
        }).done(res => {
            $('#save-library-loading').hide();
            if (res && res.success) {
                $('#save-library-success-title').text(res.list_title || title);
                $('#save-library-success-count').text(res.count ? Number(res.count).toLocaleString() : '');
                $('#save-library-open-list-btn')
                    .attr('href', res.url || (`${appBase()}/library/list/${res.list_id}`))
                    .show();
                $('#save-library-success').show();
                $('#save-library-cancel-btn').text('Close');
            } else {
                $('#save-library-form-container').show();
                $('#save-library-submit-btn').show().prop('disabled', false);
                $('#save-library-error-msg').text(res && res.error ? res.error : 'Failed to save results.').show();
            }
        }).fail(xhr => {
            $('#save-library-loading').hide();
            $('#save-library-form-container').show();
            $('#save-library-submit-btn').show().prop('disabled', false);
            const msg = (xhr.responseJSON && xhr.responseJSON.error) || 'A network error occurred. Please try again.';
            $('#save-library-error-msg').text(msg).show();
        });
    });

    $(document).on('click', '.export-copy-btn', function () {
        const target = $(this).data('target');
        const text = target ? String($(target).text() || '') : '';
        copyTextToClipboard(text, this);
    });

    $(document).on('click', '#export-download-json-btn', function (e) {
        e.preventDefault();
        const content = $(this).data('json-content') || '';
        const blob = new Blob([content], { type: 'application/json;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'bip-finder-search-strategy.json';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    });

    // Dynamic visibility toggle for the search strategy button
    $(document).on('input change', '#search-form input[name*="keywords"]', function () {
        const hasKeywords = String($(this).val() || '').trim().length > 0;
        const $btns = $('.export-search-strategy-btn');
        if (hasKeywords) {
            $btns.show();
        } else {
            $btns.filter('.export-search-strategy-trigger').hide();
        }
    });
}(jQuery));
