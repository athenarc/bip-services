/*
 * Actions for like and unlike links
 *
 * @author: Hlias
 */
$(document).ready(() => {
    const currentWindow = window.location;
    let currentElement = null;
    let parentElement = null;
    let id = null;
    let action = null;
    // Pending uncheck of "Add to My Library" in the bookmark dropdown (restore if modal cancelled)
    let pendingLibraryUncheck = null;

    // Direct icon click (legacy / non-menu bookmarks). Skip when icon is the dropdown toggle.
    $(document).on('click', '.liked-heart,.not-liked-heart', function (e) {
        if ($(this).closest('.bookmark-library-dropdown').length) {
            return;
        }

        currentElement = $(this);
        parentElement = currentElement.closest('a');
        id = parentElement.attr('id').replace('a_res_', '');
        pendingLibraryUncheck = null;

        if (currentElement.hasClass('liked-heart')) {
            action = 'ajaxunlike';
            $('#confirm-delete-bookmark').modal('show');
        } else {
            action = 'ajaxlike';
            likeUnlike(currentWindow, currentElement, id, action);
        }

        return false;
    });

    // Checkbox: Add to My Library (first option in bookmark dropdown)
    $(document).on('change', '.js-bookmark-library-toggle', function (e) {
        e.stopPropagation();
        const $input = $(this);
        const paperId = parseInt(String($input.data('paper-id') || '0'), 10);
        if (!paperId) {
            return;
        }

        const $dropdown = $input.closest('.bookmark-library-dropdown');
        currentElement = $dropdown.find('i.fa-bookmark').first();
        parentElement = currentElement.closest('a');
        id = String(paperId);

        if ($input.is(':checked')) {
            pendingLibraryUncheck = null;
            action = 'ajaxlike';
            $input.prop('disabled', true);
            likeUnlike(currentWindow, currentElement, id, action, function (ok) {
                $input.prop('disabled', false);
                if (!ok) {
                    $input.prop('checked', false);
                }
            });
        } else {
            action = 'ajaxunlike';
            pendingLibraryUncheck = $input;
            $('#confirm-delete-bookmark').modal('show');
        }
    });

    $('#deletebookmark').on('click', e => {
        e.preventDefault();
        const $input = pendingLibraryUncheck;
        pendingLibraryUncheck = null;
        $('#confirm-delete-bookmark').modal('hide');
        if ($input && $input.length) {
            $input.prop('disabled', true);
        }
        likeUnlike(currentWindow, currentElement, id, action, function (ok) {
            if ($input && $input.length) {
                $input.prop('disabled', false);
                if (!ok) {
                    $input.prop('checked', true);
                }
            }
        });
    });

    $('#confirm-delete-bookmark').on('hidden.bs.modal', function () {
        if (pendingLibraryUncheck && pendingLibraryUncheck.length) {
            pendingLibraryUncheck.prop('checked', true);
            pendingLibraryUncheck = null;
        }
    });
});

function likeUnlike(currentWindow, currentElement, id, action, done) {
    const detailsReading = function (currentWindow, visibility) {
        // if viewing details
        if (currentWindow.pathname.split('/').slice(-1)[0] == 'details') {
            // if no references or citations modal open
            if (!$('#references-modal').hasClass('in') && !$('#citations-modal').hasClass('in')) {
                $('#detailsReading').css('visibility', visibility);
            }
        }
    };

    // Required for post requests in yii
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    // Do the required like/unlike action
    $.ajax(
        {
            url: `${appBaseUrl}/site/${action}`,
            type: 'POST',
            data:
        {
            'paper_id': id,
            _csrf: csrfToken,
        },
            success: function (data) {
            // called when successful
                $(currentElement).toggleClass('fa-solid fa-regular liked-heart not-liked-heart');
                if (currentElement.hasClass('not-liked-heart')) {
                    currentElement.parent('a').attr('title', 'Add to My Library');
                    detailsReading(currentWindow, 'hidden');
                } else if (currentElement.hasClass('liked-heart')) {
                    currentElement.parent('a').attr('title', 'Remove from My Library');
                    detailsReading(currentWindow, 'visible');
                }

                // Keep "Add to My Library" checkboxes in sync with icon state
                const liked = currentElement.hasClass('liked-heart');
                $(`.js-bookmark-library-toggle[data-paper-id="${id}"]`).prop('checked', liked);

                // if viewing library / readings page
                const pathParts = currentWindow.pathname.split('/');
                if (pathParts.includes('readings') || pathParts.includes('library')) {
                // reload the readings page to update all info
                    location.reload();

                    // // remove the element
                    // currentElement.closest('tr').fadeOut(1000, function() {

                //     // update number of articles in folder
                //     updateFavorites(currentElement, csrfToken)
                // });
                }
                if (typeof done === 'function') {
                    done(true);
                }
            },
            error: function (e) {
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
    const fa_id = `#fa_${ folderId}`;
    if (!isNaN(folderId) && $(fa_id).length > 0) { // folderIs is number and element exists (i.e excluding misc. bookmarks)
        $.ajax(
            {
                url: `${appBaseUrl}/library/ajaxupdatefavorites`,
                type: 'POST',
                data:
            {
                'folder_id': folderId,
                _csrf: csrfToken,
            },
                success: function (data) {
                // server ajax response
                // data.folder_articles, data.percent_read
                    $(fa_id).text(data.folder_articles_str.concat(data.percent_read));
                    if (data.folder_articles == '0') {
                        currentElement.closest('table').replaceWith('<p>No bookmarks in this folder</p>');
                    }
                },
                error: function (e) {
                    alert('There was an error processing your request!');
                    location.reload();
                },
            });
    }
}
