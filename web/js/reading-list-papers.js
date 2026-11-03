(function ($) {
    'use strict';

    function csrfToken() {
        return $('meta[name="csrf-token"]').attr('content') ||
            (window.yii && window.yii.getCsrfToken ? window.yii.getCsrfToken() : '');
    }

    function postListAction(url, data) {
        return $.ajax({
            url: url,
            method: 'POST',
            dataType: 'json',
            data: $.extend({}, data, { _csrf: csrfToken() }),
        });
    }

    function currentReadingListId() {
        const raw = $('#current_reading_list_id').val();
        if (raw === undefined || raw === null || raw === '') {
            return 0;
        }
        return parseInt(String(raw), 10) || 0;
    }

    function formatCount(n) {
        try {
            return Number(n).toLocaleString();
        } catch (e) {
            return String(n);
        }
    }

    function updateResultsCountAfterRemove() {
        const $count = $('#readings-results-count');
        if (!$count.length) {
            return { total: 0, pageCount: 0 };
        }

        const pageSize = parseInt(String($count.data('page-size') || '20'), 10) || 20;
        let total = parseInt(String($count.data('total-count') || '0'), 10) || 0;
        total = Math.max(0, total - 1);
        $count.data('total-count', total);

        const pageCount = total === 0 ? 0 : Math.ceil(total / pageSize);
        let label = formatCount(total) + ' results';
        if (pageCount > 1) {
            label += ' (' + formatCount(pageCount) + ' pages)';
        }
        $count.find('.js-readings-results-label').text(label);

        // Page-number links stay until navigation; hide pager when only one page left.
        if (pageCount <= 1) {
            $('#readings-results-pager').empty();
        }

        return { total: total, pageCount: pageCount };
    }

    function goToPreviousPageOrReload() {
        const $count = $('#readings-results-count');
        const pageParam = String($count.data('page-param') || 'page');
        const url = new URL(window.location.href);
        const currentPage = parseInt(String(url.searchParams.get(pageParam) || '1'), 10) || 1;

        if (currentPage > 1) {
            if (currentPage === 2) {
                url.searchParams.delete(pageParam);
            } else {
                url.searchParams.set(pageParam, String(currentPage - 1));
            }
            window.location.href = url.toString();
            return;
        }

        window.location.reload();
    }

    function updatePositionNumbers() {
        const $reorder = $('#results_tbl.reading-list-reorder-mode');
        if ($reorder.length) {
            $reorder.find('> .panel').each(function (idx) {
                $(this).find('.js-reorder-pos-num').text(idx + 1);
            });
        }
    }

    function fadeOutPaper(paperId) {
        $('#res_' + paperId).fadeOut(200, function () {
            $(this).remove();
            updatePositionNumbers();
            const stats = updateResultsCountAfterRemove();
            const remainingOnPage = $('#results_tbl .panel').length;

            if (stats.total === 0 || remainingOnPage === 0) {
                goToPreviousPageOrReload();
            }
        });
    }

    $(document).on('change', '.js-reading-list-paper-toggle', function (e) {
        e.stopPropagation();
        const $input = $(this);
        const listId = parseInt(String($input.data('reading-list-id') || '0'), 10);
        const paperId = parseInt(String($input.data('paper-id') || '0'), 10);
        if (!listId || !paperId) {
            return;
        }

        const checked = $input.is(':checked');
        const url = appBaseUrl + (checked
            ? '/library/add-paper-to-reading-list'
            : '/library/remove-paper-from-reading-list');

        $input.prop('disabled', true);
        postListAction(url, {
            reading_list_id: listId,
            paper_id: paperId,
        }).done(function () {
            // On a list page, unchecking the current list removes the paper from view.
            if (!checked && listId === currentReadingListId()) {
                fadeOutPaper(paperId);
            }
        }).fail(function () {
            $input.prop('checked', !checked);
        }).always(function () {
            $input.prop('disabled', false);
        });
    });

    // Keep dropdown open while toggling checkboxes
    $(document).on('click', '.reading-list-paper-menu', function (e) {
        e.stopPropagation();
    });

    // Explicit "Remove from this list" (list page bookmark menu)
    $(document).on('click', '.js-bookmark-remove-from-list', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $link = $(this);
        const listId = parseInt(String($link.data('reading-list-id') || '0'), 10);
        const paperId = parseInt(String($link.data('paper-id') || '0'), 10);
        if (!listId || !paperId) {
            return;
        }

        $link.addClass('disabled').css('pointer-events', 'none');
        postListAction(appBaseUrl + '/library/remove-paper-from-reading-list', {
            reading_list_id: listId,
            paper_id: paperId,
        }).done(function () {
            // Uncheck the matching list checkbox if present
            $('.js-reading-list-paper-toggle[data-reading-list-id="' + listId + '"][data-paper-id="' + paperId + '"]')
                .prop('checked', false);
            if (listId === currentReadingListId()) {
                fadeOutPaper(paperId);
            }
        }).fail(function () {
            $link.removeClass('disabled').css('pointer-events', '');
        });
    });

    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // Inline "Add new list" in bookmark organise menu
    $(document).on('click', '.js-add-new-list-toggle', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $item = $(this).closest('.js-add-new-list-item');
        const $form = $item.find('.js-add-new-list-form');
        $form.toggle();
        if ($form.is(':visible')) {
            $item.find('.js-add-new-list-title').val('').focus();
        }
    });

    $(document).on('keydown', '.js-add-new-list-title', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            e.stopPropagation();
            $(this).closest('.js-add-new-list-item').find('.js-add-new-list-submit').trigger('click');
        }
    });

    $(document).on('click', '.js-add-new-list-submit', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const $btn = $(this);
        const $dropdown = $btn.closest('.bookmark-library-dropdown');
        const $menu = $dropdown.find('.reading-list-paper-menu');
        const $item = $btn.closest('.js-add-new-list-item');
        const $input = $item.find('.js-add-new-list-title');
        const title = String($input.val() || '').trim();
        const paperId = parseInt(String($menu.data('paper-id') || '0'), 10);

        if (!paperId || !title) {
            $input.focus();
            return;
        }

        $btn.prop('disabled', true);
        $input.prop('disabled', true);
        postListAction(appBaseUrl + '/library/create-reading-list-with-paper', {
            paper_id: paperId,
            title: title,
        }).done(function (data) {
            const list = data && data.reading_list ? data.reading_list : null;
            if (!list || !list.id) {
                return;
            }

            // Add the new list to every paper's bookmark organise menu (not only this paper).
            $('.reading-list-paper-menu').each(function () {
                const $targetMenu = $(this);
                if ($targetMenu.find('.js-reading-list-paper-toggle[data-reading-list-id="' + list.id + '"]').length) {
                    return;
                }
                const $addItem = $targetMenu.find('.js-add-new-list-item');
                if (!$addItem.length) {
                    return;
                }
                const menuPaperId = parseInt(String($targetMenu.data('paper-id') || '0'), 10);
                if (!menuPaperId) {
                    return;
                }

                const isThisPaper = menuPaperId === paperId;
                const $existingToggle = $targetMenu.find('.js-reading-list-paper-toggle').first();
                let shouldDisable = false;
                if (!isThisPaper) {
                    if ($existingToggle.length) {
                        shouldDisable = !!$existingToggle.prop('disabled');
                    } else {
                        // No lists yet: disable when organise section is hidden (not bookmarked).
                        shouldDisable = !$targetMenu.find('.js-add-new-list-item').is(':visible')
                            && !$targetMenu.find('.js-bookmark-lists-header').is(':visible');
                    }
                }

                const $option = $(
                    '<li class="js-reading-list-option">' +
                        '<label class="reading-list-paper-option grey-text">' +
                            '<input type="checkbox" class="js-reading-list-paper-toggle" ' +
                                'data-reading-list-id="' + list.id + '" ' +
                                'data-paper-id="' + menuPaperId + '"' +
                                (isThisPaper ? ' checked' : '') +
                                (shouldDisable ? ' disabled' : '') + ' />' +
                            '<span class="reading-list-paper-option-text">' + escapeHtml(list.title) + '</span>' +
                        '</label>' +
                    '</li>'
                );
                $addItem.before($option);
            });

            // Hide empty-state across all menus once any list exists.
            $('.js-no-lists-yet-item').hide();

            $item.find('.js-add-new-list-form').hide();
            $input.val('');
        }).fail(function (xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.message)
                ? xhr.responseJSON.message
                : 'Could not create the list. Please try again.';
            window.alert(msg);
        }).always(function () {
            $btn.prop('disabled', false);
            $input.prop('disabled', false);
        });
    });

    // Reordering mode for reading list papers
    const $reorderTbl = $('#results_tbl.reading-list-reorder-mode');
    const SortableLib = /** @type {any} */ (window).Sortable;

    if ($reorderTbl.length && typeof SortableLib !== 'undefined') {
        function flashItem($panel) {
            $panel.addClass('reorder-highlight-flash');
            setTimeout(function () {
                $panel.removeClass('reorder-highlight-flash');
            }, 1500);
            const domEl = $panel.get(0);
            if (domEl && typeof domEl.scrollIntoView === 'function') {
                domEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }

        // For standard card view (<= 200 items), prepend reorder action bar to each card
        if (!$reorderTbl.hasClass('reading-list-compact-reorder-list')) {
            $reorderTbl.find('> .panel').each(function (idx) {
                const $panel = $(this);
                if ($panel.find('.reading-list-card-reorder-bar').length) {
                    return;
                }
                const bar = $(
                    '<div class="reading-list-card-reorder-bar">' +
                        '<div class="reorder-card-drag-handle" title="Drag to reorder">' +
                            '<i class="fa-solid fa-grip-vertical" aria-hidden="true"></i> ' +
                            '<span class="reorder-card-pos-badge">#<span class="js-reorder-pos-num">' + (idx + 1) + '</span></span>' +
                        '</div>' +
                        '<div class="reorder-card-actions">' +
                            '<button type="button" class="btn btn-default btn-xs js-reorder-move-top" title="Move to top">' +
                                '<i class="fa-solid fa-angles-up" aria-hidden="true"></i> Top' +
                            '</button> ' +
                            '<button type="button" class="btn btn-default btn-xs js-reorder-move-bottom" title="Move to bottom">' +
                                '<i class="fa-solid fa-angles-down" aria-hidden="true"></i> Bottom' +
                            '</button> ' +
                            '<button type="button" class="btn btn-default btn-xs js-reorder-move-to-pos-btn" title="Move to specific position">' +
                                '<i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i> Move to...' +
                            '</button>' +
                        '</div>' +
                    '</div>'
                );
                $panel.prepend(bar);
            });
        }

        SortableLib.create($reorderTbl.get(0), {
            animation: 150,
            draggable: '> .panel',
            handle: $reorderTbl.hasClass('reading-list-compact-reorder-list') ? '.reading-list-compact-handle' : undefined,
            ghostClass: 'sortable-paper-ghost',
            chosenClass: 'sortable-paper-chosen',
            dragClass: 'sortable-paper-drag',
            onStart: function () {
                $reorderTbl.addClass('is-dragging');
            },
            onEnd: function () {
                $reorderTbl.removeClass('is-dragging');
                updatePositionNumbers();
            }
        });

        // Prevent accidental link navigation on click while in reorder mode
        $reorderTbl.on('click', 'a', function (e) {
            e.preventDefault();
        });

        // Move to Top action
        $(document).on('click', '.js-reorder-move-top', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const $panel = $(this).closest('.panel');
            if ($panel.index() === 0) {
                return;
            }
            $panel.prependTo($reorderTbl);
            updatePositionNumbers();
            flashItem($panel);
        });

        // Move to Bottom action
        $(document).on('click', '.js-reorder-move-bottom', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const $panel = $(this).closest('.panel');
            const total = $reorderTbl.find('> .panel').length;
            if ($panel.index() === total - 1) {
                return;
            }
            $panel.appendTo($reorderTbl);
            updatePositionNumbers();
            flashItem($panel);
        });

        // Move to specific position action
        $(document).on('click', '.js-reorder-move-to-pos-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();
            const $panel = $(this).closest('.panel');
            const total = $reorderTbl.find('> .panel').length;
            const currentPos = $panel.index() + 1;
            const input = window.prompt('Enter target position (1 to ' + total + '):', String(currentPos));
            if (input === null) {
                return;
            }
            const targetPos = parseInt(String(input).trim(), 10);
            if (!targetPos || targetPos < 1 || targetPos > total || targetPos === currentPos) {
                return;
            }

            if (targetPos === 1) {
                $panel.prependTo($reorderTbl);
            } else {
                const $allPanels = $reorderTbl.find('> .panel');
                if (targetPos > currentPos) {
                    $allPanels.eq(targetPos - 1).after($panel);
                } else {
                    $allPanels.eq(targetPos - 1).before($panel);
                }
            }
            updatePositionNumbers();
            flashItem($panel);
        });

        // Instant search / filter papers in reorder mode
        $(document).on('input', '#reading-list-reorder-search', function () {
            const term = String($(this).val() || '').toLowerCase().trim();
            $reorderTbl.find('> .panel').each(function () {
                const $panel = $(this);
                if (!term) {
                    $panel.show();
                    return;
                }
                const text = $panel.text().toLowerCase();
                if (text.indexOf(term) !== -1) {
                    $panel.show();
                } else {
                    $panel.hide();
                }
            });
        });

        $('#reading-list-save-order-btn').on('click', function (e) {
            e.preventDefault();
            const $btn = $(this);
            const listId = currentReadingListId();
            if (!listId) {
                return;
            }

            const orderedPaperIds = [];
            $reorderTbl.find('> .panel').each(function () {
                const idAttr = $(this).attr('id') || '';
                const match = idAttr.match(/^res_(\d+)$/);
                if (match && match[1]) {
                    orderedPaperIds.push(parseInt(match[1], 10));
                }
            });

            if (!orderedPaperIds.length) {
                return;
            }

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-pulse fa-fw"></i> Saving...');
            $('#reading-list-cancel-order-btn').addClass('disabled').css('pointer-events', 'none');

            postListAction(appBaseUrl + '/library/ajax-update-reading-list-papers-order', {
                reading_list_id: listId,
                ordered_ids: orderedPaperIds
            }).done(function (res) {
                if (res && res.redirect) {
                    window.location.href = res.redirect;
                } else {
                    window.location.href = appBaseUrl + '/library/list/' + listId + '?sort=position';
                }
            }).fail(function (xhr) {
                $btn.prop('disabled', false).html('<i class="fa-solid fa-check"></i> Save order');
                $('#reading-list-cancel-order-btn').removeClass('disabled').css('pointer-events', '');
                const msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : 'Could not save the new paper order. Please try again.';
                window.alert(msg);
            });
        });
    }
})(jQuery);

