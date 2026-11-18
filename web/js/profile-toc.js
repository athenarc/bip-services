if ('scrollRestoration' in history) { history.scrollRestoration = 'manual'; }

/**
 * Scholar profile "Sections" panel: builds the index from the Section Divider
 * headings of #profile-content and highlights the section currently in view.
 * Markup: views/scholar/_profile_sidebar.php; styles: fixed-sidebar.css (links)
 * and scholar-profile-sidebar.css.
 */
document.addEventListener('DOMContentLoaded', () => {
    const profileContent = document.getElementById('profile-content');
    const tocList = document.getElementById('profile-toc');
    if (!profileContent || !tocList) { return; }

    const sectionsPanel = document.getElementById('scholar-sections-panel');
    // Keep in sync with OFFSET_PROFILE in scrollToAnchor.js
    const TOP_OFFSET = 70;

    let manualNavUntil = 0;

    /** Hides the Sections panel when there is nothing to list. */
    function updatePanelVisibility() {
        if (!sectionsPanel) { return; }
        sectionsPanel.style.display = tocList.querySelector('li') ? '' : 'none';
    }

    function setActive(id) {
        tocList.querySelectorAll('a.toc-link.active').forEach(a => a.classList.remove('active'));
        if (!id) { return; }
        const link = tocList.querySelector(`a.toc-link[href="#${CSS.escape(id)}"]`);
        if (link) { link.classList.add('active'); }
    }

    function trackedDividers() {
        return Array.from(tocList.querySelectorAll('a.toc-link'))
            .map(a => document.getElementById(a.getAttribute('href').substring(1)))
            .filter(Boolean);
    }

    /** Picks the last section whose top has scrolled past the offset (or the first one). */
    function refreshActive() {
        if (Date.now() < manualNavUntil) { return; }
        const dividers = trackedDividers();
        if (!dividers.length) { return; }

        const atBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 30;
        if (atBottom) {
            setActive(dividers[dividers.length - 1].id);
            return;
        }

        let current = dividers[0].id;
        dividers.forEach(d => {
            if (d.getBoundingClientRect().top <= TOP_OFFSET + 20) { current = d.id; }
        });
        setActive(current);
    }

    /**
     * Builds the table of contents from section divider headings
     * Creates nested lists based on heading levels (h1, h2, h3)
     */
    function buildProfileToc() {
        const activeLink = tocList.querySelector('a.toc-link.active');
        const activeHref = activeLink ? activeLink.getAttribute('href') : null;

        tocList.innerHTML = '';
        const headings = profileContent.querySelectorAll('.section-divider h1, .section-divider h2, .section-divider h3');
        if (!headings.length) { return; }

        let currentLevel = 1;
        const ulStack = [tocList];

        headings.forEach(heading => {
            const divider = heading.closest('.section-divider');
            if (!divider || !divider.id) { return; }

            // Extract title: prefer tooltip title, fallback to text content
            const span = heading.querySelector('span[role="button"][data-toggle="popover"]');
            let title = span ? (span.getAttribute('title') || '').trim() : '';
            if (!title) { title = (heading.textContent || '').replace(/\s+/g, ' ').trim(); }
            if (!title || /\bmissing\s+works\b/i.test(title)) { return; }

            // Calculate heading level (1-3, clamped)
            const level = Math.min(3, Math.max(1, parseInt(heading.tagName.replace('H', ''), 10) || 1));

            // Create nested <ul> elements when going deeper
            while (currentLevel < level) {
                const ul = document.createElement('ul');
                ulStack[ulStack.length - 1].appendChild(ul);
                ulStack.push(ul);
                currentLevel++;
            }
            // Close nested <ul> elements when going shallower
            while (currentLevel > level) {
                ulStack.pop();
                currentLevel--;
            }

            // Create TOC item with link
            const li = document.createElement('li');
            li.className = `toc-item level-${level}`;
            const link = document.createElement('a');
            link.className = 'toc-link';
            if (`#${divider.id}` === activeHref) { link.classList.add('active'); }
            link.textContent = title;
            link.href = `#${divider.id}`;
            li.appendChild(link);
            ulStack[ulStack.length - 1].appendChild(li);
        });
    }

    function rebuild() {
        buildProfileToc();
        updatePanelVisibility();
        refreshActive();
    }

    // Clicked link stays highlighted while smooth-scrolling to its section
    tocList.addEventListener('click', e => {
        const link = (e.target instanceof Element) ? e.target.closest('a.toc-link') : null;
        if (!link) { return; }
        setActive(link.getAttribute('href').substring(1));
        manualNavUntil = Date.now() + 800;
    });

    // Build TOC on page load
    rebuild();

    // Watch for DOM changes and rebuild TOC
    let scheduled = false;
    const mutationObserver = new MutationObserver(() => {
        if (scheduled) { return; }
        scheduled = true;
        setTimeout(() => {
            scheduled = false;
            rebuild();
        }, 150);
    });
    mutationObserver.observe(profileContent, { childList: true, subtree: true, characterData: true });

    // Scroll spy (throttled)
    let scrollTimeout = null;
    window.addEventListener('scroll', () => {
        if (scrollTimeout) { return; }
        scrollTimeout = setTimeout(() => {
            scrollTimeout = null;
            refreshActive();
        }, 100);
    }, { passive: true });
});
