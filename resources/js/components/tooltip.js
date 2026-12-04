function enhanceTooltip(root) {
    const trigger = root.querySelector('[data-tooltip-trigger]');
    const bubble = root.querySelector('[data-tooltip-bubble]');
    if (!trigger || !bubble) return;

    let hoveringTrigger = false;
    let hoveringBubble = false;
    let lastPointerWasTouch = false;
    let pinned = false;
    let timer;

    function place() {
        if (bubble.hidden) return;
        const anchor = trigger.getBoundingClientRect();
        const box = bubble.getBoundingClientRect();
        const margin = 8;
        const gap = 5;
        const width = document.documentElement.clientWidth;
        const height = document.documentElement.clientHeight;
        const left = Math.min(Math.max(margin, anchor.left + (anchor.width - box.width) / 2), Math.max(margin, width - box.width - margin));
        const above = anchor.top - box.height - gap;
        const below = anchor.bottom + gap;
        const top = above >= margin ? above : Math.max(margin, Math.min(below, height - box.height - margin));
        bubble.dataset.placement = above >= margin ? 'above' : 'below';
        bubble.style.left = `${left}px`;
        bubble.style.top = `${top}px`;
    }

    function close() {
        clearTimeout(timer);
        pinned = false;
        hoveringBubble = false;
        bubble.hidden = true;
        window.removeEventListener('resize', place);
        window.removeEventListener('scroll', place, true);
    }

    function open() {
        clearTimeout(timer);
        if (!bubble.hidden) return;
        (trigger.closest('dialog[open]') || document.body).append(bubble);
        bubble.hidden = false;
        place();
        window.addEventListener('resize', place, { passive: true });
        window.addEventListener('scroll', place, { capture: true, passive: true });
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
