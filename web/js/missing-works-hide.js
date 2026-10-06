$(document).ready(() => {
    const baseUrl = (typeof window.appBaseUrl === 'string') ? window.appBaseUrl : '';

    function updateCounter() {
        const visible = $('#missing-works-section tr.missing-work-row').not('.missing-work-hidden').length;
        $('#missing-works-count').text(visible);
    }

    $(document).on('click', '.toggle-missing-work-btn', function (e) {
        e.preventDefault();

        const $btn = $(this);
        const $row = $btn.closest('tr.missing-work-row');
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        $btn.prop('disabled', true);

        $.ajax({
            url: `${baseUrl}/scholar/toggle-missing-work-hidden`,
            type: 'POST',
            dataType: 'json',
            data: {
                missing_work_id: $btn.data('missing-work-id'),
                _csrf: csrfToken,
            },
            success: function (response) {
                $btn.prop('disabled', false);
                if (!response || !response.success) {
                    alert((response && response.message) ? response.message : 'Unable to update the missing work.');
                    return;
                }
                $row.toggleClass('missing-work-hidden', response.is_hidden);
                $btn.html(response.is_hidden
                    ? '<i class="fa fa-eye"></i> Unhide'
                    : '<i class="fa fa-eye-slash"></i> Hide');
                $btn.attr('title', response.is_hidden
                    ? 'Show this work again to everyone viewing your profile.'
                    : 'Hide this work from everyone but you.');
                updateCounter();
            },
            error: function () {
                $btn.prop('disabled', false);
                alert('Unable to update the missing work.');
            },
        });
    });
});
