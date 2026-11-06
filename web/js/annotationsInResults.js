/* global appBaseUrl, render_horizontal_bar_plot */
$(document).ready(() => {
    let pendingModalHtml = null;
    let modalRequestId = 0;
    let chartContext = null; // { typeId, typeLabel, labels, counts }

    function getQueryString() {
        let queryString = window.location.search;
        if (!queryString) {
            return null;
        }
        const space = $('#space_url_suffix').val();
        queryString += space ? `&space_url_suffix=${space}` : '';
        return queryString;
    }

    function loadingHtml() {
        return '<div class="text-center" style="padding: 30px;"><i class="fa fa-spinner fa-spin fa-2x grey-text"></i><p class="grey-text" style="margin-top: 15px;">Loading visualization data...</p></div>';
    }

    function capitalize(text) {
        const s = String(text || '');
        return s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
    }

    function topChartTitle(typeLabel) {
        return typeLabel ? `Top ${typeLabel} in results` : 'Top annotations in results';
    }

    function extractContentAndInlineScripts(html) {
        const nodes = $.parseHTML(html, document, true) || [];
        const contentNodes = [];
        const inlineScripts = [];

        nodes.forEach(node => {
            if (node && node.nodeName && node.nodeName.toLowerCase() === 'script') {
                if (!(node.getAttribute && node.getAttribute('src'))) {
                    inlineScripts.push(node.textContent || node.innerText || '');
                }
                return;
            }
            contentNodes.push(node);
        });

        return { contentNodes, inlineScripts };
    }

    function fillAnnotationsModal(html) {
        const $body = $('#top-annotations-modal .modal-body');
        const { contentNodes, inlineScripts } = extractContentAndInlineScripts(html);
        $body.empty().append(contentNodes);
        inlineScripts.forEach(code => {
            if (code && String(code).trim() !== '') {
                $.globalEval(code);
            }
        });
        setTimeout(() => {
            if (typeof Chart === 'undefined') {
                return;
            }
            $body.find('canvas').each(function () {
                const instance = typeof Chart.getChart === 'function' ? Chart.getChart(this) : null;
                if (instance) {
                    instance.resize();
                    instance.update('none');
                }
            });
        }, 100);
    }

    function openAnnotationsModal(title) {
        pendingModalHtml = null;
        $('#annotationModalLabel').text(title);
        $('#top-annotations-modal .modal-body').html(loadingHtml());
        if (!$('#top-annotations-modal').hasClass('in')) {
            $('#top-annotations-modal').modal('show');
        }
    }

    function deliverModalHtml(html, requestId) {
        if (requestId !== modalRequestId) {
            return;
        }
        if ($('#top-annotations-modal').hasClass('in')) {
            pendingModalHtml = null;
            fillAnnotationsModal(html);
            return;
        }
        pendingModalHtml = html;
    }

    function deliverError(requestId) {
        if (requestId !== modalRequestId) {
            return;
        }
        deliverModalHtml('<p class="text-danger">Error loading data.</p>', requestId);
    }

    function buildTopChartHtml(data) {
        const labels = data.labels || [];
        const counts = data.counts || [];
        if (!labels.length) {
            return '<p class="grey-text" style="margin: 12px 0;">No annotations found for this type in the current results.</p>';
        }

        return '<p class="grey-text annotation-chart-hint">Click a bar to view evolution charts for that annotation.</p>'
            + '<div class="annotation-top-chart-wrap" style="position:relative; width:100%;">'
            + '<canvas id="annotation-top-horizontal-bar"></canvas>'
            + '</div>'
            + `<script>
                (function () {
                    var labels = ${JSON.stringify(labels)};
                    var counts = ${JSON.stringify(counts)};
                    if (typeof render_horizontal_bar_plot === 'function') {
                        render_horizontal_bar_plot(
                            'annotation-top-horizontal-bar',
                            labels,
                            counts,
                            'Papers',
                            {
                                xAxisLabel: 'Number of research products',
                                highlightOnHover: true,
                                onBarClick: function (idx, label) {
                                    $(document).trigger('annotation-chart:pick', {
                                        name: label,
                                        typeId: ${JSON.stringify(String(data.typeId))}
                                    });
                                }
                            }
                        );
                    }
                })();
            <\/script>`;
    }

    function showTopAnnotationsChart(typeId, typeLabel) {
        const queryString = getQueryString();
        if (!queryString || !typeId) {
            return;
        }

        const requestId = ++modalRequestId;
        openAnnotationsModal(topChartTitle(typeLabel));
        chartContext = { typeId: String(typeId), typeLabel: typeLabel || '' };

        $.ajax({
            url: `${appBaseUrl}/site/get-top-annotations-chart${queryString}`,
            type: 'GET',
            dataType: 'json',
            data: {
                annotation_type_id: typeId,
                type_label: typeLabel || '',
                limit: 10,
            },
            success: function (data) {
                chartContext = {
                    typeId: String(data.type_id || typeId),
                    typeLabel: data.type_label || typeLabel || '',
                    labels: data.labels || [],
                    counts: data.counts || [],
                };
                deliverModalHtml(buildTopChartHtml(chartContext), requestId);
            },
            error: function (xhr, status, error) {
                console.error('Error fetching top annotations chart:', error);
                deliverError(requestId);
            },
        });
    }

    function showAnnotationEvolution(annotationName, typeId) {
        const queryString = getQueryString();
        if (!queryString || !typeId || !annotationName) {
            return;
        }

        const savedChartContext = chartContext;
        const requestId = ++modalRequestId;
        openAnnotationsModal(`Annotation evolution for "${capitalize(annotationName)}"`);

        $.ajax({
            url: `${appBaseUrl}/site/get-top-annotation-evolution${queryString}`,
            type: 'GET',
            data: {
                annotation_type_id: typeId,
                annotation_label: annotationName,
            },
            success: function (data) {
                let html = data;
                if (savedChartContext) {
                    const backLabel = $('<div>').text(savedChartContext.typeLabel || 'annotations').html();
                    html = '<button type="button" class="btn btn-default btn-sm js-annotation-chart-back" style="margin-bottom: 12px;">'
                        + '<i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Back to top '
                        + backLabel
                        + '</button>'
                        + html;
                }
                deliverModalHtml(html, requestId);
            },
            error: function (xhr, status, error) {
                console.error('Error fetching annotation evolution:', error);
                deliverError(requestId);
            },
        });
    }

    $('#top-annotations-modal').on('shown.bs.modal', () => {
        if (pendingModalHtml === null) {
            return;
        }
        const html = pendingModalHtml;
        pendingModalHtml = null;
        fillAnnotationsModal(html);
    });

    $('#top-annotations-modal').on('hidden.bs.modal', () => {
        pendingModalHtml = null;
        chartContext = null;
        $('#top-annotations-modal .modal-body').empty();
    });

    $(document).on('click', '.js-annotation-top-chart', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $item = $(this).closest('.facet-item');
        showTopAnnotationsChart(
            $item.data('value'),
            $item.data('label') || $item.find('.facet-item-label').text()
        );
    });

    $(document).on('annotation-chart:pick', function (e, payload) {
        if (!payload || !payload.name || !payload.typeId) {
            return;
        }
        showAnnotationEvolution(payload.name, payload.typeId);
    });

    $(document).on('click', '.js-annotation-chart-back', function (e) {
        e.preventDefault();
        if (!chartContext || !chartContext.typeId) {
            return;
        }
        const requestId = ++modalRequestId;
        openAnnotationsModal(topChartTitle(chartContext.typeLabel));
        deliverModalHtml(buildTopChartHtml(chartContext), requestId);
    });
});
