/**
 * Compact Indicators element (components/views/indicators_item_compact.php).
 * Popovers themselves come from js/popover.js (click to open, click elsewhere to close);
 * this adds:
 *  - .ic-open on the chip while its popover is shown (keeps the chip highlighted and
 *    hides its hover label);
 *  - Esc closes the open popover and returns focus to its chip.
 */
(function ($) {
    'use strict';

    $(document)
        .on('shown.bs.popover', '.indicators-compact [data-toggle="popover"]', function () {
            $(this).addClass('ic-open');
        })
        .on('hidden.bs.popover', '.indicators-compact [data-toggle="popover"]', function () {
            $(this).removeClass('ic-open');
            // BS 3.3.6: a popover closed from outside keeps its click state.
            const popover = $(this).data('bs.popover');
            if (popover && popover.inState) {
                popover.inState.click = false;
            }
        })
        .on('keydown', (event) => {
            if (event.key !== 'Escape') { return; }
            const $open = $('.indicators-compact .ic-open');
            if (!$open.length) { return; }
            $open.popover('hide');
            $open.first().trigger('focus');
        });
})(jQuery);
