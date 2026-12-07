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
        const accountTheme = documentRoot.dataset.accountTheme;
        const status = document.querySelector('[data-account-theme-status]');
        const themeMessage = status?.querySelector('[data-account-theme-message]');
        let pending = false;

        function setFailure(failed) {
            if (!status || !themeMessage) return;
            status.classList.toggle('sr-only', !failed);
            themeMessage.textContent = failed ? status.dataset.failureText : '';
        }

        function applyTheme(theme) {
            documentRoot.dataset.theme = theme;
            syncAppearance();
            document.cookie = `starter_kit_appearance=${theme}; Path=/; Max-Age=31536000; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
            try {
                window.localStorage.setItem('starter-kit:appearance', theme);
            } catch {
                // Current document still uses the selected appearance.
            }
        }

        for (const button of appearanceButtons) {
            button.hidden = false;
            button.addEventListener('click', async (event) => {
                if (pending) return;
                const current = ripple ? requestedTheme : (isDark() ? 'dark' : 'light');
                const theme = current === 'dark' ? 'light' : 'dark';
                const version = ++revision;
                requestedTheme = theme;
                const bounds = button.getBoundingClientRect();
                const x = event.detail ? event.clientX : bounds.left + bounds.width / 2;
                const y = event.detail ? event.clientY : bounds.top + bounds.height / 2;
                if (command?.contains(button)) command.close();

                if (accountTheme) {
                    pending = true;
                    appearanceButtons.forEach((control) => control.setAttribute('aria-disabled', 'true'));
                    setFailure(false);
                    try {
                        const response = await fetch(accountTheme, {
                            method: 'PATCH',
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                            },
                            body: JSON.stringify({ appearance: theme }),
                        });
                        if (response.status !== 204) throw new Error('Appearance was not saved.');
                    } catch {
                        setFailure(true);
                        return;
                    } finally {
                        pending = false;
                        appearanceButtons.forEach((control) => control.removeAttribute('aria-disabled'));
                    }
                }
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
