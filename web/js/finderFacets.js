/* global FINDER_FACET_BOOTSTRAP */
(function ($) {
    'use strict';

    const INITIAL_LIMIT = 5;
    const EXPANDED_LIMIT = 40;
    const DYNAMIC_FACETS = { topics: true, pubmed_types: true };
    const state = {
        topics: { q: '', limit: INITIAL_LIMIT, hasMore: false },
        pubmed_types: { q: '', limit: INITIAL_LIMIT, hasMore: false },
    };
    let searchTimers = {};

    function appBase() {
        return (typeof appBaseUrl !== 'undefined' && appBaseUrl) ? appBaseUrl : '';
    }

    function facetsUrl() {
        return $('#finder-facets-panel').data('facets-url')
            || `${appBase()}/site/ajax-finder-facets`;
    }

    function selectedValues(facet) {
        const values = [];
        $(`#finder-facets-panel input[data-selected-facet="${facet}"]`).each(function () {
            if (this.disabled) {
                return;
            }
            const v = String($(this).val() || '');
            if (v !== '') {
                values.push(v);
            }
        });
        return values;
    }

    function syncSelectedInputs(facet, selectedMap) {
        const $box = $(`.facet-row[data-dynamic-facet="${facet}"] .js-facet-selected-inputs`);
        $box.empty();
        Object.keys(selectedMap).forEach(value => {
            $box.append(
                $('<input type="hidden" />')
                    .attr('name', `${facet}[]`)
                    .attr('value', value)
                    .attr('data-selected-facet', facet)
            );
        });
    }

    function currentQueryString() {
        // Use the results URL, not form serialize. Empty clear-tokens like type[0]=
        // (which override space defaults) are in the URL but dropped by serialize(),
        // which would re-apply space type/is_oa defaults and disagree with the hit count.
        let params = window.location.search.replace(/^\?/, '');
        const space = $('#space_url_suffix').val();
        if (space && !/(?:^|&)space_url_suffix=/.test(params)) {
            params += (params ? '&' : '') + 'space_url_suffix=' + encodeURIComponent(space);
        }
        return params;
    }

    function renderItems(facet, options, selectedMap) {
        const $list = $(`.js-facet-items[data-facet="${facet}"]`);
        $list.empty();

        const seen = {};
        // Selected first (even if not in Solr top-N).
        Object.keys(selectedMap).forEach(value => {
            seen[value] = true;
            $list.append(itemHtml(facet, {
                value,
                label: selectedMap[value],
                count: null,
            }, true));
        });

        (options || []).forEach(opt => {
            const value = String(opt.value);
            if (seen[value]) {
                // Update count on selected row if present.
                const $count = $list.find(`.facet-item[data-value="${cssEscape(value)}"] .facet-item-count`);
                if ($count.length && opt.count != null) {
                    $count.text(Number(opt.count).toLocaleString());
                }
                return;
            }
            $list.append(itemHtml(facet, opt, false));
        });

        if ($list.children().length === 0) {
            $list.append('<span class="empty-facet-msg text-muted">No matching options</span>');
        }

        // Selection is now carried by per-item hidden inputs (readings-style).
        syncSelectedInputs(facet, {});
    }

    function cssEscape(value) {
        if (window.CSS && typeof window.CSS.escape === 'function') {
            return window.CSS.escape(value);
        }
        return String(value).replace(/"/g, '\\"');
    }

    function itemHtml(facet, opt, checked) {
        const value = String(opt.value);
        const label = String(opt.label || value);
        const countHtml = (opt.count != null)
            ? `<span class="facet-item-count">${Number(opt.count).toLocaleString()}</span>`
            : '<span class="facet-item-count"></span>';
        const vizHtml = (facet === 'topics')
            ? '<button type="button" class="facet-item-viz-btn js-topic-evolution" title="Visualize topic evolution" aria-label="Visualize topic evolution">'
                + '<i class="fa-solid fa-chart-column" aria-hidden="true"></i></button>'
            : '';
        const safeValue = $('<div>').text(value).html();
        return $(
            `<div class="facet-item${checked ? ' is-checked' : ''}" role="button" tabindex="0" data-facet="${facet}" data-value="${safeValue}" aria-pressed="${checked ? 'true' : 'false'}">` +
            `<div class="facet-checkbox-col">` +
            `<input type="checkbox" class="facet-checkbox" ${checked ? 'checked' : ''} tabindex="-1" aria-hidden="true" />` +
            `<input type="hidden" name="${facet}[]" value="${safeValue}" data-selected-facet="${facet}" ${checked ? '' : 'disabled'} />` +
            `</div>` +
            `<div class="facet-item-content"><span class="facet-item-label"></span><span class="facet-item-meta">${vizHtml}${countHtml}</span></div>` +
            `</div>`
        ).find('.facet-item-label').text(label).end();
    }

    function loadFacet(facet, opts) {
        opts = opts || {};
        const st = state[facet];
        if (!st) {
            return;
        }
        if (opts.resetLimit) {
            st.limit = INITIAL_LIMIT;
        }
        if (typeof opts.q === 'string') {
            st.q = opts.q;
        }

        const $row = $(`.facet-row[data-dynamic-facet="${facet}"]`);
        const $list = $row.find('.js-facet-items');
        const $moreRow = $row.find('.facet-toggle-row');
        // Preserve current selection while the list reloads.
        const selectedMap = buildSelectedMap(facet, []);
        syncSelectedInputs(facet, selectedMap);
        $list.html('<div class="facet-loading"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Loading…</div>');

        const params = currentQueryString();
        const url = `${facetsUrl()}?field=${encodeURIComponent(facet)}&limit=${st.limit}`
            + (st.q ? `&q=${encodeURIComponent(st.q)}` : '')
            + (params ? `&${params}` : '');

        return $.getJSON(url).done(res => {
            if (!res || !res.success) {
                $list.html('<span class="empty-facet-msg text-muted">Could not load facets</span>');
                $moreRow.hide();
                return;
            }
            st.hasMore = !!res.has_more;
            const nextSelected = buildSelectedMap(facet, res.options || []);
            renderItems(facet, res.options || [], nextSelected);
            $moreRow.toggle(st.hasMore);
            $row.find('.js-facet-more').text('Show more');
        }).fail(() => {
            $list.html('<span class="empty-facet-msg text-muted">Could not load facets</span>');
            $moreRow.hide();
        });
    }

    function buildSelectedMap(facet, options) {
        const labelsByValue = {};
        (options || []).forEach(opt => {
            labelsByValue[String(opt.value)] = String(opt.label || opt.value);
        });
        if (facet === 'pubmed_types' && window.FINDER_FACET_BOOTSTRAP && FINDER_FACET_BOOTSTRAP.pubmedLabels) {
            Object.keys(FINDER_FACET_BOOTSTRAP.pubmedLabels).forEach(k => {
                labelsByValue[String(k)] = String(FINDER_FACET_BOOTSTRAP.pubmedLabels[k]);
            });
        }
        // Prefer labels already painted on items.
        $(`.js-facet-items[data-facet="${facet}"] .facet-item`).each(function () {
            const v = String($(this).data('value'));
            const label = $(this).find('.facet-item-label').text();
            if (v && label) {
                labelsByValue[v] = label;
            }
        });
        const map = {};
        selectedValues(facet).forEach(v => {
            map[v] = labelsByValue[v] || v;
        });
        return map;
    }

    function toggleFacetItem($item) {
        if ($item.hasClass('is-disabled') || $item.attr('aria-disabled') === 'true') {
            return;
        }
        const facet = String($item.data('facet') || '');
        const $hidden = $item.find('input[type="hidden"]').first();
        if (!$hidden.length || !facet) {
            return;
        }

        // Readings-style: disabled hidden input => not selected.
        const willSelect = $hidden.prop('disabled') === true;
        $hidden.prop('disabled', !willSelect);
        $item
            .toggleClass('is-checked', willSelect)
            .attr('aria-pressed', willSelect ? 'true' : 'false');
        $item.find('.facet-checkbox').prop('checked', willSelect);

        if (DYNAMIC_FACETS[facet]) {
            // Keep bootstrap box empty; selection lives on the items.
            syncSelectedInputs(facet, {});
        }

        $('#search-form').submit();
    }

    function clearFacet(facet) {
        if (facet === 'impact') {
            $('#finder-facets-panel select.finder-impact-facet').val('all');
            return;
        }
        if (facet === 'years') {
            $('#start_year_input, #end_year_input').val('');
            $('#years_error').hide();
            $('#years_form_group').removeClass('has-error');
            $('#years_form_group .years-field-row').removeClass('is-active');
            return;
        }

        const $items = $(`#finder-facets-panel .facet-item[data-facet="${facet}"]`);
        $items
            .removeClass('is-checked')
            .attr('aria-pressed', 'false')
            .find('.facet-checkbox').prop('checked', false);
        $items.find('input[type="hidden"]').prop('disabled', true);

        if (DYNAMIC_FACETS[facet]) {
            syncSelectedInputs(facet, {});
        }

        // Clearing annotation types also clears nested enrichment values.
        if (facet === 'annotations') {
            const $nested = $('#finder-facets-panel .facet-item[data-facet="annotation_values"]');
            $nested
                .removeClass('is-checked')
                .attr('aria-pressed', 'false')
                .find('.facet-checkbox').prop('checked', false);
            $nested.find('input[type="hidden"]').prop('disabled', true);
        }
    }

    function selectedAnnotationValueMap($children) {
        const map = {};
        $children.find('.facet-item[data-facet="annotation_values"]').each(function () {
            const $item = $(this);
            const $hidden = $item.find('input[type="hidden"]').first();
            if ($hidden.length && !$hidden.prop('disabled')) {
                map[String($item.data('value'))] = String($item.data('label') || $item.find('.facet-item-label').text());
            }
        });
        return map;
    }

    function annotationValueItemHtml(opt, checked) {
        const value = String(opt.value);
        const label = String(opt.label || value);
        const countHtml = (opt.count != null)
            ? `<span class="facet-item-count">${Number(opt.count).toLocaleString()}</span>`
            : '<span class="facet-item-count"></span>';
        const safeValue = $('<div>').text(value).html();
        const safeLabel = $('<div>').text(label).html();
        return (
            `<div class="facet-item facet-item-nested${checked ? ' is-checked' : ''}" role="button" tabindex="0"`
            + ` data-facet="annotation_values" data-value="${safeValue}" data-label="${safeLabel}"`
            + ` aria-pressed="${checked ? 'true' : 'false'}">`
            + `<div class="facet-checkbox-col">`
            + `<input type="checkbox" class="facet-checkbox" ${checked ? 'checked' : ''} tabindex="-1" aria-hidden="true" />`
            + `<input type="hidden" name="annotation_values[]" value="${safeValue}" ${checked ? '' : 'disabled'} />`
            + `</div>`
            + `<div class="facet-item-content"><span class="facet-item-label">${safeLabel}</span>`
            + `<span class="facet-item-meta">${countHtml}</span></div>`
            + `</div>`
        );
    }

    function loadAnnotationTypeValues($group, opts) {
        opts = opts || {};
        const typeId = String($group.data('annotation-type') || '');
        const $children = $group.find('.facet-annotation-children');
        if (!typeId || !$children.length) {
            return;
        }

        const limit = opts.limit || INITIAL_LIMIT;
        const selectedMap = selectedAnnotationValueMap($children);
        $children.attr('data-loaded', '0');
        $children.find('.js-ann-values-more, .facet-loading, .empty-facet-msg').remove();
        // Keep selected rows; replace the rest after fetch.
        $children.find('.facet-item[data-facet="annotation_values"]').each(function () {
            const v = String($(this).data('value'));
            if (!Object.prototype.hasOwnProperty.call(selectedMap, v)) {
                $(this).remove();
            }
        });
        $children.append('<div class="facet-loading"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Loading…</div>');

        const params = currentQueryString();
        const url = `${facetsUrl()}?field=annotation_values&type_id=${encodeURIComponent(typeId)}&limit=${limit}`
            + (params ? `&${params}` : '');

        return $.getJSON(url).done(res => {
            $children.find('.facet-loading').remove();
            if (!res || !res.success) {
                $children.append('<span class="empty-facet-msg text-muted">Could not load annotations</span>');
                return;
            }
            const seen = {};
            Object.keys(selectedMap).forEach(v => { seen[v] = true; });
            (res.options || []).forEach(opt => {
                const value = String(opt.value);
                if (seen[value]) {
                    const $existing = $children.find(`.facet-item[data-value="${cssEscape(value)}"]`);
                    if ($existing.length && opt.count != null) {
                        $existing.find('.facet-item-count').text(Number(opt.count).toLocaleString());
                    }
                    return;
                }
                seen[value] = true;
                $children.append(annotationValueItemHtml(opt, false));
            });
            if ($children.find('.facet-item[data-facet="annotation_values"]').length === 0) {
                $children.append('<span class="empty-facet-msg text-muted">No annotations in results</span>');
            }
            $children.find('.js-ann-values-more').remove();
            if (res.has_more) {
                $children.append(
                    '<div class="facet-toggle-row">'
                    + `<button type="button" class="btn btn-link facet-see-more-link js-ann-values-more" data-type-id="${typeId}">Show more</button>`
                    + '</div>'
                );
            }
            $children.attr('data-loaded', '1').attr('data-limit', String(limit));
        }).fail(() => {
            $children.find('.facet-loading').remove();
            $children.append('<span class="empty-facet-msg text-muted">Could not load annotations</span>');
        });
    }

    function toggleAnnotationTypeExpand($btn) {
        const $group = $btn.closest('.facet-annotation-group');
        const $children = $group.find('.facet-annotation-children');
        const willOpen = !$children.hasClass('is-open');
        $btn.toggleClass('is-expanded', willOpen).attr('aria-expanded', willOpen ? 'true' : 'false');
        $btn.attr('title', willOpen ? 'Collapse' : 'Expand');
        $children.toggleClass('is-open', willOpen);
        if (willOpen) {
            $children.prop('hidden', false);
            if ($children.attr('data-loaded') !== '1') {
                loadAnnotationTypeValues($group, { limit: INITIAL_LIMIT });
            }
        } else {
            $children.prop('hidden', true);
        }
    }

    function loadEnumCounts(facet) {
        const $row = $(`.facet-row[data-counts-facet="${facet}"]`);
        if (!$row.length) {
            return;
        }
        const params = currentQueryString();
        // Fixed enums are small; fetch enough buckets to cover all known options.
        const url = `${facetsUrl()}?field=${encodeURIComponent(facet)}&limit=20`
            + (params ? `&${params}` : '');

        return $.getJSON(url).done(res => {
            if (!res || !res.success) {
                return;
            }
            const counts = {};
            (res.options || []).forEach(opt => {
                counts[String(opt.value)] = Number(opt.count) || 0;
            });
            $row.find(`.facet-item[data-facet="${facet}"]`).each(function () {
                const $item = $(this);
                const value = String($item.data('value'));
                const count = Object.prototype.hasOwnProperty.call(counts, value) ? counts[value] : 0;
                const isChecked = $item.hasClass('is-checked');
                // Keep selected options clickable so they can be cleared even if count is 0.
                const disabled = count === 0 && !isChecked;
                $item.find('.facet-item-count').text(count.toLocaleString());
                $item
                    .toggleClass('is-disabled', disabled)
                    .attr('aria-disabled', disabled ? 'true' : 'false')
                    .attr('tabindex', disabled ? '-1' : '0');
                $item.find('.facet-checkbox').prop('disabled', disabled);
            });
        });
    }

    function init() {
        if (!$('#finder-facets-panel').length) {
            return;
        }

        ['topics', 'pubmed_types'].forEach(facet => {
            if ($(`.facet-row[data-dynamic-facet="${facet}"]`).length) {
                loadFacet(facet, { resetLimit: true });
            }
        });

        ['type', 'is_oa', 'annotations'].forEach(facet => {
            loadEnumCounts(facet);
        });

        // Auto-load children for annotation types that already have selected values.
        $('#finder-facets-panel .facet-annotation-group').each(function () {
            const $group = $(this);
            const $children = $group.find('.facet-annotation-children');
            if ($children.hasClass('is-open')) {
                loadAnnotationTypeValues($group, { limit: INITIAL_LIMIT });
            }
        });

        // Impact dropdowns still submit on change.
        $(document).on('change', '#finder-facets-panel select.finder-static-facet', function () {
            $('#search-form').submit();
        });

        $(document).on('input change', '#start_year_input, #end_year_input', function () {
            const hasVal = String($(this).val() || '').trim() !== '';
            $(this).closest('.years-field-row').toggleClass('is-active', hasVal);
        });

        // Whole facet row is the hit target (including the decorative checkbox), like readings.
        // Per-value viz / expand buttons are excluded so they can open their own UI instead.
        $(document).on('click', '#finder-facets-panel .facet-item[data-facet]', function (e) {
            if ($(e.target).closest('.js-topic-evolution, .js-annotation-top-chart, .js-annotation-type-expand').length) {
                return;
            }
            e.preventDefault();
            toggleFacetItem($(this));
        });

        $(document).on('keydown', '#finder-facets-panel .facet-item[data-facet]', function (e) {
            if ($(e.target).closest('.js-topic-evolution, .js-annotation-top-chart, .js-annotation-type-expand').length) {
                return;
            }
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleFacetItem($(this));
            }
        });

        $(document).on('click', '#finder-facets-panel .js-annotation-type-expand', function (e) {
            e.preventDefault();
            e.stopPropagation();
            toggleAnnotationTypeExpand($(this));
        });

        $(document).on('click', '#finder-facets-panel .js-ann-values-more', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const typeId = String($(this).data('type-id') || '');
            const $group = $(`#finder-facets-panel .facet-annotation-group[data-annotation-type="${cssEscape(typeId)}"]`);
            if (!$group.length) {
                return;
            }
            loadAnnotationTypeValues($group, { limit: EXPANDED_LIMIT });
        });

        $(document).on('click', '#finder-facets-panel .js-facet-more', function (e) {
            e.preventDefault();
            const facet = $(this).data('facet');
            if (!state[facet]) {
                return;
            }
            state[facet].limit = EXPANDED_LIMIT;
            loadFacet(facet);
        });

        $(document).on('click', '#finder-facets-panel .js-facet-search-toggle', function (e) {
            e.preventDefault();
            const facet = $(this).data('facet');
            const $btn = $(this);
            const $input = $(`#finder-facets-panel .js-facet-search[data-facet="${facet}"]`);
            const willOpen = !$input.hasClass('is-open');

            $input.toggleClass('is-open', willOpen);
            if (willOpen) {
                $input.prop('hidden', false);
            } else {
                $input.prop('hidden', true);
            }
            $btn.toggleClass('is-active', willOpen).attr('aria-expanded', willOpen ? 'true' : 'false');

            if (willOpen) {
                $input.trigger('focus');
                return;
            }

            // Closing clears any in-facet search filter.
            if (String($input.val() || '').trim() !== '') {
                $input.val('');
                if (state[facet]) {
                    state[facet].limit = INITIAL_LIMIT;
                    loadFacet(facet, { q: '', resetLimit: true });
                }
            }
        });

        $(document).on('input', '#finder-facets-panel .js-facet-search', function () {
            const facet = $(this).data('facet');
            const q = String($(this).val() || '').trim();
            clearTimeout(searchTimers[facet]);
            searchTimers[facet] = setTimeout(() => {
                if (!state[facet]) {
                    return;
                }
                state[facet].limit = INITIAL_LIMIT;
                loadFacet(facet, { q, resetLimit: true });
            }, 300);
        });

        $(document).on('click', '#finder-facets-panel .js-finder-clear-facet', function (e) {
            e.preventDefault();
            clearFacet($(this).data('facet'));
            $('#search-form').submit();
        });
    }

    $(init);
}(jQuery));
