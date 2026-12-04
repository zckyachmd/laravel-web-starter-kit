import { trackPanel } from './anchored-panel.js';

const enhancedMenus = new WeakMap();

export function openActionMenu(menu) {
    menu.open = true;
    enhancedMenus.get(menu)?.();
}

function enhance(menu) {
    const trigger = menu.querySelector('summary');
    const panel = menu.querySelector('.ds-action-menu__items');
    if (!trigger || !panel) return;

    let stopTracking;

    function close(restoreFocus = false) {
        stopTracking?.();
        stopTracking = undefined;
        menu.open = false;
        if (panel.hasAttribute('popover') && panel.matches(':popover-open')) panel.hidePopover();
        if (restoreFocus) trigger.focus({ preventScroll: true });
    }

    menu.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.key !== 'Escape' || !menu.open) return;
        event.preventDefault();
        close(true);
    });
    if (typeof panel.showPopover !== 'function') return;

    panel.setAttribute('popover', 'manual');

    const sync = () => {
        if (!menu.open) {
            if (panel.matches(':popover-open')) panel.hidePopover();
            stopTracking?.();
            stopTracking = undefined;
            return;
        }
        if (!panel.matches(':popover-open')) panel.showPopover();
        stopTracking ??= trackPanel(trigger, panel, {
            align: 'end',
            gap: 4,
            onAnchorHidden: () => close(panel.contains(document.activeElement)),
        });
    };
    enhancedMenus.set(menu, sync);
    menu.addEventListener('toggle', sync);
    document.addEventListener('pointerdown', (event) => {
        if (menu.open && !menu.contains(event.target)) close();
    });
    menu.addEventListener('focusout', (event) => {
        if (menu.open && event.relatedTarget && !menu.contains(event.relatedTarget)) close();
    });
    sync();
}

export function init() {
    document.querySelectorAll('[data-listing-menu]').forEach(enhance);
}
