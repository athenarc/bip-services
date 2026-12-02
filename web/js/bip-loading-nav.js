/**
 * Show the shared #loading_results indicator when changing result pages
 * (Yii LinkPager with .bip-link-pager). No global API — DOM event only.
 */
$(document).ready(() => {
    $(document).on('click', '.bip-link-pager a', function (e) {
        const $link = $(this);
        const $li = $link.closest('li');
        if ($li.hasClass('disabled') || $li.hasClass('active')) {
            e.preventDefault();
            return;
        }

        const href = $link.attr('href');
        if (!href || href === '#') {
            return;
        }

        const $loading = $('#loading_results');
        if (!$loading.length) {
            return;
        }

        $loading.addClass('is-visible');
        $('#publications').hide();
        $('#results_tbl').hide();
        $('#results_hdr').hide();
        $('#results_ftr').hide();
        $('#results_set').hide();
        $('#missing-publications-toggle').hide();
        $('#missing-publications').hide();
        $('.works-list-header-wrap').hide();
    });
});
