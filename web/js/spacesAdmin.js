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
        const isHopControl = $select.is('.js-hop-direction, .js-hop-rel, .js-hop-label');
        // Hop controls stay usable whenever graph DBs are set; entity mapping fields follow the toggle.
        const disabled = !graphDbReady() || (!isHopControl && !isGraphMappingEnabled($select));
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
        $group.find('.admin-graph-mapping').toggleClass('is-disabled', !enabled);
        const $row = $group.find('.js-graph-entity-fields');

        if (!enabled) {
            $row.find('.js-graph-entity').each(function () {
                destroySelect2($(this));
                fillSelectOptions($(this), graphSchema.entities || [], '');
            });
            setPropertyOptions($row, [], true);
            // Keep Path builder / Raw visible; builder still needs mapping fields to generate.
            const mode = $group.find('.js-query-mode-input:checked').val() || 'raw';
            setQueryMode($group, mode);
        } else {
            const mode = $group.find('.js-query-mode-input:checked').val() || 'builder';
            setQueryMode($group, mode);
        }

        $row.find(graphSelectSelector).each(function () {
            initGraphSelect($(this));
        });
    }

    // ---------- Annotation query path builder ----------
    const labelPattern = /^[A-Za-z_][A-Za-z0-9_]*$/;
    graphSchema.neighborsByKey = graphSchema.neighborsByKey || {};

    function escapeCypherProp(name) {
        return String(name).replace(/'/g, "\\'");
    }

    function readHops($group) {
        const hops = [];
        $group.find('.js-query-hop').each(function () {
            const direction = $(this).find('.js-hop-direction').val() || 'out';
            const rel = $(this).find('.js-hop-rel').val() || '';
            const label = $(this).find('.js-hop-label').val() || '';
            if (!rel && !label) {
                return;
            }
            hops.push({ direction, rel, label });
        });
        return hops;
    }

    function buildClientQuery($group) {
        const entity = $group.find('.js-graph-entity').val() || '';
        const idProp = $group.find('.js-graph-entity-identifier').val() || '';
        const labelProp = $group.find('.js-graph-entity-label').val() || '';
        const hops = readHops($group);
        const metadata = $group.find('.js-graph-metadata-fields').val() || [];

        if (!entity || !labelPattern.test(entity) || !idProp || !labelPattern.test(idProp) || !labelProp || !labelPattern.test(labelProp)) {
            return '';
        }

        if (entity !== 'Product' && hops.length === 0) {
            return '// Add hops until the path ends at Product';
        }

        if (hops.length > 0 && hops[hops.length - 1].label !== 'Product') {
            return '// Last hop must land on Product';
        }

        for (let i = 0; i < hops.length; i += 1) {
            if (!labelPattern.test(hops[i].rel) || !labelPattern.test(hops[i].label)) {
                return '// Complete each hop (relationship + entity)';
            }
        }

        let path = `(d:${ entity })`;
        let aliasIndex = 1;
        if (!(entity === 'Product' && hops.length === 0)) {
            hops.forEach((hop, i) => {
                const isLast = i === hops.length - 1;
                const alias = isLast ? 'p' : `n${ aliasIndex++ }`;
                if (hop.direction === 'in') {
                    path += `<-[:${ hop.rel }]-(${ alias }:${ hop.label })`;
                } else {
                    path += `-[:${ hop.rel }]->(${ alias }:${ hop.label })`;
                }
            });
        }
        path += '-[:HAS_PID]->(pid:Pid)';

        let dataArray;
        const fields = Array.isArray(metadata) ? metadata.filter((f) => labelPattern.test(f)) : [];
        if (!fields.length) {
            dataArray = "[key IN keys(d) | {label: key, value: coalesce(d[key], '')}]";
        } else {
            dataArray = '[' + fields.map((f) => (
                `{label: '${ escapeCypherProp(f) }', value: coalesce(d.${ f }, '')}`
            )).join(', ') + ']';
        }

        return [
            `MATCH ${ path }`,
            'WHERE pid.scheme = "doi" AND pid.value IN $dois',
            'RETURN pid.value AS doi,',
            '  COLLECT({',
            `    id: d.${ idProp },`,
            `    label: d.${ labelProp },`,
            `    data: ${ dataArray }`,
            '  }) AS data',
        ].join('\n');
    }

    function updateQueryPreview($group) {
        const cypher = buildClientQuery($group);
        $group.find('.js-query-preview').text(cypher || '');
        // Only write into the hidden textarea when the builder produced a complete query.
        // Incomplete previews must not wipe existing Raw Cypher (e.g. replication indicators).
        if (($group.find('.js-query-mode-input:checked').val() || 'raw') === 'builder'
            && cypher && !cypher.startsWith('//')) {
            $group.find('.js-query-textarea').val(cypher);
        }
    }

    function setQueryMode($group, mode) {
        const isBuilder = mode === 'builder';
        const $textarea = $group.find('.js-query-textarea');

        if (isBuilder && $group.data('raw-query-stash') === undefined) {
            $group.data('raw-query-stash', $textarea.val() || '');
        }

        $group.find('.js-query-mode-input').filter(`[value="${ mode }"]`).prop('checked', true);
        $group.find('.js-query-builder').toggle(isBuilder);
        $group.find('.js-query-raw').toggle(!isBuilder);

        if (isBuilder) {
            initHopSelects($group);
            refreshAllHopNeighbors($group);
            updateQueryPreview($group);
            return;
        }

        const stash = $group.data('raw-query-stash');
        if (typeof stash === 'string' && stash !== '') {
            $textarea.val(stash);
        }
        $group.removeData('raw-query-stash');
    }

    function hopSourceEntity($group, $hop) {
        const $prev = $hop.prevAll('.js-query-hop').first();
        if ($prev.length) {
            return $prev.find('.js-hop-label').val() || '';
        }
        return $group.find('.js-graph-entity').val() || '';
    }

    function neighborsCacheKey(entity, direction) {
        return `${ entity }|${ direction }`;
    }

    function neighborTargetsForRel(neighbors, rel) {
        const targets = [];
        const seenTarget = {};
        (neighbors || []).forEach((n) => {
            if (n.rel === rel && n.target && !seenTarget[n.target]) {
                seenTarget[n.target] = true;
                targets.push(n.target);
            }
        });
        return targets;
    }

    function refreshHopTargets($group, $hop, clearLabel) {
        const entity = hopSourceEntity($group, $hop);
        const direction = $hop.find('.js-hop-direction').val() || 'out';
        const $rel = $hop.find('.js-hop-rel');
        const $label = $hop.find('.js-hop-label');
        const rel = $rel.val() || '';
        const neighbors = graphSchema.neighborsByKey[neighborsCacheKey(entity, direction)] || [];
        const targets = rel ? neighborTargetsForRel(neighbors, rel) : [];
        const selectedLabel = clearLabel ? '' : $label.val();

        destroySelect2($label);
        fillSelectOptions($label, targets, selectedLabel);
        initGraphSelect($label);
        updateQueryPreview($group);
    }

    function loadHopNeighbors($group, $hop, clearSelection) {
        const entity = hopSourceEntity($group, $hop);
        const direction = $hop.find('.js-hop-direction').val() || 'out';
        const $rel = $hop.find('.js-hop-rel');
        const $label = $hop.find('.js-hop-label');

        if (!entity || !graphDbReady()) {
            destroySelect2($rel);
            destroySelect2($label);
            fillSelectOptions($rel, [], clearSelection ? '' : undefined);
            fillSelectOptions($label, [], clearSelection ? '' : undefined);
            initGraphSelect($rel);
            initGraphSelect($label);
            updateQueryPreview($group);
            return;
        }

        const key = neighborsCacheKey(entity, direction);
        const applyNeighbors = (neighbors) => {
            const rels = [];
            const seenRel = {};
            (neighbors || []).forEach((n) => {
                if (n.rel && !seenRel[n.rel]) {
                    seenRel[n.rel] = true;
                    rels.push(n.rel);
                }
            });
            const selectedRel = clearSelection ? '' : $rel.val();
            destroySelect2($rel);
            fillSelectOptions($rel, rels, selectedRel);
            initGraphSelect($rel);

            const rel = $rel.val();
            const targets = neighborTargetsForRel(neighbors, rel);
            const selectedLabel = clearSelection ? '' : $label.val();
            destroySelect2($label);
            fillSelectOptions($label, targets, selectedLabel);
            initGraphSelect($label);
            updateQueryPreview($group);
        };

        const cached = graphSchema.neighborsByKey[key];
        if (cached) {
            applyNeighbors(cached);
            return;
        }

        $.getJSON(graphSchema.neighborsUrl, Object.assign({
            entity,
            direction,
        }, graphDbParams()))
            .done((data) => {
                const neighbors = (data.results || []).map((r) => ({
                    rel: r.rel,
                    target: r.target,
                }));
                graphSchema.neighborsByKey[key] = neighbors;
                applyNeighbors(neighbors);
            })
            .fail(() => {
                applyNeighbors([]);
            });
    }

    function refreshAllHopNeighbors($group) {
        $group.find('.js-query-hop').each(function () {
            loadHopNeighbors($group, $(this), false);
        });
    }

    function initHopSelects($group) {
        $group.find('.js-hop-direction, .js-hop-rel, .js-hop-label').each(function () {
            initGraphSelect($(this));
        });
    }

    function reindexHops($group) {
        const indexMatch = ($group.find('.js-query-hops').data('index'));
        const annotationIndex = String(indexMatch);
        $group.find('.js-query-hop').each(function (hopIndex) {
            $(this).find('select').each(function () {
                const name = $(this).attr('name') || '';
                const updated = name.replace(
                    /SpacesAnnotations\[\d+]\[query_hops]\[\d+]/,
                    `SpacesAnnotations[${ annotationIndex }][query_hops][${ hopIndex }]`
                );
                $(this).attr('name', updated);
            });
        });
    }

    function addHop($group) {
        const $hops = $group.find('.js-query-hops');
        const annotationIndex = $hops.data('index');
        const hopIndex = $hops.find('.js-query-hop').length;
        const $hop = $(`
            <div class="admin-query-hop js-query-hop row">
                <div class="col-xs-3">
                    <label class="control-label">Direction</label>
                    <select class="form-control input-sm js-hop-direction" name="SpacesAnnotations[${ annotationIndex }][query_hops][${ hopIndex }][direction]">
                        <option value="out">Outgoing →</option>
                        <option value="in">Incoming ←</option>
                    </select>
                </div>
                <div class="col-xs-4">
                    <label class="control-label">Relationship</label>
                    <select class="form-control input-sm js-hop-rel" name="SpacesAnnotations[${ annotationIndex }][query_hops][${ hopIndex }][rel]">
                        <option value=""></option>
                    </select>
                </div>
                <div class="col-xs-4">
                    <label class="control-label">Next entity</label>
                    <select class="form-control input-sm js-hop-label" name="SpacesAnnotations[${ annotationIndex }][query_hops][${ hopIndex }][label]">
                        <option value=""></option>
                    </select>
                </div>
                <div class="col-xs-1">
                    <label class="control-label">&nbsp;</label>
                    <button type="button" class="btn btn-default btn-sm btn-block js-remove-hop" title="Remove hop">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        `);
        $hops.append($hop);
        initHopSelects($group);
        loadHopNeighbors($group, $hop, true);
        updateQueryPreview($group);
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
                // New annotation rows: update hop container index from form names.
                const name = $(item).find('.js-graph-entity').attr('name') || '';
                const match = name.match(/SpacesAnnotations\[(\d+)]/);
                if (match) {
                    $group.find('.js-query-hops').attr('data-index', match[1]);
                    reindexHops($group);
                }
                $group.find('.js-graph-mapping-enabled').prop('checked', false);
                $group.find('.js-query-mode-input[value="builder"]').prop('checked', true);
                setGraphMappingEnabled($group, false);
                return;
            }

            destroySelect2($row.find('.js-graph-entity'));
            fillSelectOptions($row.find('.js-graph-entity'), graphSchema.entities || [], '');
            initGraphSelect($row.find('.js-graph-entity'));
            setPropertyOptions($row, [], true);
        });

        $wrapper.on('beforeDelete', (e, item) => {
            $(item).find(`${ graphSelectSelector }, .js-hop-direction, .js-hop-rel, .js-hop-label`).each(function () {
                destroySelect2($(this));
            });
        });
    }

    $('#admin-spaces-editor').on('change', '.js-graph-entity', function () {
        const $row = $(this).closest('.js-graph-entity-fields');
        const $group = $(this).closest('.js-graph-mapping');
        loadEntityProperties($row, $(this).val(), true);
        if ($group.length && ($group.find('.js-query-mode-input:checked').val() || 'raw') === 'builder') {
            refreshAllHopNeighbors($group);
            updateQueryPreview($group);
        }
    });

    $('#admin-spaces-editor').on('change', '.js-graph-entity-property', function () {
        const $group = $(this).closest('.js-graph-mapping');
        if ($group.length && ($group.find('.js-query-mode-input:checked').val() || 'raw') === 'builder') {
            updateQueryPreview($group);
        }
    });

    $('#admin-spaces-editor').on('change', '.js-graph-mapping-enabled', function () {
        setGraphMappingEnabled($(this).closest('.js-graph-mapping'), this.checked);
    });

    $('#admin-spaces-editor').on('change', '.js-query-mode-input', function () {
        setQueryMode($(this).closest('.js-graph-mapping'), $(this).val());
    });

    $('#admin-spaces-editor').on('change', '.js-hop-direction', function () {
        const $group = $(this).closest('.js-graph-mapping');
        const $hop = $(this).closest('.js-query-hop');
        loadHopNeighbors($group, $hop, true);
        $hop.nextAll('.js-query-hop').each(function () {
            loadHopNeighbors($group, $(this), true);
        });
    });

    $('#admin-spaces-editor').on('change', '.js-hop-rel', function () {
        const $group = $(this).closest('.js-graph-mapping');
        const $hop = $(this).closest('.js-query-hop');
        // Keep the chosen relationship; only refresh targets for this hop.
        refreshHopTargets($group, $hop, true);
        $hop.nextAll('.js-query-hop').each(function () {
            loadHopNeighbors($group, $(this), true);
        });
    });

    $('#admin-spaces-editor').on('change', '.js-hop-label', function () {
        const $group = $(this).closest('.js-graph-mapping');
        const $hop = $(this).closest('.js-query-hop');
        $hop.nextAll('.js-query-hop').each(function () {
            loadHopNeighbors($group, $(this), true);
        });
        updateQueryPreview($group);
    });

    $('#admin-spaces-editor').on('click', '.js-add-hop', function () {
        addHop($(this).closest('.js-graph-mapping'));
    });

    $('#admin-spaces-editor').on('click', '.js-remove-hop', function () {
        const $group = $(this).closest('.js-graph-mapping');
        const $hops = $group.find('.js-query-hop');
        if ($hops.length <= 1) {
            const $hop = $(this).closest('.js-query-hop');
            destroySelect2($hop.find('.js-hop-rel'));
            destroySelect2($hop.find('.js-hop-label'));
            fillSelectOptions($hop.find('.js-hop-rel'), [], '');
            fillSelectOptions($hop.find('.js-hop-label'), [], '');
            $hop.find('.js-hop-direction').val('out');
            initHopSelects($group);
            loadHopNeighbors($group, $hop, true);
            updateQueryPreview($group);
            return;
        }
        $(this).closest('.js-query-hop').find('select').each(function () {
            destroySelect2($(this));
        });
        $(this).closest('.js-query-hop').remove();
        reindexHops($group);
        refreshAllHopNeighbors($group);
        updateQueryPreview($group);
    });

    $('#spaces-annotation_db, #spaces-graph_db_system').on('change', () => {
        graphSchema.propertiesByEntity = {};
        graphSchema.neighborsByKey = {};
        reloadEntities(true);
        $('#admin-spaces-editor .js-graph-mapping').each(function () {
            if (($(this).find('.js-query-mode-input:checked').val() || 'raw') === 'builder') {
                refreshAllHopNeighbors($(this));
                updateQueryPreview($(this));
            }
        });
    });

    $(dynamicFormSelector).each(function () {
        bindDynamicFormGraphSelects($(this));
    });

    initGraphSelects(document);

    $('#admin-spaces-editor .js-graph-mapping').each(function () {
        const $group = $(this);
        const mode = $group.find('.js-query-mode-input:checked').val() || 'raw';
        setQueryMode($group, mode);
    });
});
