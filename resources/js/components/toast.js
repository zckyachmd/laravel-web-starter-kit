const states = new WeakMap();
const lanes = new Set();
const announcementRegions = new Map();
const announcementQueues = new Map();
let resizeFrame;

function positionOf(toast) {
    const position = toast.dataset.toastPosition;
    const rtl = getComputedStyle(toast).direction === 'rtl';
    return position.replace(/-left$/, rtl ? '-end' : '-start').replace(/-right$/, rtl ? '-start' : '-end');
}

function layout() {
    const heights = new Map();
    for (const toast of lanes) {
        if (!toast.isConnected || toast.hidden) {
            lanes.delete(toast);
            continue;
        }
        const position = positionOf(toast);
        const direction = getComputedStyle(toast).direction;
        const key = position + ':' + direction;
        const offset = heights.get(key) ?? 0;
        toast.dataset.toastLane = position;
        toast.style.setProperty('--toast-offset', offset + 'px');
        const gap = parseFloat(getComputedStyle(toast).getPropertyValue('--space-action')) || 0.5;
        const rootFont = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
        heights.set(key, offset + toast.getBoundingClientRect().height + gap * rootFont);
    }
}

function scheduleLayout() {
    cancelAnimationFrame(resizeFrame);
    resizeFrame = requestAnimationFrame(layout);
}

const observer = typeof ResizeObserver === 'function' ? new ResizeObserver(scheduleLayout) : null;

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

function pause(state) {
    if (state.timer === null) return;
    clearTimeout(state.timer);
    state.timer = null;
    state.remaining = Math.max(0, state.remaining - (performance.now() - state.started));
}

function resume(toast, state) {
    if (!state.duration || state.timer !== null || toast.hidden || document.hidden || toast.matches(':hover, :focus-within')) return;
    state.started = performance.now();
    state.timer = setTimeout(() => {
        state.timer = null;
        dismissToast(toast, 'timeout');
    }, state.remaining);
}

export function dismissToast(toast, reason = 'manual') {
    const state = states.get(toast);
    if (!state || toast.hidden) return;
    if (!toast.dispatchEvent(new CustomEvent('ui:toast-before-dismiss', { bubbles: true, cancelable: true, detail: { reason } }))) return;
    pause(state);
    if (toast.contains(document.activeElement)) focusTarget(toast, state);
    toast.hidden = true;
    lanes.delete(toast);
    observer?.unobserve(toast);
    scheduleLayout();
    toast.dispatchEvent(new CustomEvent('ui:toast-dismiss', { bubbles: true, detail: { reason } }));
}

export function showToast(toast, opener, { announceMessage = true } = {}) {
    if (!(toast instanceof HTMLElement) || !toast.matches('[data-ui-toast]')) return;
    const state = enhance(toast);
    const previous = opener instanceof HTMLElement ? opener : document.activeElement;
    if (previous instanceof HTMLElement && previous !== document.body && !toast.contains(previous)) state.returnFocus = previous;
    pause(state);
    state.remaining = state.duration;
    toast.hidden = false;
    toast.dataset.uiToastEnhanced = '';
    lanes.add(toast);
    observer?.observe(toast);
    layout();
    if (announceMessage) announce(toast);
    resume(toast, state);
}

function enhance(toast) {
    let state = states.get(toast);
    if (state) return state;
    const duration = Number(toast.dataset.toastDuration);
    const isListingNotice = Boolean(toast.closest('[data-listing-preview]'));
    state = { duration: Number.isFinite(duration) && duration > 0 ? Math.min(60000, Math.max(5000, duration)) : 0, remaining: 0, timer: null, started: 0, returnFocus: isListingNotice ? document.getElementById('listing-results') : null };
    states.set(toast, state);

    const close = toast.querySelector('[data-ui-toast-close]');
    if (close) {
        close.hidden = false;
        close.addEventListener('click', () => dismissToast(toast, 'button'));
    }
    toast.addEventListener('pointerenter', () => pause(state));
    toast.addEventListener('pointerleave', () => resume(toast, state));
    toast.addEventListener('focusin', event => {
        const previous = event.relatedTarget;
        if (previous instanceof HTMLElement && !toast.contains(previous) && !toast.dataset.toastReturn && !isListingNotice) state.returnFocus = previous;
        pause(state);
    });
    toast.addEventListener('focusout', () => queueMicrotask(() => resume(toast, state)));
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

let activated = false;

export function init() {
    if (!activated) {
        activated = true;
        window.addEventListener('resize', scheduleLayout, { passive: true });
        document.addEventListener('visibilitychange', () => {
            for (const toast of lanes) {
                const state = states.get(toast);
                if (document.hidden) pause(state);
                else resume(toast, state);
            }
        });
    }
    for (const toast of document.querySelectorAll('[data-ui-toast]')) {
        enhance(toast);
        if (!toast.hidden && !lanes.has(toast)) showToast(toast, null, { announceMessage: false });
    }
}
