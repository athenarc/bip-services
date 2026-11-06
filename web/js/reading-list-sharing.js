/*
 * Reading-list sharing: "Sharing" section of the list settings modal (#new-reading-list-modal).
 * Invitations, role changes and revocations are applied immediately through AJAX.
 */
(function ($) {
    'use strict';

    const $section = $('#reading-list-sharing-section');
    if (!$section.length) {
        return;
    }

    const listId = parseInt(String($section.data('reading-list-id') || '0'), 10);
    const $members = $('#reading-list-share-members');
    const $feedback = $('#reading-list-share-feedback');
    const $username = $('#reading-list-share-username');
    const $role = $('#reading-list-share-role');
    let roles = {};
    let sharingChanged = false;
    let mustReload = false;

    function csrfToken() {
        return $('meta[name="csrf-token"]').attr('content') || '';
    }

    function post(action, data) {
        return $.ajax({
            url: `${appBaseUrl}/library/${action}`,
            method: 'POST',
            dataType: 'json',
            data: $.extend({}, data, { _csrf: csrfToken() }),
        });
    }

    function setFeedback(message, isError) {
        $feedback
            .text(message || '')
            .toggleClass('text-danger', !!isError)
            .toggleClass('main-green', !isError && !!message);
    }

    function isActiveStatus(status) {
        return status === 'pending' || status === 'accepted';
    }

    function renderMember(member) {
        const $li = $('<li class="reading-list-share-member"></li>');
        const $name = $('<span class="reading-list-share-member-name"></span>')
            .append('<i class="fa-solid fa-user light-grey-link" aria-hidden="true"></i> ')
            .append($('<span></span>').text(member.username));
        if (member.is_current_user) {
            $name.append(' <span class="grey-text">(you)</span>');
        }
        const $controls = $('<span class="reading-list-share-member-controls"></span>');

        if (member.role === 'owner') {
            $controls.append('<span class="reading-list-role-badge reading-list-role-owner"><i class="fa-solid fa-crown" aria-hidden="true"></i> Owner</span>');
            return $li.append($name, $controls);
        }

        const active = isActiveStatus(member.status);
        const $select = $('<select class="form-control input-sm reading-list-share-role-select js-share-role" aria-label="Role"></select>')
            .attr('data-share-id', member.share_id)
            .prop('disabled', !active);
        $.each(roles, (value, label) => {
            $select.append($('<option></option>').val(value).text(label));
        });
        $select.val(member.role);

        const $status = $('<span class="reading-list-share-status"></span>')
            .addClass(`reading-list-share-status-${member.status}`)
            .attr('title', member.status_title || '')
            .text(member.status_label || member.status);

        const $action = active
            ? $('<button type="button" class="light-grey-link reading-inline-action-btn js-share-revoke" title="Revoke access" aria-label="Revoke access"><i class="fa-solid fa-trash fa-xs" aria-hidden="true"></i></button>')
            : $('<button type="button" class="light-grey-link reading-inline-action-btn js-share-reinvite" title="Invite again" aria-label="Invite again"><i class="fa-solid fa-rotate-right fa-xs" aria-hidden="true"></i></button>');
        $action.attr({ 'data-share-id': member.share_id, 'data-username': member.username });

        $controls.append($select, ' ', $status, ' ', $action);

        return $li.append($name, $controls);
    }

    function loadMembers() {
        return $.getJSON(`${appBaseUrl}/library/ajax-list-shares`, { reading_list_id: listId })
            .done(data => {
                roles = (data && data.roles) || {};
                $members.empty();
                ((data && data.members) || []).forEach(member => {
                    $members.append(renderMember(member));
                });
                if ($members.children().length === 1) {
                    $members.append('<li class="grey-text"><em>This list is not shared with anyone yet.</em></li>');
                }
            })
            .fail(() => {
                $members.html('<li class="text-danger">Could not load the members of this list.</li>');
            });
    }

    function invite(username, role) {
        setFeedback('');
        return post('ajax-invite-user', { reading_list_id: listId, username: username, role: role })
            .done(data => {
                if (!data || !data.success) {
                    setFeedback((data && data.message) || 'Could not invite user.', true);
                    return;
                }
                sharingChanged = true;
                $username.val('');
                setFeedback(`Invitation sent to ${username}.`, false);
                loadMembers();
            })
            .fail(() => setFeedback('Could not invite user.', true));
    }

    // Show the section only when editing an existing list with sharing rights.
    $('#new-reading-list-modal').on('show.bs.modal', event => {
        const trigger = $(/** @type {any} */ (event).relatedTarget || []);
        const show = trigger.data('mode') === 'edit' && String(trigger.data('can-manage-sharing')) === '1';
        $section.toggle(show);
        setFeedback('');
        if (show) {
            loadMembers();
        }
    });

    $('#new-reading-list-modal').on('hidden.bs.modal', () => {
        if (mustReload) {
            window.location.href = `${appBaseUrl}/library/list`;
        } else if (sharingChanged) {
            // refresh sidebar sharing icons / list-note slots
            window.location.reload();
        }
    });

    $('#reading-list-share-invite-btn').on('click', e => {
        e.preventDefault();
        const username = String($username.val() || '').trim();
        if (!username) {
            setFeedback('Please enter a username.', true);
            $username.trigger('focus');
            return;
        }
        invite(username, String($role.val()));
    });

    // Enter in the username field invites (and must not submit the settings form).
    $username.on('keydown', e => {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('#reading-list-share-invite-btn').trigger('click');
        }
    });

    $members.on('change', '.js-share-role', function () {
        const $select = $(this);
        $select.prop('disabled', true);
        post('ajax-update-share-role', { share_id: $select.data('share-id'), role: $select.val() })
            .done(data => {
                if (!data || !data.success) {
                    setFeedback((data && data.message) || 'Could not change the role.', true);
                } else {
                    sharingChanged = true;
                    setFeedback('Role updated.', false);
                }
                loadMembers();
            })
            .fail(() => {
                setFeedback('Could not change the role.', true);
                loadMembers();
            });
    });

    $members.on('click', '.js-share-revoke', function (e) {
        e.preventDefault();
        const $btn = $(this);
        // eslint-disable-next-line no-alert
        if (!window.confirm(`Revoke the access of ${$btn.data('username')} to this list?`)) {
            return;
        }
        $btn.prop('disabled', true);
        post('ajax-revoke-share', { share_id: $btn.data('share-id') })
            .done(data => {
                sharingChanged = true;
                if (data && data.lost_access) {
                    mustReload = true;
                    $('#new-reading-list-modal').modal('hide');
                    return;
                }
                setFeedback('Access revoked.', false);
                loadMembers();
            })
            .fail(() => {
                setFeedback('Could not revoke access.', true);
                $btn.prop('disabled', false);
            });
    });

    $members.on('click', '.js-share-reinvite', function (e) {
        e.preventDefault();
        const $btn = $(this);
        const $select = $btn.closest('li').find('.js-share-role');
        invite(String($btn.data('username')), String($select.val() || 'viewer'));
    });
})(jQuery);
