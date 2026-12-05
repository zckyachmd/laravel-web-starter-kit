export function positionPanel(trigger, panel, { centeredFallback = false, overlapWhenCramped = false, allowBoundaryOverlapWhenCramped = false, minimumRoom = 240, align = 'start', matchWidth = false, maxHeight = Infinity, gap = 6, contentHeight } = {}) {
    const viewport = window.visualViewport;
    const margin = 8;
    const viewportLeft = viewport?.offsetLeft ?? 0;
    const viewportOriginTop = viewport?.offsetTop ?? 0;
    const viewportRight = viewportLeft + (viewport?.width ?? document.documentElement.clientWidth);
    const viewportBottom = viewportOriginTop + (viewport?.height ?? document.documentElement.clientHeight);
    // Page popups can overlap nearby content, but must leave an opted-in sticky toolbar usable.
    const boundary = trigger.ownerDocument.querySelector('[data-overlay-top-boundary]');
    const boundaryBottom = boundary && !boundary.contains(trigger) ? boundary.getBoundingClientRect().bottom : viewportOriginTop;
    const viewportTop = Math.max(viewportOriginTop, Math.min(boundaryBottom, viewportBottom - margin * 2));
    const anchor = trigger.getBoundingClientRect();
    const below = viewportBottom - margin - anchor.bottom - gap;
    const above = anchor.top - gap - viewportTop - margin;
    const width = Math.max(1, viewportRight - viewportLeft - margin * 2);
    panel.style.maxInlineSize = width + 'px';
    if (matchWidth) panel.style.inlineSize = Math.min(anchor.width, width) + 'px';
    const height = Math.min(maxHeight, contentHeight?.() ?? Math.max(panel.offsetHeight, panel.scrollHeight + panel.offsetHeight - panel.clientHeight));
    const opensBelow = below >= height || below >= above;
    const available = opensBelow ? below : above;

    const requiredRoom = typeof minimumRoom === 'function' ? minimumRoom() : minimumRoom;
    const minimum = Math.min(height, requiredRoom);
    const cramped = available < minimum;
    if (centeredFallback && cramped) {
        for (const property of ['inset', 'margin', 'max-block-size', 'max-inline-size']) {
            panel.style.removeProperty(property);
        }
        delete panel.dataset.anchored;
        return;
    }

    // A non-modal, horizontally anchored panel can use the visible area when one
    // side cannot fit its footer and a useful scroll region (for example at text zoom).
    const protectedRoom = viewportBottom - viewportTop - margin * 2;
    const useViewport = cramped && overlapWhenCramped && allowBoundaryOverlapWhenCramped && protectedRoom < minimum;
    const placementTop = useViewport ? viewportOriginTop : viewportTop;
    const room = cramped && overlapWhenCramped ? viewportBottom - placementTop - margin * 2 : available;
    panel.style.maxBlockSize = Math.max(1, Math.min(maxHeight, room)) + 'px';
    const isRtl = getComputedStyle(trigger).direction === 'rtl';
    const alignRight = align === (isRtl ? 'start' : 'end');
    const leading = alignRight ? anchor.right - panel.offsetWidth : anchor.left;
    const left = Math.max(viewportLeft + margin, Math.min(leading, viewportRight - panel.offsetWidth - margin));
    const preferredTop = opensBelow ? anchor.bottom + gap : anchor.top - panel.offsetHeight - gap;
    const top = Math.max(placementTop + margin, Math.min(preferredTop, viewportBottom - panel.offsetHeight - margin));
    panel.style.inset = top + 'px auto auto ' + left + 'px';
    panel.style.margin = '0';
    panel.dataset.anchored = '';
    panel.dataset.placement = opensBelow ? 'bottom' : 'top';
    return panel.dataset.placement;
}

export function observePanel(trigger, panel, place, onAnchorHidden) {
    const viewport = window.visualViewport;
    let frame;
    const update = () => {
        if (frame) return;
        frame = requestAnimationFrame(() => {
            frame = undefined;
            place();
        });
    };
    const observer = new ResizeObserver(update);
    observer.observe(trigger);
    observer.observe(panel);
    window.addEventListener('scroll', update, { capture: true, passive: true });
    window.addEventListener('resize', update);
    viewport?.addEventListener('resize', update);
    viewport?.addEventListener('scroll', update);
    const visibility = onAnchorHidden ? new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting) onAnchorHidden();
    }) : null;
    visibility?.observe(trigger);
    place();

    return () => {
        cancelAnimationFrame(frame);
        observer.disconnect();
        visibility?.disconnect();
        window.removeEventListener('scroll', update, true);
        window.removeEventListener('resize', update);
        viewport?.removeEventListener('resize', update);
        viewport?.removeEventListener('scroll', update);
    };
}

export function trackPanel(trigger, panel, options = {}) {
    return observePanel(trigger, panel, () => positionPanel(trigger, panel, options), options.onAnchorHidden);
}

// Pointer clicks inside a popup can move focus to its scroll container in
// WebKit before click dispatch. Only dismiss on an actual focus departure.
export function dismissOnFocusLeave(owner, panel, dismiss) {
    const inside = new Set();
    function guardPress(start, end, cancel) {
        panel.addEventListener(start, () => {
            if (inside.has(start)) return;
            inside.add(start);
            const finish = () => {
                inside.delete(start);
                window.removeEventListener(end, finish, true);
                if (cancel) window.removeEventListener(cancel, finish, true);
            };
            window.addEventListener(end, finish, true);
            if (cancel) window.addEventListener(cancel, finish, true);
        }, true);
    }
    guardPress('pointerdown', 'pointerup', 'pointercancel');
    // A WebKit tap sends a compatibility mouse press after pointerup.
    guardPress('mousedown', 'mouseup');
    owner.addEventListener('focusout', (event) => {
        if (inside.size === 0 && event.relatedTarget && !owner.contains(event.relatedTarget)) dismiss();
    });
}
