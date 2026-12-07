export function initAppearance(root, command) {
    const appearanceButtons = [...root.querySelectorAll('[data-shell-appearance], [data-ui-appearance]')];
    if (appearanceButtons.length) {
        const documentRoot = document.documentElement;
        const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
        function isDark() {
            const theme = documentRoot.dataset.theme;
            return theme === 'dark' || (theme === 'system' && systemDark.matches);
        }
        function syncAppearance() {
            for (const button of appearanceButtons) {
                button.setAttribute('aria-pressed', String(isDark()));
            }
        }
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let ripple = null;
        let requestedTheme;
        let revision = 0;
        function applyTheme(theme) {
            documentRoot.dataset.theme = theme;
            syncAppearance();
            try {
                window.localStorage.setItem('starter-kit:appearance', theme);
            } catch {
                // Current document still uses the selected appearance.
            }
        }

        for (const button of appearanceButtons) {
            button.hidden = false;
            button.addEventListener('click', (event) => {
                const current = ripple ? requestedTheme : (isDark() ? 'dark' : 'light');
                const theme = current === 'dark' ? 'light' : 'dark';
                const version = ++revision;
                requestedTheme = theme;
                const bounds = button.getBoundingClientRect();
                const x = event.detail ? event.clientX : bounds.left + bounds.width / 2;
                const y = event.detail ? event.clientY : bounds.top + bounds.height / 2;
                if (command?.contains(button)) command.close();
                if (ripple || motion.matches || typeof document.startViewTransition !== 'function') {
                    ripple?.skipTransition();
                    applyTheme(theme);
                    return;
                }
                const radius = Math.ceil(Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y)));
                documentRoot.dataset.shellThemeTransition = '';
                const transition = document.startViewTransition(() => {
                    if (version === revision) applyTheme(theme);
                });
                ripple = transition;
                transition.ready.then(() => {
                    const timing = getComputedStyle(documentRoot).getPropertyValue('--motion-slow').trim();
                    const duration = parseFloat(timing) * (timing.endsWith('ms') ? 1 : 1000);
                    documentRoot.animate(
                        { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`] },
                        { duration, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'both', pseudoElement: '::view-transition-new(root)' },
                    );
                }).catch(() => transition.skipTransition());
                const cleanup = () => {
                    if (ripple === transition) {
                        ripple = null;
                        delete documentRoot.dataset.shellThemeTransition;
                    }
                };
                transition.finished.then(cleanup, cleanup);
            });
        }
        systemDark.addEventListener('change', syncAppearance);
        syncAppearance();
    }
}
