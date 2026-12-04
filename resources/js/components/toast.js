const states = new WeakMap();
const notices = new Set();
const preferences = new Map();
const announcementRegions = new Map();
const announcementQueues = new Map();
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const maxVisible = 3;
let resizeFrame;
let bump = 0;

function positionOf(toast) {
    const rtl = getComputedStyle(toast).direction === 'rtl';
    const logical = toast.dataset.toastPosition || 'bottom-end';
    const [edge, side] = logical.split('-');
    const physical = side === 'start' ? (rtl ? 'right' : 'left')
        : side === 'end' ? (rtl ? 'left' : 'right') : side;
    return { edge, physical, rtl, logical: edge + (physical === (rtl ? 'left' : 'right') ? '-end' : '-start') };
}

function scheduleLayout() {
    cancelAnimationFrame(resizeFrame);
    resizeFrame = requestAnimationFrame(layout);
}

const observer = typeof ResizeObserver === 'function' ? new ResizeObserver(scheduleLayout) : null;

function layout() {
    const groups = new Map();
    const viewport = window.visualViewport;
    const viewportHeight = viewport?.height ?? window.innerHeight;
    const viewportWidth = viewport?.width ?? window.innerWidth;
    const viewportTop = viewport?.offsetTop ?? 0;
    const viewportLeft = viewport?.offsetLeft ?? 0;
    const viewportBottom = Math.max(0, window.innerHeight - viewportTop - viewportHeight);
    const viewportRight = Math.max(0, window.innerWidth - viewportLeft - viewportWidth);
    const rootFont = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
    const narrow = viewportWidth < rootFont * 51;
    for (const toast of notices) {
        const state = states.get(toast);
        if (!toast.isConnected || toast.hidden) {
            pause(state);
            notices.delete(toast);
            observer?.unobserve(toast);
            continue;
        }
        const position = positionOf(toast);
        const column = narrow ? 'shared' : position.physical;
        const key = position.edge + ':' + column;
        let group = groups.get(key);
        if (!group) {
            group = { edge: position.edge, column, entries: [] };
            groups.set(key, group);
        }
        state.lane = key;
        group.entries.push({ toast, state, position });
    }
    for (const key of preferences.keys()) if (!groups.has(key)) preferences.delete(key);

    for (const [key, group] of groups) {
        const entries = group.entries.sort((a, b) => b.state.order - a.state.order);
        const active = document.activeElement;
        const focused = entries.find(entry => entry.toast.contains(active));
        const current = preferences.get(key) || { override: null, touchOpen: false, expanded: false, deferred: null };
        preferences.set(key, current);
        const hovered = entries.some(({ toast, state }) => state.hover || (!state.gestureTouch && toast.matches(':hover')));
        if (!focused && !hovered && !current.touchOpen) current.override = null;
        const focusedIndex = entries.indexOf(focused);
        // Keep an operated notice visible even while the rest of the stack collapses.
        const autoOpen = Boolean((focused && !focused.state.gestureTouch) || hovered);
        const expanded = entries.length > 1 && (focusedIndex > 0 || (current.override ?? autoOpen));
        const blocked = document.hidden || Boolean(focused || hovered || current.touchOpen);
        const opposite = (group.edge === 'top' ? 'bottom' : 'top') + ':' + group.column;
        const hasOpposite = groups.has(opposite);
        const margin = rootFont;
        const gap = rootFont * 0.5;
        const available = Math.max(1, viewportHeight - margin * 2);
        const budget = Math.max(1, (available - (hasOpposite ? gap : 0)) / (hasOpposite ? 2 : 1));
        // Promote an operated notice only when it would otherwise be covered by the queue limit.
        const focusedFits = focusedIndex >= 0 && focusedIndex < maxVisible
            && entries.slice(0, focusedIndex + 1).reduce((height, { toast }) => height + toast.offsetHeight + gap, -gap) <= budget;
        const ordered = focused && !focusedFits ? [focused, ...entries.filter(entry => entry !== focused)] : entries;
        const frontPosition = ordered[0].position;
        let extent = 0;
        let shown = 0;
        let deckHeight = 0;
        current.expanded = expanded;
        current.deferred = null;

        for (const { toast, state, position } of ordered) {
            const pinnedTo = narrow && position.physical !== frontPosition.physical
                ? group.edge + (position.rtl
                    ? (frontPosition.physical === 'left' ? '-end' : '-start')
                    : (frontPosition.physical === 'left' ? '-start' : '-end'))
                : position.logical;
            toast.dataset.toastLane = pinnedTo;
            toast.style.setProperty('--toast-viewport-width', viewportWidth + 'px');
            toast.style.setProperty('--toast-viewport-top', viewportTop + 'px');
            toast.style.setProperty('--toast-viewport-bottom', viewportBottom + 'px');
            toast.style.setProperty('--toast-viewport-start', (position.rtl ? viewportRight : viewportLeft) + 'px');
            toast.style.setProperty('--toast-viewport-end', (position.rtl ? viewportLeft : viewportRight) + 'px');
            // Leave a little room for two visible edges when collapsed.
            const visibleEdges = entries.length > 1 && !expanded ? gap * Math.min(2, entries.length - 1) : 0;
            const maxHeight = !expanded && shown > 0 ? Math.min(deckHeight, budget - visibleEdges) : budget - visibleEdges;
            toast.style.setProperty('--toast-max-height', Math.max(1, maxHeight) + 'px');
            const height = toast.offsetHeight;
            if (shown === 0) deckHeight = height;
            const offset = expanded ? extent : shown * gap;
            const fits = shown === 0 || (expanded ? offset + height <= budget + 1 : offset + Math.min(height, gap) <= budget);
            const visible = shown < maxVisible && fits;
            const front = shown === 0;
            const layer = !visible ? 'queued' : front ? 'front' : expanded ? 'expanded' : 'peek';
            const interactive = layer === 'front' || layer === 'expanded';
            if (!visible && !current.deferred) current.deferred = toast;
            toast.dataset.toastLayer = layer;
            toast.toggleAttribute('data-toast-expanded', expanded);
            toast.style.setProperty('--toast-offset', offset + 'px');
            toast.style.setProperty('--toast-scale', visible && !expanded ? String(1 - shown * 0.035) : '1');
            toast.style.setProperty('--toast-depth', visible ? String(maxVisible - shown) : '0');
            toast.inert = !interactive;

            const controls = toast.querySelector('[data-toast-stack-controls]');
            if (controls) {
                controls.hidden = !(visible && front && entries.length > 1) && !controls.contains(active);
                const toggle = controls.querySelector('[data-toast-stack-toggle]');
                if (toggle) toggle.setAttribute('aria-expanded', String(expanded));
                const count = controls.querySelector('[data-toast-stack-count]');
                if (count) count.textContent = String(entries.length);
            }

            state.canRun = interactive && !blocked;
            if (state.canRun) resume(toast, state);
            else pause(state);
            if (interactive && state.pendingAnnouncement) {
                state.pendingAnnouncement = false;
                announce(toast);
            }
            if (visible) {
                extent += height + gap;
                shown++;
            }
        }
        for (const { toast } of ordered) {
            const next = toast.querySelector('[data-toast-stack-next]');
            if (next) next.hidden = !(toast === ordered[0].toast && expanded && current.deferred) && next !== active;
        }
    }
}

function announce(toast) {
    const message = toast.querySelector('[data-toast-message]');
    if (!message) return;
    const role = message.getAttribute('role') || message.dataset.toastRole || 'status';
    const text = [...message.children].map(el => el.textContent.trim()).filter(Boolean).join('. ');
    if (!text) return;
    message.dataset.toastRole = role;
    message.removeAttribute('role');

    let region = announcementRegions.get(role);
    if (!region) {
        region = document.createElement('div');
        region.className = 'sr-only';
        region.setAttribute('role', role);
        region.setAttribute('aria-atomic', 'true');
        document.body.append(region);
        announcementRegions.set(role, region);
    }

    let queue = announcementQueues.get(role);
    if (!queue) {
        queue = { pending: [], running: false };
        announcementQueues.set(role, queue);
    }
    queue.pending.push(text);
    if (queue.running) return;
    queue.running = true;
    const next = () => {
        region.textContent = '';
        const value = queue.pending.shift();
        if (value === undefined) {
            queue.running = false;
            return;
        }
        setTimeout(() => {
            region.textContent = value;
            setTimeout(next, 300);
        }, 30);
    };
    next();
}

function focusTarget(toast, state) {
    const id = toast.dataset.toastReturn;
    const target = (id && document.getElementById(id)) || state.returnFocus;
    if (!(target instanceof HTMLElement) || !target.isConnected || toast.contains(target) || target.matches(':disabled') || target.closest('[hidden], [inert]')) return;
    const needsTemporaryTabindex = target.tabIndex < 0 && !target.hasAttribute('tabindex');
    if (needsTemporaryTabindex) {
        target.tabIndex = -1;
        target.addEventListener('blur', () => target.removeAttribute('tabindex'), { once: true });
    }
    target.focus({ preventScroll: true });
}

function positionProgress(state, play = false) {
    const fill = state.fill;
    if (!fill || !state.duration) return;
    const fraction = Math.min(1, Math.max(0, state.remaining / state.duration));
    fill.style.transform = 'scaleX(' + fraction + ')';
    state.progress?.cancel();
    state.progress = null;
    if (play && state.remaining > 0 && typeof fill.animate === 'function') {
        state.progress = fill.animate(
            [{ transform: 'scaleX(' + fraction + ')' }, { transform: 'scaleX(0)' }],
            { duration: state.remaining, fill: 'forwards', easing: reducedMotion.matches ? 'steps(8, end)' : 'linear' },
        );
    }
}

function pause(state) {
    if (state.timer === null) return;
    clearTimeout(state.timer);
    state.timer = null;
    state.remaining = Math.max(0, state.remaining - (performance.now() - state.started));
    positionProgress(state);
}

function resume(toast, state) {
    if (!state.duration || state.done || state.timer !== null || toast.hidden || !state.canRun || document.hidden) return;
    state.started = performance.now();
    state.timer = setTimeout(() => {
        state.timer = null;
        state.remaining = 0;
        state.done = true;
        positionProgress(state);
        dismissToast(toast, 'timeout');
    }, state.remaining);
    positionProgress(state, true);
}

export function dismissToast(toast, reason = 'manual') {
    const state = states.get(toast);
    if (!state || toast.hidden || state.closing) return;
    if (!toast.dispatchEvent(new CustomEvent('ui:toast-before-dismiss', { bubbles: true, cancelable: true, detail: { reason } }))) return;
    pause(state);
    clearTimeout(state.unhover);
    state.closing = true;
    if (toast.contains(document.activeElement)) focusTarget(toast, state);
    toast.inert = true;
    notices.delete(toast);
    observer?.unobserve(toast);
    scheduleLayout();

    const finish = () => {
        if (!state.closing) return;
        clearTimeout(state.closeTimer);
        state.closeTimer = null;
        state.closing = false;
        toast.hidden = true;
        delete toast.dataset.toastLeaving;
        toast.dispatchEvent(new CustomEvent('ui:toast-dismiss', { bubbles: true, detail: { reason } }));
    };
    if (reducedMotion.matches || toast.dataset.toastLayer === 'queued') {
        finish();
        return;
    }
    toast.dataset.toastLeaving = '';
    toast.addEventListener('animationend', event => {
        if (event.target === toast && event.animationName === 'ui-toast-exit') finish();
    }, { signal: state.exitEvents.signal });
    state.closeTimer = setTimeout(finish, 240);
}

export function showToast(toast, opener, { announceMessage = true } = {}) {
    if (!(toast instanceof HTMLElement) || !toast.matches('[data-ui-toast]')) return;
    const state = enhance(toast);
    const previous = opener instanceof HTMLElement ? opener : document.activeElement;
    if (previous instanceof HTMLElement && previous !== document.body && !toast.contains(previous)) state.returnFocus = previous;
    clearTimeout(state.closeTimer);
    state.exitEvents.abort();
    state.exitEvents = new AbortController();
    state.closing = false;
    state.done = false;
    state.hover = false;
    state.gestureTouch = false;
    state.pendingAnnouncement = announceMessage;
    state.order = ++bump;
    pause(state);
    state.remaining = state.duration;
    delete toast.dataset.toastLeaving;
    toast.hidden = false;
    toast.dataset.uiToastEnhanced = '';
    const progress = toast.querySelector('[data-toast-progress]');
    if (progress) progress.hidden = false;
    positionProgress(state);
    notices.add(toast);
    observer?.observe(toast);
    layout();
}

function enhance(toast) {
    let state = states.get(toast);
    if (state) return state;
    const duration = Number(toast.dataset.toastDuration);
    const isListingNotice = Boolean(toast.closest('[data-listing-preview]'));
    state = {
        duration: Number.isFinite(duration) && duration > 0 ? Math.min(60000, Math.max(5000, duration)) : 0,
        remaining: 0, timer: null, started: 0, closeTimer: null, exitEvents: new AbortController(),
        closing: false, hover: false, gestureTouch: false, unhover: null, canRun: false,
        returnFocus: isListingNotice ? document.getElementById('listing-results') : null,
        fill: toast.querySelector('[data-toast-progress-fill]'),
    };
    states.set(toast, state);

    const close = toast.querySelector('[data-ui-toast-close]');
    const toggle = toast.querySelector('[data-toast-stack-toggle]');
    const next = toast.querySelector('[data-toast-stack-next]');
    if (close) {
        close.hidden = false;
        close.addEventListener('click', () => dismissToast(toast, 'button'));
    }
    toggle?.addEventListener('click', (event) => {
        const lane = preferences.get(state.lane);
        if (!lane) return;
        if (event.detail === 0) state.gestureTouch = false;
        lane.override = !lane.expanded;
        lane.touchOpen = lane.override && state.gestureTouch;
        layout();
    });
    next?.addEventListener('click', () => {
        const target = preferences.get(state.lane)?.deferred;
        if (!target) return;
        const nextControl = target.querySelector('[data-toast-stack-toggle]');
        const targetState = states.get(target);
        let oldest = state.order;
        for (const node of notices) oldest = Math.min(oldest, states.get(node).order);
        state.order = oldest - 1;
        targetState.order = ++bump;
        // This is a user-requested move between notices, not an automatic focus grab.
        next.blur();
        layout();
        nextControl?.focus({ preventScroll: true });
    });
    toast.addEventListener('pointerdown', event => {
        if (event.pointerType === 'touch') {
            state.gestureTouch = true;
            state.hover = false;
        }
    });
    toast.addEventListener('pointerenter', event => {
        if (event.pointerType === 'touch') return;
        state.gestureTouch = false;
        clearTimeout(state.unhover);
        state.hover = true;
        layout();
    });
    toast.addEventListener('pointerleave', () => {
        clearTimeout(state.unhover);
        state.unhover = setTimeout(() => {
            state.hover = false;
            layout();
        }, 120);
    });
    toast.addEventListener('focusin', event => {
        const previous = event.relatedTarget;
        if (previous instanceof HTMLElement && !toast.contains(previous) && !toast.dataset.toastReturn && !isListingNotice) state.returnFocus = previous;
        layout();
    });
    toast.addEventListener('focusout', scheduleLayout);
    toast.addEventListener('keydown', event => {
        if (event.defaultPrevented || event.key !== 'Escape' || !close) return;
        event.preventDefault();
        event.stopPropagation();
        dismissToast(toast, 'escape');
    });
    toast.addEventListener('click', event => {
        const action = event.target instanceof Element ? event.target.closest('[data-toast-action]') : null;
        if (!action || !toast.contains(action) || event.defaultPrevented) return;
        const accepted = toast.dispatchEvent(new CustomEvent('ui:toast-action', { bubbles: true, cancelable: true, detail: { action } }));
        if (!accepted) {
            event.preventDefault();
            return;
        }
        if (action.hasAttribute('data-toast-dismiss-on-action')) queueMicrotask(() => dismissToast(toast, 'action'));
    });
    toast.addEventListener('ui:toast-show', event => {
        if (event.target === toast) showToast(toast, event.detail?.opener);
    });
    return state;
}

function releaseTouchStack(event) {
    let changed = false;
    for (const [key, lane] of preferences) {
        if (!lane.touchOpen || [...notices].some(toast => states.get(toast).lane === key && toast.contains(event.target))) continue;
        lane.touchOpen = false;
        lane.override = false;
        changed = true;
    }
    if (changed) scheduleLayout();
}

let activated = false;

export function init() {
    if (!activated) {
        activated = true;
        window.addEventListener('resize', scheduleLayout, { passive: true });
        window.visualViewport?.addEventListener('resize', scheduleLayout, { passive: true });
        window.visualViewport?.addEventListener('scroll', scheduleLayout, { passive: true });
        document.addEventListener('visibilitychange', layout);
        document.addEventListener('pointerdown', releaseTouchStack, { capture: true, passive: true });
        document.addEventListener('focusin', releaseTouchStack);
        reducedMotion.addEventListener('change', () => {
            for (const toast of notices) pause(states.get(toast));
            layout();
        });
    }
    for (const toast of document.querySelectorAll('[data-ui-toast]')) {
        enhance(toast);
        if (!toast.hidden && !notices.has(toast)) showToast(toast, null, { announceMessage: false });
    }
}
