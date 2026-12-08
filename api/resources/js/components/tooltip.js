import { observePanel } from './anchored-panel.js';

function enhanceTooltip(root) {
    const trigger = root.querySelector('[data-tooltip-trigger]');
    const bubble = root.querySelector('[data-tooltip-bubble]');
    if (!trigger || !bubble) return;

    let hoveringTrigger = false;
    let hoveringBubble = false;
    let lastPointerWasTouch = false;
    let pinned = false;
    let timer;
    let stopTracking;

    function place() {
        if (bubble.hidden) return;
        const anchor = trigger.getBoundingClientRect();
        const box = bubble.getBoundingClientRect();
        const margin = 8;
        const gap = 5;
        const viewport = window.visualViewport;
        const leftEdge = viewport?.offsetLeft ?? 0;
        const topEdge = viewport?.offsetTop ?? 0;
        const rightEdge = leftEdge + (viewport?.width ?? document.documentElement.clientWidth);
        const bottomEdge = topEdge + (viewport?.height ?? document.documentElement.clientHeight);
        const positions = {
            top: [anchor.left + (anchor.width - box.width) / 2, anchor.top - box.height - gap],
            bottom: [anchor.left + (anchor.width - box.width) / 2, anchor.bottom + gap],
            left: [anchor.left - box.width - gap, anchor.top + (anchor.height - box.height) / 2],
            right: [anchor.right + gap, anchor.top + (anchor.height - box.height) / 2],
        };
        const opposite = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };
        let side = root.dataset.tooltipSide;
        const fits = {
            top: positions.top[1] >= topEdge + margin,
            bottom: positions.bottom[1] + box.height <= bottomEdge - margin,
            left: positions.left[0] >= leftEdge + margin,
            right: positions.right[0] + box.width <= rightEdge - margin,
        };
        if (!fits[side]) side = fits[opposite[side]] ? opposite[side] : (fits.top ? 'top' : 'bottom');
        const [left, top] = positions[side];
        bubble.dataset.placement = side;
        bubble.style.left = `${Math.min(Math.max(leftEdge + margin, left), Math.max(leftEdge + margin, rightEdge - box.width - margin))}px`;
        bubble.style.top = `${Math.min(Math.max(topEdge + margin, top), Math.max(topEdge + margin, bottomEdge - box.height - margin))}px`;
    }

    function close() {
        clearTimeout(timer);
        pinned = false;
        hoveringBubble = false;
        bubble.hidden = true;
        stopTracking?.();
    }

    function open() {
        clearTimeout(timer);
        if (!bubble.hidden) return;
        (trigger.closest('dialog[open], [popover]') || document.body).append(bubble);
        bubble.hidden = false;
        stopTracking = observePanel(trigger, bubble, place, close);
    }

    function scheduleClose() {
        clearTimeout(timer);
        timer = window.setTimeout(() => {
            if (!hoveringTrigger && !hoveringBubble && !pinned
                && (document.activeElement !== trigger || lastPointerWasTouch)) close();
        }, 130);
    }

    trigger.addEventListener('pointerdown', (event) => {
        lastPointerWasTouch = event.pointerType === 'touch' || event.pointerType === 'pen';
    });
    trigger.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'mouse') return;
        hoveringTrigger = true;
        lastPointerWasTouch = false;
        clearTimeout(timer);
        timer = window.setTimeout(open, 130);
    });
    trigger.addEventListener('pointerleave', () => { hoveringTrigger = false; scheduleClose(); });
    trigger.addEventListener('focus', () => { if (!lastPointerWasTouch) open(); });
    trigger.addEventListener('blur', scheduleClose);
    trigger.addEventListener('click', () => {
        if (!lastPointerWasTouch) return;
        if (pinned) close();
        else { pinned = true; open(); }
    });
    bubble.addEventListener('pointerenter', () => { hoveringBubble = true; clearTimeout(timer); });
    bubble.addEventListener('pointerleave', () => { hoveringBubble = false; scheduleClose(); });
    document.addEventListener('pointerdown', (event) => {
        if (!root.contains(event.target) && !bubble.contains(event.target)) close();
    }, { capture: true, passive: true });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !bubble.hidden) {
            event.preventDefault();
            close();
        }
    }, true);
}

export function init() {
    document.querySelectorAll('[data-ui-tooltip]').forEach(enhanceTooltip);
}
