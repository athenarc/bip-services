/* global appBaseUrl, render_horizontal_bar_plot */
$(document).ready(() => {
    let pendingModalHtml = null;
    let pendingDirection = 'none';
    let modalRequestId = 0;
    let chartContext = null; // { typeId, typeLabel, labels, counts }
    let transitionTimer = null;

    const TRANSITION_MS = 280;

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

    function resizeCharts($body) {
        if (typeof Chart === 'undefined') {
            return;
        }
        $body.find('canvas').each(function () {
            const instance = typeof Chart.getChart === 'function' ? Chart.getChart(this) : null;
            if (instance) {
                instance.resize();
            }
        });
    }

    function mountPaneContent($pane, html) {
        const { contentNodes, inlineScripts } = extractContentAndInlineScripts(html);
        $pane.empty().append(contentNodes);
        inlineScripts.forEach(code => {
            if (code && String(code).trim() !== '') {
                $.globalEval(code);
            }
        });
    }

    function fillAnnotationsModal(html, direction) {
        const $body = $('#top-annotations-modal .modal-body');
        const dir = direction === 'forward' || direction === 'back' ? direction : 'none';

        if (transitionTimer) {
            clearTimeout(transitionTimer);
            transitionTimer = null;
        }

        const $current = $body.children('.annotation-viz-pane').first();

        const mountIncoming = () => {
            const $pane = $('<div class="annotation-viz-pane"></div>');
            if (dir === 'forward') {
                $pane.addClass('is-enter-forward');
            } else if (dir === 'back') {
                $pane.addClass('is-enter-back');
            }
            $body.empty().append($pane);
            mountPaneContent($pane, html);

            // Slide/fade in, then let Chart.js grow the bars.
            requestAnimationFrame(() => {
                $pane.addClass('is-visible')
                    .removeClass('is-enter-forward is-enter-back');
                setTimeout(() => resizeCharts($body), TRANSITION_MS + 40);
            });
        };

        if ($current.length && dir !== 'none') {
            $current
                .removeClass('is-visible is-enter-forward is-enter-back')
                .addClass(dir === 'forward' ? 'is-exit-forward' : 'is-exit-back');
            transitionTimer = setTimeout(mountIncoming, TRANSITION_MS);
            return;
        }

        mountIncoming();
    }

    function openAnnotationsModal(title) {
        pendingModalHtml = null;
        pendingDirection = 'none';
        $('#annotationModalLabel').text(title);
        if (!$('#top-annotations-modal').hasClass('in')) {
            $('#top-annotations-modal .modal-body').html(loadingHtml());
            $('#top-annotations-modal').modal('show');
            return;
        }
        // Keep current chart visible while the next view loads (smoother handoff).
    }

    function deliverModalHtml(html, requestId, direction) {
        if (requestId !== modalRequestId) {
            return;
        }
        const dir = direction || 'none';
        if ($('#top-annotations-modal').hasClass('in')) {
            pendingModalHtml = null;
            pendingDirection = 'none';
            fillAnnotationsModal(html, dir);
            return;
        }
        pendingModalHtml = html;
        pendingDirection = dir;
    }

    function deliverError(requestId) {
        if (requestId !== modalRequestId) {
            return;
        }
        deliverModalHtml('<p class="text-danger">Error loading data.</p>', requestId, 'none');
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
                    if (typeof render_horizontal_bar_plot !== 'function') {
                        return;
                    }
                    var chart = render_horizontal_bar_plot(
                        'annotation-top-horizontal-bar',
                        labels,
                        counts,
                        'Papers',
                        {
                            xAxisLabel: 'Number of research products',
                            highlightOnHover: true,
                            onBarClick: function (idx, label) {
                                // Flash the selected bar, then slide to evolution.
                                try {
                                    var ds = chart.data.datasets[0];
                                    var main = (getComputedStyle(document.documentElement)
                                        .getPropertyValue('--main-color') || '#278f89').trim();
                                    ds.backgroundColor = labels.map(function (_, i) {
                                        return i === idx ? main : 'rgba(148,163,184,0.25)';
                                    });
                                    ds.borderColor = labels.map(function (_, i) {
                                        return i === idx ? main : 'rgba(148,163,184,0.35)';
                                    });
                                    chart.update();
                                } catch (e) { /* ignore */ }
                                setTimeout(function () {
                                    $(document).trigger('annotation-chart:pick', {
                                        name: label,
                                        typeId: ${JSON.stringify(String(data.typeId))}
                                    });
                                }, 180);
                            }
                        }
                    );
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
                deliverModalHtml(buildTopChartHtml(chartContext), requestId, 'none');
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
                deliverModalHtml(html, requestId, 'forward');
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
        const dir = pendingDirection;
        pendingModalHtml = null;
        pendingDirection = 'none';
        fillAnnotationsModal(html, dir);
    });

    $('#top-annotations-modal').on('hidden.bs.modal', () => {
        if (transitionTimer) {
            clearTimeout(transitionTimer);
            transitionTimer = null;
        }
        pendingModalHtml = null;
        pendingDirection = 'none';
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
        deliverModalHtml(buildTopChartHtml(chartContext), requestId, 'back');
    });
});
