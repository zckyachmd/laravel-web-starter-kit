const enhancedMenus = new WeakMap();

export function openActionMenu(menu) {
    menu.open = true;
    enhancedMenus.get(menu)?.();
}

function enhance(menu) {
    const trigger = menu.querySelector('summary');
    const panel = menu.querySelector('.ds-action-menu__items');
    if (!trigger || !panel) return;

    function close(restoreFocus = false) {
        menu.open = false;
        if (panel.hasAttribute('popover') && panel.matches(':popover-open')) panel.hidePopover();
        if (restoreFocus) trigger.focus();
    }

    menu.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.key !== 'Escape' || !menu.open) return;
        event.preventDefault();
        close(true);
    });
    if (typeof panel.showPopover !== 'function') return;

    panel.setAttribute('popover', 'manual');

    function position() {
        const anchor = trigger.getBoundingClientRect();
        const width = panel.offsetWidth;
        const height = panel.offsetHeight;
        const gutter = 8;
        const gap = 4;
        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = document.documentElement.clientHeight;
        const isRtl = getComputedStyle(trigger).direction === 'rtl';
        const left = isRtl ? anchor.left : anchor.right - width;
        const top = anchor.bottom + gap + height <= viewportHeight - gutter
            || viewportHeight - anchor.bottom >= anchor.top ? anchor.bottom + gap : anchor.top - gap - height;
        panel.style.left = Math.max(gutter, Math.min(left, viewportWidth - gutter - width)) + 'px';
        panel.style.top = Math.max(gutter, Math.min(top, viewportHeight - gutter - height)) + 'px';
    }

    const sync = () => {
        if (!menu.open) {
            if (panel.matches(':popover-open')) panel.hidePopover();
            return;
        }
        if (!panel.matches(':popover-open')) panel.showPopover();
        position();
    };
    enhancedMenus.set(menu, sync);
    menu.addEventListener('toggle', sync);
    document.addEventListener('pointerdown', (event) => {
        if (menu.open && !menu.contains(event.target)) close();
    });
    menu.addEventListener('focusout', (event) => {
        if (menu.open && event.relatedTarget && !menu.contains(event.relatedTarget)) close();
    });
    const reposition = () => {
        if (!panel.matches(':popover-open')) return;
        const anchor = trigger.getBoundingClientRect();
        const viewport = trigger.closest('.ds-table-region')?.getBoundingClientRect();
        if (viewport && (anchor.right <= viewport.left || anchor.left >= viewport.right
            || anchor.bottom <= 0 || anchor.top >= document.documentElement.clientHeight)) {
            close(panel.contains(document.activeElement));
            return;
        }
        position();
    };
    window.addEventListener('resize', reposition);
    window.addEventListener('scroll', reposition, { capture: true, passive: true });
    sync();
}

export function init() {
    document.querySelectorAll('[data-listing-menu]').forEach(enhance);
}
