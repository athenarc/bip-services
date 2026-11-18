/**
 * Scholar profile sidebar, Template panel (views/scholar/_profile_sidebar.php):
 * the template description is clamped to a few lines; "Show more" appears only
 * when it is actually cut, and toggles the full text.
 */
(function ($) {
    'use strict';

    $(() => {
        const $desc = $('#scholar-template-desc');
        const $toggle = $('.scholar-template-desc-toggle');
        if (!$desc.length || !$toggle.length) { return; }

        const isCut = () => $desc[0].scrollHeight > $desc[0].clientHeight + 1;

        // The panel may start collapsed (no height to measure): check again when it opens.
        const refresh = () => {
            if ($desc.hasClass('is-clamped')) {
                $toggle.prop('hidden', !isCut());
            }
        };

        refresh();
        $(window).on('resize', refresh);
        $(document).on('click', '[data-library-panel="template"]', () => setTimeout(refresh, 0));

        $toggle.on('click', () => {
            const expanded = $desc.hasClass('is-clamped');
            $desc.toggleClass('is-clamped', !expanded);
            $toggle.attr('aria-expanded', String(expanded)).text(expanded ? 'Show less' : 'Show more');
        });
    });
})(jQuery);
