/*
 * Copy button for the BibTeX modal — same feedback pattern as .copy-link
 * in resultsFunctions.js ("Copied!" tooltip for 1s).
 *
 * Uses navigator.clipboard when available: Bootstrap modals trap focus, so
 * execCommand('copy') on a body-level textarea often fails while the modal is open.
 */
$(document).ready(() => {
    const $btn = $('#bibtex-modal-copy-btn[data-toggle="tooltip"]');

    if (!$btn.length) {
        return;
    }

    $btn.tooltip({
        trigger: 'manual',
        title: 'Copied!',
        container: 'body',
    });

    function showCopied($el) {
        $el.tooltip('show');
        setTimeout(() => {
            $el.tooltip('hide');
        }, 1000);
    }

    function copyWithTextarea(text) {
        // Keep the temp field inside the open modal so focus-trap allows select/copy
        const $modal = $('#bibtex-modal');
        const textarea = $('<textarea></textarea>');
        textarea.css({
            position: 'fixed',
            top: '0',
            left: '0',
            width: '1px',
            height: '1px',
            padding: '0',
            border: 'none',
            outline: 'none',
            boxShadow: 'none',
            background: 'transparent',
        });
        textarea.val(text);
        ($modal.length ? $modal : $('body')).append(textarea);
        textarea[0].focus();
        textarea[0].select();
        const ok = document.execCommand('copy');
        textarea.remove();
        return ok;
    }

    function extractBibtexText() {
        const html = $('#bibtex-modal-contents').html() || '';
        return $('<div>')
            .html(
                html
                    .replace(/<br\s*\/?>/gi, '\n')
                    .replace(/<span class="tab"><\/span>/gi, '  ')
            )
            .text()
            .trim();
    }

    $btn.on('click', function (e) {
        e.preventDefault();
        const currentElement = $(this);
        const text = extractBibtexText();

        if (!text) {
            return;
        }

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(() => {
                showCopied(currentElement);
            }).catch(() => {
                if (copyWithTextarea(text)) {
                    showCopied(currentElement);
                }
            });
            return;
        }

        if (copyWithTextarea(text)) {
            showCopied(currentElement);
        }
    });

    $('#bibtex-modal-download-btn').on('click', function (e) {
        e.preventDefault();
        const text = extractBibtexText();
        if (!text) {
            return;
        }

        const filename = $('#bibtex-modal').data('bibtex-filename') || 'bibtex.bib';
        const blob = new Blob([text + '\n'], { type: 'application/x-bibtex;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    });
});
