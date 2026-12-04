import { trackPanel } from './anchored-panel.js';

function enhanceColumnFilter(details) {
    const summary = details.querySelector('summary');
    const panel = details.querySelector('[data-column-filter-panel]');
    if (typeof panel.showPopover !== 'function') return;

    let stopTracking;
    panel.popover = 'auto';
    summary.addEventListener('click', (event) => {
        event.preventDefault();
        if (panel.matches(':popover-open')) {
            panel.hidePopover();
            return;
        }
        details.open = true;
        panel.showPopover();
        stopTracking?.();
        stopTracking = trackPanel(summary, panel, { onAnchorHidden: () => panel.hidePopover() });
        summary.focus({ preventScroll: true });
    });
    details.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !details.contains(event.relatedTarget) && panel.matches(':popover-open')) {
            panel.hidePopover();
        }
    });
    panel.addEventListener('toggle', (event) => {
        if (event.newState === 'closed') {
            stopTracking?.();
            if (panel.contains(document.activeElement)) summary.focus({ preventScroll: true });
            details.open = false;
        }
    });
}

export function init() {
    document.querySelectorAll('.ds-column-filter').forEach(enhanceColumnFilter);
}
