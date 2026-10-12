/*
 * Actions for like and unlike links
 *
 * @author: Hlias
 */
$(document).ready(() => {
    const currentWindow = window.location;
    let currentElement = null;
    let id = null;
    let action = null;

    // Direct icon click (legacy / non-menu bookmarks). Skip when icon is the dropdown toggle.
    $(document).on('click', '.liked-heart,.not-liked-heart', function () {
        if ($(this).closest('.bookmark-library-dropdown').length) {
            return;
        }

        currentElement = $(this);
        id = currentElement.closest('a').attr('id').replace('a_res_', '');

        if (currentElement.hasClass('liked-heart')) {
            action = 'ajaxunlike';
            $('#confirm-delete-bookmark').modal('show');
        } else {
            action = 'ajaxlike';
            likeUnlike(currentWindow, currentElement, id, action);
        }

        return false;
    });

    // Opening the Finder/Library bookmark menu: auto-bookmark if needed
    $(document).on('show.bs.dropdown', '.bookmark-library-dropdown', function () {
        const $dropdown = $(this);
        const $icon = $dropdown.find('i.fa-bookmark').first();
        const $status = $dropdown.find('.js-bookmark-library-status');
        const $removeItem = $dropdown.find('.js-bookmark-remove-item');
        const $listsDivider = $dropdown.find('.js-bookmark-lists-divider');
        const $listToggles = $dropdown.find('.js-reading-list-paper-toggle');
        const paperId = String($dropdown.find('.reading-list-paper-menu').data('paper-id') || '');

        if (!$icon.length || !paperId) {
            return;
        }

        const showBookmarkedUi = function () {
            $removeItem.show();
            $listsDivider.show();
            $dropdown.find('.js-bookmark-lists-header').show();
            $dropdown.find('.js-add-new-list-item').show();
            // Refresh toggle set in case lists were added dynamically after open.
            const $toggles = $dropdown.find('.js-reading-list-paper-toggle');
            $toggles.prop('disabled', false);
            if ($toggles.length) {
                $dropdown.find('.js-no-lists-yet-item').hide();
            } else {
                $dropdown.find('.js-no-lists-yet-item').show();
            }
        };

        const hideStatus = function () {
            $status.removeClass('is-error is-success is-info').text('');
        };

        if ($icon.hasClass('liked-heart')) {
            hideStatus();
            showBookmarkedUi();
            return;
        }

        // Prevent duplicate auto-bookmark if the menu is reopened mid-request
        if ($dropdown.data('bookmark-pending')) {
            return;
        }

        $removeItem.hide();
        $listsDivider.hide();
        $listToggles.prop('disabled', true);
        $status
            .removeClass('is-error is-info')
            .addClass('is-success')
            .text('Adding to bookmarks…');

        currentElement = $icon;
        id = paperId;
        action = 'ajaxlike';
        $dropdown.data('bookmark-pending', true);

        likeUnlike(currentWindow, $icon, paperId, 'ajaxlike', function (ok) {
            $dropdown.data('bookmark-pending', false);
            if (ok) {
                $status
                    .removeClass('is-error is-info')
                    .addClass('is-success')
                    .text('Added to bookmarks.');
                showBookmarkedUi();
            } else {
                $status
                    .removeClass('is-success is-info')
                    .addClass('is-error')
                    .text('Could not add this paper to bookmarks. Please try again.');
            }
        });
    });

    // Remove from bookmarks (menu)
    $(document).on('click', '.js-bookmark-remove', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $dropdown = $(this).closest('.bookmark-library-dropdown');
        const $icon = $dropdown.find('i.fa-bookmark').first();
        const paperId = String($(this).data('paper-id') || $dropdown.find('.reading-list-paper-menu').data('paper-id') || '');
        if (!$icon.length || !paperId) {
            return;
        }

        currentElement = $icon;
        id = paperId;
        action = 'ajaxunlike';
        $('#confirm-delete-bookmark').modal('show');
    });

    $('#deletebookmark').on('click', e => {
        e.preventDefault();
        $('#confirm-delete-bookmark').modal('hide');
        likeUnlike(currentWindow, currentElement, id, action, function (ok) {
            if (!ok || !currentElement) {
                return;
            }
            const $dropdown = currentElement.closest('.bookmark-library-dropdown');
            if ($dropdown.length) {
                $dropdown.find('.js-bookmark-remove-item').hide();
                $dropdown.find('.js-bookmark-lists-divider').hide();
                $dropdown.find('.js-bookmark-lists-header').hide();
                $dropdown.find('.js-no-lists-yet-item').hide();
                $dropdown.find('.js-add-new-list-item').hide();
                $dropdown.find('.js-add-new-list-form').hide();
                $dropdown.find('.js-reading-list-paper-toggle').prop('disabled', true).prop('checked', false);
                $dropdown.find('.js-bookmark-library-status')
                    .removeClass('is-error is-success is-info')
                    .text('');
                $dropdown.removeClass('open');
            }
        });
    });
});

function likeUnlike(currentWindow, currentElement, id, action, done) {
    const detailsReading = function (visibility) {
        if (currentWindow.pathname.split('/').slice(-1)[0] == 'details') {
            if (!$('#references-modal').hasClass('in') && !$('#citations-modal').hasClass('in')) {
                $('#detailsReading').css('visibility', visibility);
            }
        }
    };

    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    $.ajax({
        url: `${appBaseUrl}/site/${action}`,
        type: 'POST',
        data: {
            paper_id: id,
            _csrf: csrfToken,
        },
        success: function () {
            $(currentElement).toggleClass('fa-solid fa-regular liked-heart not-liked-heart');
            if (currentElement.hasClass('not-liked-heart')) {
                currentElement.parent('a').attr('title', 'Add to bookmarks');
                detailsReading('hidden');
            } else if (currentElement.hasClass('liked-heart')) {
                currentElement.parent('a').attr('title', 'Remove from bookmarks');
                detailsReading('visible');
                // Brief flag-like shake when bookmarked
                currentElement.removeClass('bookmark-flag-shake');
                // Force reflow so re-adding the class retriggers the animation
                void currentElement[0].offsetWidth;
                currentElement.addClass('bookmark-flag-shake');
                currentElement.one('animationend', function () {
                    $(this).removeClass('bookmark-flag-shake');
                });
            }

            const pathParts = currentWindow.pathname.split('/');
            if (pathParts.includes('readings') || pathParts.includes('library')) {
                location.reload();
            }
            if (typeof done === 'function') {
                done(true);
            }
        },
        error: function () {
            if (typeof done === 'function') {
                done(false);
            } else {
                alert('There was an error processing your request!');
                location.reload();
            }
        },
    });
}

function updateFavorites(currentElement, csrfToken) {
    const folderId = currentElement.closest('table').attr('data-folderid');
    const fa_id = `#fa_${folderId}`;
    if (!isNaN(folderId) && $(fa_id).length > 0) {
        $.ajax({
            url: `${appBaseUrl}/library/ajaxupdatefavorites`,
            type: 'POST',
            data: {
                folder_id: folderId,
                _csrf: csrfToken,
            },
            success: function (data) {
                $(fa_id).text(data.folder_articles_str.concat(data.percent_read));
                if (data.folder_articles == '0') {
                    currentElement.closest('table').replaceWith('<p>No bookmarks in this folder</p>');
                }
            },
            error: function () {
                alert('There was an error processing your request!');
                location.reload();
            },
        });
    }
}
