/*
 * Initialise DIALOG div (loader + contents already in layouts/main.php).
 */
$(document).ready(() => {
    const $dialog = $('#dialog');
    if (!$dialog.length) {
        return;
    }

    $dialog.dialog({
        autoOpen: false,
        open: function () {
            const closeBtn = $('.ui-dialog-titlebar-close');
            closeBtn.append('<span class="ui-button-icon-primary ui-icon ui-icon-closethick"></span>');
            $('#dialog-contents').hide().empty();
            $('#dialog-loading').addClass('is-visible');
            $dialog.css({ 'text-align': 'center' });
        },
        close: function () {
            const closeBtn = $('.ui-dialog-titlebar-close');
            closeBtn.children('span.ui-button-icon-primary').remove();
            $('#dialog-contents').hide().empty();
            $('#dialog-loading').addClass('is-visible');
            $dialog.css({ 'text-align': 'center' });
        },
    }).prev('.ui-dialog-titlebar').css({ 'background': '#5cb85c', 'color': 'white', 'font-size': 'small' });
});
