/**
 * Shared clipboard helper — same click feedback as Export search strategy.
 *
 * Usage: BipClipboard.copy(text, buttonElement)
 */
(function (window, $) {
    'use strict';

    if (typeof $ === 'undefined') {
        return;
    }

    function showCopyFeedback(btn) {
        if (!btn) {
            return;
        }
        const $btn = $(btn);
        if ($btn.data('bip-copy-busy')) {
            return;
        }
        $btn.data('bip-copy-busy', true);
        const originalHtml = $btn.html();
        const hadDefault = $btn.hasClass('btn-default');
        $btn.html('<i class="fa fa-check text-success" aria-hidden="true"></i> Copied!');
        $btn.addClass('btn-success').removeClass('btn-default');
        setTimeout(() => {
            $btn.html(originalHtml);
            $btn.removeClass('btn-success');
            if (hadDefault) {
                $btn.addClass('btn-default');
            }
            $btn.removeData('bip-copy-busy');
        }, 2000);
    }

    function fallbackCopyText(text, buttonElement) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.setAttribute('readonly', '');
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

    function copyTextToClipboard(text, buttonElement) {
        const value = text == null ? '' : String(text);
        if (!value) {
            return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(value).then(() => showCopyFeedback(buttonElement))
                .catch(() => fallbackCopyText(value, buttonElement));
        } else {
            fallbackCopyText(value, buttonElement);
        }
    }

    window.BipClipboard = {
        copy: copyTextToClipboard,
        showFeedback: showCopyFeedback,
    };
}(window, window.jQuery));
