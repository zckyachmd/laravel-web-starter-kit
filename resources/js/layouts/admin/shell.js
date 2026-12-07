import { dismissOnFocusLeave } from '../../components/anchored-panel.js';
import { initAppearance } from '../../components/appearance.js';

const breakpoint = '(max-width: 63.9375rem)';

export function init() {
    const root = document.querySelector('[data-app-shell]');
    if (!root) return;

    const drawer = root.querySelector('#workspace-navigation');
    const command = root.querySelector('#workspace-command');
    const dialogs = [...root.querySelectorAll('dialog.app-shell-dialog')];
    const collapse = root.querySelector('[data-shell-collapse]');
    const search = command.querySelector('[data-shell-search]');
    const empty = command.querySelector('[data-shell-empty]');
    const items = [...command.querySelectorAll('[data-shell-command-item]')];
    const groups = [...command.querySelectorAll('[data-shell-command-group]')];
    const mobile = window.matchMedia(breakpoint);
    const openers = new WeakMap();
    const supportsDialog = typeof drawer.showModal === 'function';
    root.dataset.shellReady = '';
    collapse.hidden = false;
    const accountTheme = document.documentElement.hasAttribute('data-account-theme');
    const sidebar = root.querySelector('[data-account-sidebar]');
    const device = root.querySelector('[data-account-device]');

    function setCollapsed(collapsed) {
        root.toggleAttribute('data-shell-collapsed', collapsed);
        collapse.setAttribute('aria-expanded', String(!collapsed));
        if (sidebar) {
            sidebar.setAttribute('aria-pressed', String(collapsed));
            sidebar.querySelector('[data-account-sidebar-label]').textContent = collapsed
                ? sidebar.dataset.collapsedLabel : sidebar.dataset.expandedLabel;
        }
    }

    if (accountTheme) {
        try {
            setCollapsed(localStorage.getItem('starter-kit:sidebar') === 'collapsed');
        } catch {
            // Sidebar stays expanded if browser storage is disabled.
        }
    }

    function toggleSidebar() {
        const collapsed = !root.hasAttribute('data-shell-collapsed');
        setCollapsed(collapsed);
        if (accountTheme) {
            try {
                localStorage.setItem('starter-kit:sidebar', collapsed ? 'collapsed' : 'expanded');
            } catch {
                // Current document still uses the selected sidebar state.
            }
        }
    }

    collapse.addEventListener('click', toggleSidebar);
    sidebar?.addEventListener('click', toggleSidebar);

    if (device) {
        const density = device.querySelector('[data-account-density]');
        density.value = document.documentElement.dataset.density ?? 'comfortable';
        density.dispatchEvent(new CustomEvent('ui:select-refresh'));
        density.addEventListener('change', () => {
            document.documentElement.dataset.density = density.value;
            try {
                localStorage.setItem('starter-kit:density', density.value);
            } catch {
                // Current document still uses the selected density.
            }
        });
        device.hidden = false;
    }

    function updateResults() {
        const query = search.value.trim().toLocaleLowerCase();
        const terms = query ? query.split(/\s+/) : [];
        for (const item of items) {
            const label = item.querySelector('[data-shell-command-label]').textContent.toLocaleLowerCase();
            item.closest('li').hidden = (!query && item.hasAttribute('data-shell-command-query-only'))
                || !terms.every((term) => label.includes(term));
        }
        for (const group of groups) {
            group.hidden = !group.querySelector('li:not([hidden]) [data-shell-command-item]:not([hidden])');
        }
        const first = activeItems()[0];
        empty.hidden = Boolean(first);
        setActive(first);
    }

    function activeItems() {
        return items.filter((item) => !item.hidden && !item.closest('li').hidden);
    }

    function setActive(active) {
        for (const item of items) item.toggleAttribute('data-shell-command-active', item === active);
    }

    function openDialog(dialog, opener) {
        if (dialog.open) return;
        openers.set(dialog, opener);
        if (dialog === command) {
            search.value = '';
            updateResults();
        }
        dialog.showModal();
    }

    if (supportsDialog) {
        root.dataset.shellDialogReady = '';
        const triggers = [...root.querySelectorAll('[data-shell-open]')];
        for (const trigger of triggers) {
            trigger.hidden = false;
            trigger.addEventListener('click', () => {
                const dialog = dialogs.find((entry) => entry.id === trigger.dataset.shellOpen);
                if (!dialog) return;
                const menu = trigger.closest('details.app-shell-utility');
                if (menu) menu.open = false;
                openDialog(dialog, menu?.querySelector('summary') ?? trigger);
            });
        }

        for (const dialog of dialogs) {
            dialog.addEventListener('close', () => {
                const opener = openers.get(dialog);
                if (opener instanceof HTMLElement && opener.getClientRects().length) opener.focus();
                else if (dialog === drawer && !mobile.matches) collapse.focus();
            });
        }
        if (!CSS.supports('overlay', 'auto')) {
            function closeDrawer() {
                if (!drawer.open || drawer.hasAttribute('data-shell-closing')) return;
                if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    drawer.close();
                    return;
                }
                drawer.dataset.shellClosing = '';
                requestAnimationFrame(() => {
                    const animation = drawer.getAnimations().find(({ animationName }) => animationName === 'shell-drawer-out');
                    const finish = () => {
                        if (drawer.hasAttribute('data-shell-closing') && drawer.open) drawer.close();
                    };
                    if (animation) animation.finished.then(finish, finish);
                    else finish();
                });
            }
            drawer.addEventListener('submit', (event) => {
                if (event.target.getAttribute('method') !== 'dialog') return;
                event.preventDefault();
                closeDrawer();
            });
            drawer.addEventListener('cancel', (event) => {
                event.preventDefault();
                closeDrawer();
            });
            drawer.addEventListener('close', () => { delete drawer.dataset.shellClosing; });
        }
        const utilities = root.querySelector('[data-shell-utilities]');
        const utilitiesHome = root.querySelector('[data-shell-utilities-home]');
        const utilitiesMobile = drawer.querySelector('[data-shell-utilities-mobile]');
        function syncMobile() {
            if (!mobile.matches && drawer.open) drawer.close();
            const focusedUtility = utilities?.contains(document.activeElement);
            if (utilities) {
                utilities.querySelectorAll('details[open]').forEach((detail) => { detail.open = false; });
                (mobile.matches ? utilitiesMobile : utilitiesHome).append(utilities);
                const appearanceUtility = utilities.querySelector('[data-shell-appearance]');
                if (appearanceUtility) {
                    if (mobile.matches) utilities.prepend(appearanceUtility);
                    else utilities.append(appearanceUtility);
                }
            }
            if (mobile.matches && focusedUtility) root.querySelector('[data-shell-open="workspace-navigation"]').focus();
        }
        mobile.addEventListener('change', syncMobile);
        syncMobile();
        if (!('closedBy' in command)) {
            function isBackdrop(event) {
                if (event.target !== command) return false;
                const bounds = command.getBoundingClientRect();
                return event.clientX < bounds.left || event.clientX >= bounds.right
                    || event.clientY < bounds.top || event.clientY >= bounds.bottom;
            }
            let startedOutside = false;
            command.addEventListener('pointerdown', (event) => { startedOutside = isBackdrop(event); });
            command.addEventListener('pointercancel', () => { startedOutside = false; });
            command.addEventListener('click', (event) => {
                if (startedOutside && isBackdrop(event)) command.close();
                startedOutside = false;
            });
        }
        command.addEventListener('focusout', (event) => {
            if (command.open && event.relatedTarget && !command.contains(event.relatedTarget)) command.close();
        });
        window.addEventListener('blur', () => {
            if (command.open) command.close();
        });
        search.addEventListener('input', updateResults);
        command.addEventListener('focusin', (event) => {
            if (items.includes(event.target)) setActive(event.target);
            else if (event.target === search) setActive(activeItems()[0]);
        });
        search.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || event.isComposing) return;
            event.preventDefault();
            command.close();
        });
        command.addEventListener('keydown', (event) => {
            if (event.isComposing || !['ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) return;
            const links = activeItems();
            if (!links.length) return;
            const index = links.indexOf(document.activeElement);
            if (document.activeElement === search && event.key === 'Enter') {
                event.preventDefault();
                links[0].click();
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                if (document.activeElement !== search && index < 0) return;
                const target = index < 0 ? (event.key === 'ArrowDown' ? 0 : links.length - 1) : index + (event.key === 'ArrowDown' ? 1 : -1);
                event.preventDefault();
                (links[target] ?? search).focus();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (!(event.metaKey || event.ctrlKey) || event.altKey || event.shiftKey || event.key.toLowerCase() !== 'k' || dialogs.some((dialog) => dialog !== command && dialog.open)) return;
            event.preventDefault();
            if (command.open) command.close();
            else openDialog(command, document.activeElement);
        });
    }

    initAppearance(root, command);

    const menus = [...root.querySelectorAll('details.app-shell-utility')];
    function dismissMenus(event) {
        for (const menu of menus) {
            if (menu.open && !menu.contains(event.target)) menu.open = false;
        }
    }
    document.addEventListener('pointerdown', dismissMenus, true);
    drawer.addEventListener('close', () => {
        for (const menu of menus) {
            if (drawer.contains(menu)) menu.open = false;
        }
    });
    for (const utility of menus) {
        const panel = utility.querySelector('.app-shell-utility__surface');
        if (panel) dismissOnFocusLeave(utility, panel, () => { utility.open = false; });
        utility.addEventListener('keydown', (event) => {
            if (event.defaultPrevented || event.key !== 'Escape' || !utility.open) return;
            event.preventDefault();
            event.stopPropagation();
            utility.open = false;
            utility.querySelector('summary').focus();
        });
    }
}
