/**
 * Plays the hover animations of the BIP! logos (app\components\LogoWidget).
 * How logo packages use this is described in resources/logos/README.md.
 */
(function () {
    'use strict';

    function getRoot(host) {
        // Browsers without declarative shadow DOM leave the template in the page.
        const template = host.querySelector('template[shadowrootmode]');

        if (!host.shadowRoot && template) {
            host.attachShadow({ mode: 'open' }).appendChild(template.content);
            template.remove();
        }

        return host.shadowRoot;
    }

    function init(host) {
        const root = getRoot(host);
        const svg = root && root.querySelector('svg');

        if (!svg) {
            return;
        }

        host.addEventListener('pointerenter', () => {
            if (svg.classList.contains('is-playing')) {
                return;
            }
            svg.querySelectorAll('.jitter').forEach((element) => {
                element.style.setProperty('--jitter', Math.random().toFixed(2));
            });
            svg.classList.add('is-playing');
        });

        host.addEventListener('pointerleave', () => {
            // Let running animations finish, except for the endless ones.
            const finite = svg.getAnimations({ subtree: true }).filter((animation) => {
                return animation.effect.getComputedTiming().endTime !== Infinity;
            });

            Promise.allSettled(finite.map((animation) => animation.finished)).then(() => {
                if (!host.matches(':hover')) {
                    svg.classList.remove('is-playing');
                }
            });
        });
    }

    document.querySelectorAll('.bip-logo').forEach(init);
}());
