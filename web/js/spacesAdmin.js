$(document).ready(() => {
    $('select#spaces-ordering, select#spaces-relevance').on('change', () => {
    // Get the selected value of ordering
        const orderingValue = $('select#spaces-ordering').val();

        // when ordering is year, relevance must be impact-only
        if (orderingValue === 'year') {
            $('select#spaces-relevance').val('impact');
        }
    });

    $('#spaces-logo_default').change(function () {
        // this will contain a reference to the checkbox
        if ($(this).val() == 1) {
            // the checkbox is now checked
            $('#spaces-logo_upload').attr('disabled', 'disabled');
            $('#spaces-logo_upload').closest('div').removeClass('has-success');
            // hide existing image
            $('#spaces-form_img').hide();
            // remove uploaded file
            $('#spaces-logo_upload').val('');
        } else {
            // the checkbox is now no longer checked
            $('#spaces-logo_upload').removeAttr('disabled');
            $('#spaces-form_img').show();
        }
    });

    $('#spaces-logo_upload').on('change', function () {
        if ($(this).val()) {
            $('#spaces-form_img').hide();
        } else {
            $('#spaces-form_img').show();
        }
    });

    // show button only if has_pubmed_types is checked
    $('#spaces-has_pubmed_types').on('change', function () {
        if ($(this).is(':checked')) {
            $('#spaces-pubmed-types-container').show();
        } else {
            $('#spaces-pubmed-types-container').hide();
            $('#spaces-pubmed-types-hidden').val('');
            // clear checkboxes inside modal
            $('.spaces-pubmed-type-checkbox').prop('checked', false);
            // Reset counter
            updatePubmedCounter();
        }
    }).trigger('change');


    $('#spacesPubmedTypesModal').on('show.bs.modal', () => {
        // read original saved values from hidden field
        let saved = $('#spaces-pubmed-types-hidden').val().split(',');
        if (saved.length === 1 && saved[0] === '') { saved = []; }

        // clear all checkboxes
        $('.spaces-pubmed-type-checkbox').prop('checked', false);

        // restore saved selections
        saved.forEach(val => {
            $(`.spaces-pubmed-type-checkbox[value="${ val }"]`).prop('checked', true);
        });
    });

    // Save selected checkboxes into hidden input
    $('#spacesSavePubmedTypes').on('click', () => {
        const selected = [];

        $('.spaces-pubmed-type-checkbox:checked').each(function () {
            selected.push($(this).val());
        });

        $('#spaces-pubmed-types-hidden').val(selected.join(','));
        updatePubmedCounter();
        $('#spacesPubmedTypesModal').modal('hide');
    });

    function updatePubmedCounter() {
        const count = $('.spaces-pubmed-type-checkbox:checked').length;
        $('#spaces-pubmed-types-count').text(count);
    }

    // When has_annotations_flag is unchecked, disable and uncheck enable_annotations_flag
    $('#spaces-has_annotations_flag').on('change', function () {
        $('#spaces-enable_annotations_flag')
            .prop('disabled', !this.checked)
            .prop('checked', false);
    });

    // ---------- Graph entity / property Select2s (annotations + synonym expansions) ----------
    const graphSchema = window.BIP_SPACES_GRAPH_SCHEMA || {};
    const graphSelectSelector = '.js-graph-entity, .js-graph-entity-property';
    const dynamicFormSelector = '.dynamicform_wrapper, .dynamicform_wrapper_synonyms';

    function graphDbParams() {
        return {
            annotation_db: $('#spaces-annotation_db').val() || '',
            graph_db_system: $('#spaces-graph_db_system').val() || '',
        };
    }

    function graphDbReady() {
        const p = graphDbParams();
        return p.annotation_db !== '' && p.graph_db_system !== '';
    }

    function destroySelect2($el) {
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
    }

    function normalizeSelected($select, selected) {
        const isMultiple = !!$select.prop('multiple');

        if (selected === undefined || selected === null) {
            const current = $select.val();
            if (isMultiple) {
                return Array.isArray(current) ? current : [];
            }
            return current || '';
        }

        if (isMultiple) {
            if (Array.isArray(selected)) {
                return selected.filter(Boolean);
            }
            if (selected === '') {
                return [];
            }
            return String(selected).split(',').map((s) => s.trim()).filter(Boolean);
        }

        return String(selected);
    }

    function fillSelectOptions($select, values, selected) {
        const isMultiple = !!$select.prop('multiple');
        const keep = normalizeSelected($select, selected);
        const keepList = isMultiple ? keep : (keep ? [keep] : []);
        const seen = {};
        $select.empty();

        if (!isMultiple) {
            $select.append($('<option>', { value: '', text: '' }));
        }

        (values || []).forEach((value) => {
            if (!value || seen[value]) {
                return;
            }
            seen[value] = true;
            $select.append($('<option>', { value, text: value }));
        });

        keepList.forEach((value) => {
            if (value && !seen[value]) {
                seen[value] = true;
                $select.append($('<option>', { value, text: value }));
            }
        });

        $select.val(isMultiple ? keepList : (keepList[0] || ''));
    }

    function isGraphMappingEnabled($el) {
        const $group = $el.closest('.js-graph-mapping');
        if (!$group.length) {
            return true; // synonym expansions have no mapping toggle
        }
        return $group.find('.js-graph-mapping-enabled').is(':checked');
    }

    function initGraphSelect($select) {
        destroySelect2($select);
        const isMultiple = !!$select.prop('multiple');
        const disabled = !graphDbReady() || !isGraphMappingEnabled($select);
        $select.prop('disabled', disabled);
        $select.select2({
            allowClear: true,
            width: '100%',
            multiple: isMultiple,
            placeholder: $select.data('placeholder')
                || $select.find('option[value=""]').text()
                || 'Select…',
            disabled,
        });
    }

    function initGraphSelects(ctx) {
        $(ctx).find(graphSelectSelector).each(function () {
            initGraphSelect($(this));
        });
    }

    function setGraphMappingEnabled($group, enabled) {
        $group.toggleClass('is-disabled', !enabled);
        const $row = $group.find('.js-graph-entity-fields');

        if (!enabled) {
            $row.find('.js-graph-entity').each(function () {
                destroySelect2($(this));
                fillSelectOptions($(this), graphSchema.entities || [], '');
            });
            setPropertyOptions($row, [], true);
        }

        $row.find(graphSelectSelector).each(function () {
            initGraphSelect($(this));
        });
    }

    function setPropertyOptions($row, values, clearSelection) {
        $row.find('.js-graph-entity-property').each(function () {
            const $select = $(this);
            const isMultiple = !!$select.prop('multiple');
            const selected = clearSelection ? (isMultiple ? [] : '') : $select.val();
            destroySelect2($select);
            fillSelectOptions($select, values, selected);
            initGraphSelect($select);
        });
    }

    function loadEntityProperties($row, entity, clearSelection) {
        if (!entity || !graphDbReady()) {
            setPropertyOptions($row, [], true);
            return;
        }

        const cached = (graphSchema.propertiesByEntity || {})[entity];
        if (cached) {
            setPropertyOptions($row, cached, clearSelection);
            return;
        }

        $.getJSON(graphSchema.propertiesUrl, Object.assign({ entity }, graphDbParams()))
            .done((data) => {
                const values = (data.results || []).map((r) => r.id);
                graphSchema.propertiesByEntity = graphSchema.propertiesByEntity || {};
                graphSchema.propertiesByEntity[entity] = values;
                setPropertyOptions($row, values, clearSelection);
            })
            .fail(() => {
                setPropertyOptions($row, [], clearSelection);
            });
    }

    function applyEntityOptions(values, clearSelection) {
        graphSchema.entities = values || [];
        $('#admin-spaces-editor .js-graph-entity').each(function () {
            const $entity = $(this);
            const $row = $entity.closest('.js-graph-entity-fields');
            const selected = clearSelection ? '' : $entity.val();
            destroySelect2($entity);
            fillSelectOptions($entity, graphSchema.entities, selected);
            initGraphSelect($entity);

            if (clearSelection || !selected) {
                setPropertyOptions($row, [], true);
            } else {
                loadEntityProperties($row, selected, false);
            }
        });
    }

    function reloadEntities(clearSelection) {
        if (!graphDbReady()) {
            applyEntityOptions([], true);
            return;
        }

        $.getJSON(graphSchema.entitiesUrl, graphDbParams())
            .done((data) => {
                applyEntityOptions((data.results || []).map((r) => r.id), clearSelection);
            })
            .fail(() => {
                applyEntityOptions(graphSchema.entities || [], clearSelection);
            });
    }

    function bindDynamicFormGraphSelects($wrapper) {
        $wrapper.on('afterInsert', (e, item) => {
            const $group = $(item).find('.js-graph-mapping');
            const $row = $(item).find('.js-graph-entity-fields');
            if (!$row.length) {
                return;
            }

            if ($group.length) {
                $group.find('.js-graph-mapping-enabled').prop('checked', false);
                setGraphMappingEnabled($group, false);
                return;
            }

            destroySelect2($row.find('.js-graph-entity'));
            fillSelectOptions($row.find('.js-graph-entity'), graphSchema.entities || [], '');
            initGraphSelect($row.find('.js-graph-entity'));
            setPropertyOptions($row, [], true);
        });

        $wrapper.on('beforeDelete', (e, item) => {
            $(item).find(graphSelectSelector).each(function () {
                destroySelect2($(this));
            });
        });
    }

    $('#admin-spaces-editor').on('change', '.js-graph-entity', function () {
        const $row = $(this).closest('.js-graph-entity-fields');
        loadEntityProperties($row, $(this).val(), true);
    });

    $('#admin-spaces-editor').on('change', '.js-graph-mapping-enabled', function () {
        setGraphMappingEnabled($(this).closest('.js-graph-mapping'), this.checked);
    });

    $('#spaces-annotation_db, #spaces-graph_db_system').on('change', () => {
        graphSchema.propertiesByEntity = {};
        reloadEntities(true);
    });

    $(dynamicFormSelector).each(function () {
        bindDynamicFormGraphSelects($(this));
    });

    initGraphSelects(document);
});
