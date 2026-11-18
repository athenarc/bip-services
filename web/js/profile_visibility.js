function toggleProfileVisibility(isPublic, callback) {
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    const newVisibility = isPublic ? 1 : 0;

    if (newVisibility) {
        if (!confirm('You are about to make your BIP! Scholar profile public. This means that your profile information (research works, roles, tags, indicators, narratives) will be publicly available to anyone through BIP! Scholar’s UI and API. You can switch to a private profile anytime you want. Please confirm that you understood this and that you give your consent.')) {
            return;
        }
    } else {
        if (!confirm('You are about to make your BIP! Scholar profile private. This means that your profile information (research works, roles, tags, indicators, narratives) will stop being publicly available through BIP! Scholar’s UI and API from now onwards. Please confirm that you understood this and that you give your consent.')) {
            return;
        }
    }

    $.ajax({
        url: `${appBaseUrl}/scholar/ajax-update-public-profile`,
        type: 'POST',
        data: {
            'is_public': newVisibility,
            _csrf: csrfToken,
        },
        success: function () {
            if (callback) {
                callback();
            }
        },
        error: function () {
            alert('There was an error processing your request!');
        },
    });
}

function updateLockIcon(isPublic) {
    const newTitle = isPublic
        ? 'This profile is publicly visible (Click to make private)'
        : 'This profile is only visible to you (Click to make public)';

    // Toolbar button on the Scholar profile (see views/scholar/_profile_toolbar.php)
    const $btn = $('#profile-visibility-toggle');
    $btn
        .toggleClass('is-public', isPublic)
        .toggleClass('is-private', !isPublic)
        .attr('title', newTitle)
        .attr('aria-label', newTitle);
    $btn.find('i').first()
        .removeClass('fa-lock fa-lock-open')
        .addClass(isPublic ? 'fa-lock-open' : 'fa-lock');
    $btn.find('.finder-toolbar-btn-label').text(isPublic ? 'Make private' : 'Make public');

    $('#profile-visibility-text').text(isPublic ? 'Public' : 'Private');

    $('.cv-narrative-settings-toggle').toggle();
}

$(document).ready(() => {
    $('#settings-public-switch').click(event => {
        const isPublic = event.target.checked;
        toggleProfileVisibility(isPublic);
    });

    $('#profile-visibility-toggle').click(function () {
        // Currently private => the click makes it public
        const isPublic = $(this).hasClass('is-private');
        toggleProfileVisibility(isPublic, () => {
            updateLockIcon(isPublic);
        });
    });
});
