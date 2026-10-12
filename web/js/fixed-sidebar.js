$(document).ready(() => {
    const $tocPanel = $('#toc-panel');
    if (!$tocPanel.length) { return; }

    const $sidebarBody = $tocPanel.find('.sidebar-body');
    const $tocHeader = $tocPanel.find('.toc-header');

    // 1. Mobile toggle on header click (< 992px)
    $tocHeader.on('click', function (e) {
        const winWidth = $(window).width() || 0;
        if (winWidth < 992) {
            e.preventDefault();
            const isOpen = $tocPanel.hasClass('is-open');
            if (isOpen) {
                $tocPanel.removeClass('is-open');
                $sidebarBody.stop(true, true).slideUp(200);
            } else {
                $tocPanel.addClass('is-open');
                $sidebarBody.stop(true, true).slideDown(200);
            }
        }
    });

    // 2. Keep collapse carets synced in indicators view
    $('.sidebar').on('show.bs.collapse', '.collapse', function () {
        const id = $(this).attr('id');
        $(`.toc-link[data-target="#${id}"], .toc-link[href="#${id}"]`)
            .removeClass('collapsed')
            .attr('aria-expanded', 'true')
            .find('.caret').removeClass('collapsed');
    });

    $('.sidebar').on('hide.bs.collapse', '.collapse', function () {
        const id = $(this).attr('id');
        $(`.toc-link[data-target="#${id}"], .toc-link[href="#${id}"]`)
            .addClass('collapsed')
            .attr('aria-expanded', 'false')
            .find('.caret').addClass('collapsed');
    });

    // 3. When clicking any link in mobile TOC, auto-close the mobile panel
    $sidebarBody.on('click', 'a.toc-link, .toc-heading a', function () {
        const winWidth = $(window).width() || 0;
        if (winWidth < 992 && $tocPanel.hasClass('is-open')) {
            $tocPanel.removeClass('is-open');
            $sidebarBody.stop(true, true).slideUp(180);
        }
    });

    // 4. Mobile Floating Action Button (FAB)
    let $fab = $('#toc-mobile-fab');
    if (!$fab.length) {
        $fab = $('<button>', {
            id: 'toc-mobile-fab',
            class: 'toc-mobile-fab',
            type: 'button',
            'aria-label': 'Jump to section',
            html: '<i class="fa-solid fa-list-ul"></i> <span>Jump to section</span>'
        }).appendTo('body');
    }

    $fab.on('click', function (e) {
        e.preventDefault();
        $tocPanel.addClass('is-open');
        $sidebarBody.stop(true, true).slideDown(200);

        const panelOffset = $tocPanel.offset();
        const targetTop = (panelOffset && typeof panelOffset.top === 'number') ? panelOffset.top - 70 : 0;
        window.scrollTo({ top: Math.max(0, targetTop), behavior: 'smooth' });
    });

    // 5. ScrollSpy & FAB visibility
    const $headings = $(':is(#indicators, #help) .main-content').find('h2[id], h3[id], h4[id]');

    function onScroll() {
        const scrollPos = $(window).scrollTop() || 0;
        const winWidth = $(window).width() || 0;

        // FAB visibility on mobile
        if (winWidth < 992) {
            const panelOffset = $tocPanel.offset();
            const panelTop = (panelOffset && typeof panelOffset.top === 'number') ? panelOffset.top : 0;
            const panelHeight = $tocPanel.outerHeight() || 0;
            const threshold = panelTop + panelHeight + 80;

            if (scrollPos > threshold) {
                $fab.addClass('is-visible');
            } else {
                $fab.removeClass('is-visible');
            }
        } else {
            $fab.removeClass('is-visible');
        }

        // Active heading highlight
        let currentId = null;
        const offset = 90;

        $headings.each(function () {
            const headingOffset = $(this).offset();
            if (headingOffset && typeof headingOffset.top === 'number') {
                if (headingOffset.top <= scrollPos + offset) {
                    currentId = $(this).attr('id');
                }
            }
        });

        if (currentId) {
            $sidebarBody.find('.toc-link, .toc-heading a').removeClass('active');
            const $activeLink = $sidebarBody.find(`a[href="#${currentId}"]`);
            if ($activeLink.length) {
                $activeLink.addClass('active');

                // Auto-expand parent category on desktop if collapsed
                if (winWidth >= 992) {
                    const $parentCollapse = $activeLink.closest('.collapse');
                    if ($parentCollapse.length && !$parentCollapse.hasClass('in')) {
                        $parentCollapse.collapse('show');
                    }
                }
            }
        }
    }

    let scrollTimeout;
    $(window).on('scroll', () => {
        if (!scrollTimeout) {
            scrollTimeout = setTimeout(() => {
                onScroll();
                scrollTimeout = null;
            }, 60);
        }
    });

    $(window).on('resize', () => {
        const winWidth = $(window).width() || 0;
        if (winWidth >= 992) {
            $sidebarBody.css('display', '');
            $tocPanel.removeClass('is-open');
            $fab.removeClass('is-visible');
        } else {
            if (!$tocPanel.hasClass('is-open')) {
                $sidebarBody.hide();
            }
        }
    });

    // Run on initial load
    onScroll();
});
