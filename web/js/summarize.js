$(document).ready(function () {
    /**
     * Initialize a single summary instance (Finder/Readings or Contributions List).
     * Accepts a button element and optional listId (for per-list instances).
     */
    function initSummaryInstance($button, listId) {
        const isPerList = !!listId;
        const summaryMode = String($button.data('summaryMode') || 'collapse');
        const isModalMode = summaryMode === 'modal';
        const $summaryModal = isPerList
            ? $(`#summary-modal-${listId}`)
            : $('#summary-modal');

        const $summaryPanel = isPerList
            ? $(`#summary_panel_${listId}`)
            : $('#summary_panel');
        const $summaryCount = isPerList
            ? $(`#summary-count-${listId}`)
            : $('#summary-count');
        const $summaryMode = isPerList
            ? $(`#summary-mode-${listId}`)
            : $('#summary-mode');
        const $summaryModel = isPerList
            ? $(`#summary-model-${listId}`)
            : $('#summary-model');
        const $summaryText = isPerList
            ? $(`#summaryText-${listId}`)
            : $('#summaryText');
        const $summaryUsageInfo = isPerList
            ? $(`#summary-usage-info-${listId}`)
            : $('#summary-usage-info');
        const $summaryLoading = isPerList
            ? $(`#summaryLoading-${listId}`)
            : $('#summaryLoading');
        const $copySummaryWrapper = isPerList
            ? $(`#copy-summary-wrapper-${listId}`)
            : $('#copy-summary-wrapper');
        const $optionsBox = isPerList
            ? $(`#regenerate-summary-box-${listId}`)
            : $('#regenerate-summary-box');
        const $placeholder = isPerList
            ? $(`#summary-placeholder-${listId}`)
            : $('#summary-placeholder');
        const $copyBtn = isPerList
            ? $summaryPanel.find('.copy-summary-btn')
            : $('#copy-summary-btn');
        const $runBtn = isPerList
            ? $summaryPanel.find(`.regenerate-summary-btn[data-list-id="${listId}"]`)
            : $('#regenerate-summary-btn');

        if (!$button.length || !$summaryPanel.length) {
            return;
        }
        $copyBtn.tooltip();

        const allPaperIds = JSON.parse($button.attr('data-paper-ids') || '[]');
        const keywords = $button.attr('data-keywords') || '';
        const profileUserId = parseInt($button.attr('data-profile-user-id') || '0', 10) || 0;
        const profileName = String($button.attr('data-profile-name') || '').trim();
        const maxAvailable = allPaperIds.length;
        const summarizeThreshold = $button.data('threshold') || 20;
        const defaultLimit = Math.min(5, maxAvailable || 5);

        let quotaReached = false;
        let requestInFlight = false;
        let hasGenerated = false;

        if (maxAvailable > 0) {
            $summaryCount
                .attr({
                    min: 1,
                    max: Math.min(20, maxAvailable)
                })
                .val(Math.min(defaultLimit, maxAvailable));
        }

        checkQuotaOnLoad();

        function checkQuotaOnLoad() {
            $.get(`${appBaseUrl}/site/check-summary-quota`, response => {
                if (response.quotaReached) {
                    quotaReached = true;
                    $button
                        .prop('disabled', true)
                        .addClass('disabled')
                        .off('click')
                        .attr('title', `You have reached the daily limit of ${summarizeThreshold} uses for this feature.`);
                    $runBtn.prop('disabled', true);
                    $placeholder.hide();
                    $summaryText.html('<span class="text-danger">You have reached your daily quota for summarizations.</span>').show();
                }

                if (response.showQuota === false || (response.used !== undefined && response.limit !== undefined)) {
                    // Quota line alone before first run (no model line yet).
                    if (!hasGenerated) {
                        const showQuota = response.showQuota !== false
                            && response.used !== undefined
                            && response.limit !== undefined
                            && response.limit !== null;
                        if (showQuota) {
                            $summaryUsageInfo.html(
                                `You have used <b>${response.used}</b> out of <b>${response.limit}</b> AI Assistant attempts for today. Limit resets every 24 hours. `
                                + `Privacy policy <a href="${appBaseUrl}/site/data-policy" class="main-green" target="_blank" rel="noopener noreferrer">here</a>`
                            ).show();
                        }
                    } else {
                        updateUsageInfo(response);
                    }
                }
            });
        }

        function selectedModelLabel() {
            if ($summaryModel.length && $summaryModel.val()) {
                return String($summaryModel.find('option:selected').text() || '').trim();
            }
            return String($button.attr('data-ai-model-label') || '').trim();
        }

        function updateUsageInfo(response) {
            const modelLabel = selectedModelLabel();
            const modelLine = modelLabel
                ? `<div class="summary-model-info">This summary was generated with ${$('<div>').text(modelLabel).html()}.</div>`
                : '';
            const showQuota = response.showQuota !== false
                && response.used !== undefined
                && response.limit !== undefined
                && response.limit !== null;
            const quotaLine = showQuota
                ? `You have used <b>${response.used}</b> out of <b>${response.limit}</b> AI Assistant attempts for today. Limit resets every 24 hours. `
                    + `Privacy policy <a href="${appBaseUrl}/site/data-policy" class="main-green" target="_blank" rel="noopener noreferrer">here</a>`
                : '';
            const html = `${modelLine}${quotaLine}`;
            if (!html) {
                return;
            }
            $summaryUsageInfo.html(html).show();
        }

        function readMode() {
            const $checked = $summaryMode.find('input[type="radio"]:checked');
            if ($checked.length) {
                return String($checked.val() || 'concise');
            }
            const raw = String($summaryMode.val() || 'concise');
            return raw === 'lit_review' ? 'lit_review' : 'concise';
        }

        function readOptions() {
            let limit = parseInt(String($summaryCount.val()), 10);
            if (isNaN(limit) || limit < 1) {
                limit = defaultLimit || 5;
            }
            limit = Math.min(limit, 20, maxAvailable || limit);

            let mode = readMode();
            if (mode !== 'lit_review') {
                mode = 'concise';
            }

            const model = $summaryModel.length ? String($summaryModel.val() || '') : '';

            return { limit, mode, model };
        }

        function setControlsEnabled(enabled) {
            const on = enabled && !quotaReached;
            $runBtn.prop('disabled', !on);
            $summaryCount.prop('disabled', !on);
            $summaryMode.find('input[type="radio"]').prop('disabled', !on);
            $summaryMode.find('label.btn').toggleClass('disabled', !on);
            if ($summaryModel.length) {
                $summaryModel.prop('disabled', !on);
            }
        }

        function setRunButtonLabel(again) {
            const label = again ? 'Summarize again' : 'Summarize';
            $runBtn.html(`<i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> ${label}`);
        }

        function generateSummary(options) {
            if (!allPaperIds.length || requestInFlight || quotaReached) {
                return;
            }

            const opts = options || readOptions();
            const paperIds = allPaperIds.slice(0, Math.min(opts.limit, maxAvailable));

            requestInFlight = true;
            setControlsEnabled(false);
            $placeholder.hide();
            $copySummaryWrapper.hide();
            $summaryText.hide();
            $summaryUsageInfo.hide();
            $summaryLoading.addClass('is-visible');
            if ($summaryLoading.is(':hidden')) {
                $summaryLoading.show();
            }

            const requestPayload = {
                paperIds,
                keywords,
                limit: opts.limit,
                mode: opts.mode
            };
            if (opts.model) {
                requestPayload.model = opts.model;
            }
            if (isPerList) {
                requestPayload.source = 'scholar';
                if (profileUserId > 0) {
                    requestPayload.profileUserId = profileUserId;
                }
                if (profileName) {
                    requestPayload.profileName = profileName;
                }
            }

            $.post(`${appBaseUrl}/site/summarize`, requestPayload)
                .done(response => {
                    $summaryLoading.removeClass('is-visible');

                    if (response.error) {
                        $summaryText.html(`<span class="text-danger">${response.error}</span>`).show();
                        if (response.error.includes('quota')) {
                            quotaReached = true;
                            $button.prop('disabled', true).off('click');
                            $runBtn.prop('disabled', true);
                        }
                        return;
                    }

                    if (!window['originalSummaries']) {
                        window['originalSummaries'] = {};
                    }
                    const key = listId || 'global';
                    window['originalSummaries'][key] = response.plain;

                    const usedLabel = selectedModelLabel();
                    if (usedLabel) {
                        $button.attr('data-ai-model-label', usedLabel);
                    }

                    hasGenerated = true;
                    setRunButtonLabel(true);
                    $summaryText.html(response.html).show();
                    $copySummaryWrapper.show();
                    $optionsBox.show();

                    $.get(`${appBaseUrl}/site/check-summary-quota`, quotaResp => {
                        if (quotaResp.showQuota === false || (quotaResp.used !== undefined && quotaResp.limit !== undefined)) {
                            updateUsageInfo(quotaResp);
                        }
                    });
                })
                .fail(() => {
                    $summaryLoading.removeClass('is-visible');
                    $summaryText.html('Failed to generate summary.').show();
                })
                .always(() => {
                    requestInFlight = false;
                    setControlsEnabled(true);
                });
        }

        // Toolbar: open dialog/panel only — wait for Summarize to run.
        $button.on('click', function () {
            if (quotaReached) return;

            if (isModalMode && $summaryModal.length) {
                $summaryModal.modal('show');
                return;
            }

            $summaryPanel.collapse('toggle');
        });

        $runBtn.on('click', function () {
            if (quotaReached || requestInFlight) return;
            const opts = readOptions();
            if (!opts.limit || opts.limit < 1 || opts.limit > 20) return;
            generateSummary(opts);
        });

        const countSelector = isPerList
            ? `#summary-count-${listId}`
            : '#summary-count';

        $(document).on('keydown', countSelector, function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                $runBtn.trigger('click');
            }
        });

        $copyBtn.on('click', function () {
            const key = listId || 'global';
            if (!window['originalSummaries'] || !window['originalSummaries'][key]) return;

            if (window.BipClipboard && typeof window.BipClipboard.copy === 'function') {
                window.BipClipboard.copy(window['originalSummaries'][key], this);
            }
        });
    }

    const $multiButtons = $('.summarizeBtn');
    if ($multiButtons.length) {
        $multiButtons.each(function () {
            const $btn = $(this);
            const listId = $btn.data('listId');
            initSummaryInstance($btn, listId);
        });
    }

    const $legacyButton = $('#summarizeBtn');
    if ($legacyButton.length) {
        initSummaryInstance($legacyButton, null);
    }
});
