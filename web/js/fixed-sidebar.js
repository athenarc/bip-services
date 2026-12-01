$(document).ready(() => {
    const $tocPanel = $('#toc-panel');
    if (!$tocPanel.length) { return; }

    const $sidebarBody = $tocPanel.find('.sidebar-body');
    const $tocHeader = $tocPanel.find('.toc-header');

    let isManualNavigating = false;
    let manualNavTimeout = null;

    // Helper: set active TOC item and expand its parent group if needed
    function setActiveLink(id) {
        if (!id) { return; }
        $sidebarBody.find('.toc-link, .toc-heading a').removeClass('active');
        const $activeLink = $sidebarBody.find(`a[href="#${id}"]`);
        if ($activeLink.length) {
            $activeLink.addClass('active');

            // Auto-expand parent category on desktop if collapsed
            const winWidth = $(window).width() || 0;
            if (winWidth >= 992) {
                const $parentCollapse = $activeLink.closest('.collapse');
                if ($parentCollapse.length && !$parentCollapse.hasClass('in')) {
                    $parentCollapse.collapse('show');
                }
            }
        }
    }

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

    // 3. Handle clicks on any TOC link
    $sidebarBody.on('click', 'a[href^="#"]', function () {
        const targetHash = $(this).attr('href');
        if (targetHash && targetHash.length > 1) {
            const targetId = targetHash.substring(1);
            setActiveLink(targetId);

            // Temporarily lock scrollspy from overriding while smooth scrolling to target
            isManualNavigating = true;
            if (manualNavTimeout) {
                clearTimeout(manualNavTimeout);
            }
            manualNavTimeout = setTimeout(() => {
                isManualNavigating = false;
                onScroll();
            }, 800);
        }

        // On mobile, auto-close the mobile panel
        const winWidth = $(window).width() || 0;
        if (winWidth < 992 && $tocPanel.hasClass('is-open')) {
            $tocPanel.removeClass('is-open');
            $sidebarBody.stop(true, true).slideUp(180);
        }
    });

    // 4. Mobile Floating Action Button (FAB) - only for indicators & help docs
    const isDocPage = $(':is(#indicators, #help, #admin-spaces-editor)').length > 0;
    let $fab = $('#toc-mobile-fab');
    if (isDocPage && !$fab.length) {
        $fab = $('<button>', {
            id: 'toc-mobile-fab',
            class: 'toc-mobile-fab',
            type: 'button',
            'aria-label': 'Jump to section',
            html: '<i class="fa-solid fa-list-ul"></i> <span>Jump to section</span>'
        }).appendTo('body');

        $fab.on('click', function (e) {
            e.preventDefault();
            $tocPanel.addClass('is-open');
            $sidebarBody.stop(true, true).slideDown(200);

            const panelOffset = $tocPanel.offset();
            const targetTop = (panelOffset && typeof panelOffset.top === 'number') ? panelOffset.top - 70 : 0;
            window.scrollTo({ top: Math.max(0, targetTop), behavior: 'smooth' });
        });
    }

    // 5. ScrollSpy & FAB visibility
    // Only track headings that actually have a matching anchor link in the sidebar
    const validIds = new Set();
    $sidebarBody.find('a[href^="#"]').each(function () {
        const hash = $(this).attr('href');
        if (hash && hash.length > 1) {
            validIds.add(hash.substring(1));
        }
    });

    const $headings = $(':is(#indicators, #help, #admin-spaces-editor) .main-content')
        .find('h2[id], h3[id], h4[id]')
        .filter(function () {
            return validIds.has(this.id);
        });

    function onScroll() {
        if (!isDocPage) {
            return;
        }

        const scrollPos = $(window).scrollTop() || 0;
        const winWidth = $(window).width() || 0;
        const winHeight = $(window).height() || 0;
        const docHeight = $(document).height() || 0;

        // FAB visibility on mobile
        if ($fab && $fab.length) {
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
        }

        // If currently smooth-scrolling from a direct user click, preserve the clicked target highlight
        if (isManualNavigating) {
            return;
        }

        // Active heading highlight
        let currentId = null;
        const offset = 90;

        // If scrolled all the way to the bottom of the page, activate the last heading
        const isAtBottom = (scrollPos + winHeight >= docHeight - 30);
        if (isAtBottom && $headings.length) {
            currentId = $headings.last().attr('id');
        } else {
            $headings.each(function () {
                const headingOffset = $(this).offset();
                if (headingOffset && typeof headingOffset.top === 'number') {
                    if (headingOffset.top <= scrollPos + offset) {
                        currentId = $(this).attr('id');
                    }
                }
            });
        }

        if (currentId) {
            setActiveLink(currentId);
        } else if ($headings.length && scrollPos <= 100) {
            // Near the top of the page, activate the first heading
            setActiveLink($headings.first().attr('id'));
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
            if ($fab && $fab.length) {
                $fab.removeClass('is-visible');
            }
        } else {
            if (!$tocPanel.hasClass('is-open')) {
                $sidebarBody.hide();
            }
        }
    });

    // Initialize active link on page load
    if (window.location.hash && window.location.hash.length > 1) {
        const initialId = window.location.hash.substring(1);
        if (validIds.has(initialId)) {
            setActiveLink(initialId);
        } else {
            onScroll();
        }
    } else {
        onScroll();
    }
});
