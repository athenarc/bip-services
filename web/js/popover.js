function StartPopover() {
    // the function was added also in CustomBootstrapModal,
    // because when a new element is added in the html tree (ajax)
    // popover needs reinitialization !!
    $('[data-toggle="popover"]').popover({
        html: true,
        container: 'body',
    });

    // set a different title when hovering on the element
    $('.impact-icon, .impact-icon-expand-wrap, .reproducibility-badge').each(function () {
        const hoverTitle = $(this).attr('data-hover-title');
        if (hoverTitle) {
            $(this).on('mouseenter', function() {
                $(this).attr('title', hoverTitle);
            }).on('mouseleave', function() {
                // Remove title to prevent conflict with popover
                $(this).removeAttr('title');
            });
        }
    });
}

/**
 * Hide other impact-icon popovers and drop their focus so only one wrap
 * stays expanded / open at a time.
 */
function closeOtherImpactIconWraps($keep) {
    $('.impact-icon-expand-wrap').not($keep).each(function () {
        const $other = $(this);
        if (this.contains(document.activeElement)) {
            document.activeElement.blur();
        }
        if ($other.data('bs.popover')) {
            $other.popover('hide');
            (($other.data('bs.popover') || {}).inState || {}).click = false; // fix for BS 3.3.6
        }
    });
}

$(() => {
    StartPopover();

    $(document).on('mouseenter', '.impact-icon-expand-wrap', function () {
        closeOtherImpactIconWraps($(this));
    });

    $(document).on('show.bs.popover', '.impact-icon-expand-wrap', function () {
        closeOtherImpactIconWraps($(this));
    });

    $(document).on('click', e => {
        $('[data-toggle="popover"],[data-original-title]').each(function () {
            // the 'is' for buttons that trigger popups
            // the 'has' for icons within a button that triggers a popup
            if (!$(this).is(e.target) && $(this).has(e.target).length === 0 && $('.popover').has(e.target).length === 0) {
                (($(this).popover('hide').data('bs.popover') || {}).inState || {}).click = false; // fix for BS 3.3.6
            }
        });
    });
});
