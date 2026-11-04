$(document).ready(() => {
    let pendingModalHtml = null;
    let modalRequestId = 0;

    function getQueryString() {
        let queryString = window.location.search;

        // if no query string, do nothing
        if (!queryString) {
            return null;
        }

        // get space name from hidden input field
        const space = $('#space_url_suffix').val();

        // add space name to query string if it exists
        queryString += (space) ? `&space_url_suffix=${space}` : '';

        return queryString;
    }

    function loadingHtml() {
        return '<div class="text-center" style="padding: 30px;"><i class="fa fa-spinner fa-spin fa-2x grey-text"></i><p class="grey-text" style="margin-top: 15px;">Loading visualization data...</p></div>';
    }

    function extractContentAndInlineScripts(html) {
        const nodes = $.parseHTML(html, document, true) || [];
        const contentNodes = [];
        const inlineScripts = [];

        nodes.forEach(node => {
            if (node && node.nodeName && node.nodeName.toLowerCase() === 'script') {
                const src = node.getAttribute && node.getAttribute('src');
                if (!src) {
                    inlineScripts.push(node.textContent || node.innerText || '');
                }
                // External scripts are registered on the Finder page; skip re-injecting them.
                return;
            }
            contentNodes.push(node);
        });

        return { contentNodes, inlineScripts };
    }

    function fillTopTopicsModal(html) {
        const $body = $('#top-topics-modal .modal-body');
        const { contentNodes, inlineScripts } = extractContentAndInlineScripts(html);
        $body.empty().append(contentNodes);
        inlineScripts.forEach(code => {
            if (code && String(code).trim() !== '') {
                $.globalEval(code);
            }
        });
    }

    function openTopTopicsModal(title) {
        pendingModalHtml = null;
        $('#topicModalLabel').text(title);
        $('#top-topics-modal .modal-body').html(loadingHtml());
        $('#top-topics-modal').modal('show');
    }

    function deliverModalHtml(html, requestId) {
        if (requestId !== modalRequestId) {
            return;
        }
        // Charts measure container width; only render once the modal is fully visible.
        if ($('#top-topics-modal').hasClass('in')) {
            pendingModalHtml = null;
            fillTopTopicsModal(html);
            return;
        }
        pendingModalHtml = html;
    }

    function openSingleTopicEvolution(topicName) {
        const queryString = getQueryString();
        if (!queryString || !topicName) {
            return;
        }

        const requestId = ++modalRequestId;
        openTopTopicsModal(`Topic Statistics for "${topicName}" (Last 20 Years)`);

        $.ajax({
            url: `${appBaseUrl}/site/get-topic-evolution${queryString}`,
            type: 'GET',
            data: { selectedTopTopic: topicName },
            success: function (data) {
                deliverModalHtml(data, requestId);
            },
            error: function (xhr, status, error) {
                console.error('Error fetching topic details:', error);
                if (requestId !== modalRequestId) {
                    return;
                }
                deliverModalHtml('<p class="text-danger">Error loading data.</p>', requestId);
            },
        });
    }

    $('#top-topics-modal').on('shown.bs.modal', () => {
        if (pendingModalHtml === null) {
            return;
        }
        const html = pendingModalHtml;
        pendingModalHtml = null;
        fillTopTopicsModal(html);
    });

    $('#top-topics-modal').on('hidden.bs.modal', () => {
        pendingModalHtml = null;
        $('#top-topics-modal .modal-body').empty();
    });

    // Multi-topic evolution (header chart icon in Topics facet)
    $(document).on('click', '#visualize-topic-evolution-btn', function (e) {
        e.preventDefault();
        e.stopPropagation();

        const queryString = getQueryString();
        if (!queryString) {
            return;
        }

        const requestId = ++modalRequestId;
        openTopTopicsModal('Topic Evolution (Last 10 Years)');

        $.ajax({
            url: `${appBaseUrl}/site/get-top-topics-evolution${queryString}`,
            type: 'GET',
            success: function (data) {
                deliverModalHtml(data, requestId);
            },
            error: function (xhr, status, error) {
                console.error('Error fetching topic evolution:', error);
                if (requestId !== modalRequestId) {
                    return;
                }
                deliverModalHtml('<p class="text-danger">Error loading visualization data. Please try again.</p>', requestId);
            },
        });
    });

    // Single-topic evolution (per-row chart icon in Topics facet)
    $(document).on('click', '#finder-facets-panel .js-topic-evolution', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const topicName = String($(this).closest('.facet-item').data('value') || '').trim();
        openSingleTopicEvolution(topicName);
    });
});
