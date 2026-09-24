function getPDFLink(url, doi) {
    const $btn = $('#pdf_button');
    const $notFound = $('#pdf_not_found');
    const existingHref = $btn.attr('href');

    if ($btn.hasClass('disabled')) {
        return false;
    }

    // Already resolved — let the browser follow the real link
    if (existingHref && existingHref !== '#') {
        return true;
    }

    if ($btn.data('pdf-loading')) {
        return false;
    }
    $btn.data('pdf-loading', true);
    $btn.find('i').attr('class', 'fa fa-spinner fa-spin').attr('aria-hidden', 'true');

    const csrfToken = $('meta[name="csrf-token"]').attr('content');

    function restoreIcon(found) {
        $btn.data('pdf-loading', false);
        if (found) {
            $btn.find('i').attr('class', 'fa fa-download').attr('aria-hidden', 'true');
        } else {
            $btn.find('i').attr('class', 'fa fa-download').attr('aria-hidden', 'true');
            $btn.addClass('disabled').attr('href', '#');
            $btn.removeAttr('onclick');
            $notFound.show();
        }
    }

    $.ajax({
        url: url,
        type: 'GET',
        data: {
            doi: doi,
            _csrf: csrfToken,
        },
        success: function (pdf_link) {
            if (pdf_link) {
                restoreIcon(true);
                $btn.attr('href', pdf_link);
                $notFound.hide();
                window.open(pdf_link, '_blank');
            } else {
                restoreIcon(false);
            }
        },
        error: function () {
            restoreIcon(false);
            console.error(`There was an error getting pdf link for: ${doi}`);
        },
    });

    // Prevent navigating to "#" while the AJAX request runs
    return false;
}
