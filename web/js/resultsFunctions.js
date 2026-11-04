/*
 * Basic functionality for search results, e.g., show search context
 */

$(document).ready(() => {
    $('a.context-popup-link').each(function () {
        $(this).on('click', function (e) {
            siblingRowHtml = $(this).next().html();
            $('#modalContent').html(siblingRowHtml);
            $('#modal').modal('show');
        });
    });


    // Copy link — same click feedback as Export search strategy
    $(document).on('click', '.copy-link', function (e) {
        e.preventDefault();
        const text = $(this).attr('href') || '';
        if (window.BipClipboard && typeof window.BipClipboard.copy === 'function') {
            window.BipClipboard.copy(text, this);
        }
    });
});

