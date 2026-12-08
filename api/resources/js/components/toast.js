const states = new WeakMap();
const notices = new Set();
const preferences = new Map();
const decks = new Map();
const announcers = new WeakMap();
const modalLanes = new WeakMap();
let nextModalLane = 0;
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

function moveNode(parent, node, before = null) {
    if (!parent || node.parentNode === parent && node.nextSibling === before) return;
    if (typeof parent.moveBefore === 'function' && parent.isConnected && node.isConnected) parent.moveBefore(node, before);
    else parent.insertBefore(node, before);
}

function restoreToast(toast) {
    const anchor = states.get(toast)?.anchor;
    if (anchor?.parentNode && toast.previousSibling !== anchor) moveNode(anchor.parentNode, toast, anchor.nextSibling);
}

function removeDeck(key, { keepFocus = true } = {}) {
    const deck = decks.get(key);
    if (!deck) return;
    const active = document.activeElement;
    const containerFocused = active === deck;
    const restoreFocus = keepFocus && deck.contains(active);
    for (const toast of [...deck.children]) restoreToast(toast);
    deck.remove();
    decks.delete(key);
    if (!restoreFocus) return;
    const target = containerFocused ? preferences.get(key)?.front : active;
    if (target instanceof HTMLElement && target.isConnected && document.activeElement !== target) {
        target.focus({ preventScroll: true });
    }
}

function setViewportStyles(element, position, viewport, budget) {
    element.dataset.toastLane = position.logical;
    element.style.setProperty('--toast-viewport-width', viewport.width + 'px');
    element.style.setProperty('--toast-viewport-top', viewport.top + 'px');
    element.style.setProperty('--toast-viewport-bottom', viewport.bottom + 'px');
    element.style.setProperty('--toast-viewport-start', (position.rtl ? viewport.right : viewport.left) + 'px');
    element.style.setProperty('--toast-viewport-end', (position.rtl ? viewport.left : viewport.right) + 'px');
    element.style.setProperty('--toast-max-height', Math.max(1, budget) + 'px');
}

function commonHost(entries) {
    const anchors = entries.map(({ state }) => state.anchor);
    let root = anchors[0]?.parentElement;
    while (root && anchors.some(anchor => !root.contains(anchor))) root = root.parentElement;
    return root || document.body;
}

function expandDeck(key, position, entries, viewport, budget) {
    let deck = decks.get(key);
    if (!deck) {
        deck = document.createElement('div');
        deck.className = 'ui-toast-deck';
        deck.dataset.uiToastDeck = '';
        deck.tabIndex = 0;
        deck.setAttribute('role', 'region');
        deck.addEventListener('pointerleave', scheduleLayout);
        deck.addEventListener('focusout', scheduleLayout);
        deck.addEventListener('keydown', event => {
            if (event.defaultPrevented || event.key !== 'Escape') return;
            event.preventDefault();
            event.stopPropagation();
            collapseLane(key);
        });
        decks.set(key, deck);
    }
    const host = commonHost(entries);
    if (deck.parentNode !== host) host.append(deck);
    setViewportStyles(deck, position, viewport, budget);
    deck.setAttribute('aria-label', entries[0].toast.dataset.toastStackLabel);
    const active = document.activeElement;
    let before = deck.firstChild;
    for (const { toast } of entries) {
        if (before === toast) {
            before = before.nextSibling;
            continue;
        }
        moveNode(deck, toast, before);
    }
    if (active instanceof HTMLElement && deck.contains(active) && document.activeElement !== active) {
        active.focus({ preventScroll: true });
    }
    return deck;
}

function collapseLane(key) {
    const lane = preferences.get(key);
    if (!lane?.expanded) return;
    lane.override = false;
    lane.touchOpen = false;
    const deck = decks.get(key);
    if (deck?.contains(document.activeElement) && lane.front instanceof HTMLElement) {
        lane.front.tabIndex = 0;
        lane.front.focus({ preventScroll: true });
    }
    layout();
}

// Capture only when the layout mode changes; ordinary resizes never replay the animation.
function snapshotDeck(entries) {
    return new Map(entries.map(({ toast, state }) => {
        const layer = toast.dataset.toastLayer;
        const box = layer && layer !== 'queued' ? toast.getBoundingClientRect() : null;
        state.deckMotion?.cancel();
        delete toast.dataset.toastEntering;
        return [toast, box];
    }));
}

function animateDeck(entries, before, expanded, direction) {
    if (reducedMotion.matches) return;
    for (const [index, { toast, state }] of entries.entries()) {
        if (toast.dataset.toastLayer === 'queued' || typeof toast.animate !== 'function') continue;
        const oldBox = before.get(toast);
        const box = toast.getBoundingClientRect();
        if (!box.width || !box.height) continue;
        const dx = oldBox ? oldBox.left - box.left : 0;
        const dy = oldBox ? oldBox.top - box.top : -direction * 12;
        const ratio = oldBox ? oldBox.width / box.width : 0.985;
        if (Math.abs(dx) < 1 && Math.abs(dy) < 1 && Math.abs(ratio - 1) < 0.005) continue;
        const origin = direction === 1 ? 'left top' : 'left bottom';
        // Pin the animated overlay edge; scaling a bottom stack uses its previous bottom edge.
        const pinnedY = oldBox && direction === -1 ? oldBox.bottom - box.bottom : dy;
        state.deckMotion = toast.animate([
            { translate: dx + 'px ' + pinnedY + 'px', scale: ratio, opacity: oldBox ? 1 : 0, transformOrigin: origin },
            { translate: '0px 0px', scale: 1, opacity: 1, transformOrigin: origin },
        ], {
            duration: expanded ? 260 : 210,
            delay: expanded && !oldBox ? Math.min(index, 5) * 12 : 0,
            easing: expanded ? 'cubic-bezier(0.2, 0.8, 0.2, 1)' : 'cubic-bezier(0.3, 0.7, 0.3, 1)',
            fill: 'backwards',
        });
    }
}

function layout() {
    const groups = new Map();
    const view = window.visualViewport;
    const height = view?.height ?? window.innerHeight;
    const width = view?.width ?? window.innerWidth;
    const top = view?.offsetTop ?? 0;
    const left = view?.offsetLeft ?? 0;
    const viewport = { height, width, top, left, bottom: Math.max(0, window.innerHeight - top - height), right: Math.max(0, window.innerWidth - left - width) };
    const rootFont = parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
    const narrow = width < rootFont * 51;
    for (const toast of notices) {
        const state = states.get(toast);
        if (!toast.isConnected || !state.anchor.isConnected || toast.hidden) {
            pause(state);
            notices.delete(toast);
            observer?.unobserve(toast);
            continue;
        }
        const position = positionOf(toast);
        const column = narrow ? 'shared' : position.physical;
        const modal = state.anchor.parentElement?.closest('dialog[open]');
        if (modal && !modalLanes.has(modal)) modalLanes.set(modal, ++nextModalLane);
        const scope = modal ? modalLanes.get(modal) + ':' : '';
        const key = scope + position.edge + ':' + column;
        let group = groups.get(key);
        if (!group) {
            group = { edge: position.edge, column, scope, entries: [] };
            groups.set(key, group);
        }
        state.lane = key;
        group.entries.push({ toast, state, position });
    }
    for (const key of preferences.keys()) {
        if (groups.has(key)) continue;
        removeDeck(key, { keepFocus: false });
        preferences.delete(key);
    }

    for (const [key, group] of groups) {
        const entries = group.entries.sort((a, b) => b.state.order - a.state.order);
        const [front] = entries;
        const active = document.activeElement;
        const focused = entries.find(entry => entry.toast.contains(active));
        const previousDeck = decks.get(key);
        const focusedDeck = previousDeck?.contains(active);
        const current = preferences.get(key) || { override: null, touchOpen: false, expanded: false, front: null };
        preferences.set(key, current);
        const hovered = previousDeck?.matches(':hover') || entries.some(({ toast, state }) => !state.gestureTouch && toast.matches(':hover'));
        if (!focused && !focusedDeck && !hovered && !current.touchOpen) current.override = null;
        const autoOpen = Boolean(focusedDeck || hovered || focused && !focused.state.gestureTouch);
        const expanded = entries.length > 1 && (current.override ?? autoOpen);
        const blocked = document.hidden || expanded || Boolean(focused || hovered);
        const opposite = group.scope + (group.edge === 'top' ? 'bottom' : 'top') + ':' + group.column;
        const hasOpposite = groups.has(opposite);
        const gap = rootFont * 0.65;
        const available = Math.max(1, height - rootFont * 2);
        const budget = Math.max(1, (available - (hasOpposite ? gap : 0)) / (hasOpposite ? 2 : 1));
        const visibleEdges = gap * Math.min(maxVisible - 1, entries.length - 1);
        const previous = current.expanded !== expanded ? snapshotDeck(entries) : null;
        current.expanded = expanded;
        current.front = front.toast;
        if (!expanded) removeDeck(key);

        let deckHeight = 0;
        for (const [index, { toast, state, position }] of entries.entries()) {
            const stackPosition = narrow && position.physical !== front.position.physical
                ? { ...position, logical: group.edge + (front.position.physical === (position.rtl ? 'left' : 'right') ? '-end' : '-start') }
                : position;
            const budgetForFront = Math.max(1, budget - visibleEdges);
            const layer = index === 0 ? 'front' : expanded ? 'expanded' : index < maxVisible ? 'peek' : 'queued';
            const interactive = index === 0 || expanded;
            toast.dataset.toastLayer = layer;
            toast.toggleAttribute('data-toast-expanded', expanded);
            setViewportStyles(toast, stackPosition, viewport, index && !expanded ? Math.min(deckHeight, budgetForFront) : budgetForFront);
            toast.style.setProperty('--toast-offset', index * gap + 'px');
            toast.style.setProperty('--toast-scale', index < maxVisible ? String(1 - index * 0.018) : '1');
            toast.style.setProperty('--toast-depth', interactive || layer === 'peek' ? String(maxVisible - Math.min(index, maxVisible)) : '0');
            if (index === 0) deckHeight = toast.offsetHeight;
            if (layer === 'peek') toast.style.setProperty('--toast-peek-height', deckHeight + 'px');
            toast.inert = state.closing || !interactive;
            if (index === 0 && entries.length > 1 && state.originalTabindex === null) toast.tabIndex = 0;
            else if (state.originalTabindex === null) toast.removeAttribute('tabindex');

            state.canRun = !state.closing && interactive && !blocked;
            if (state.canRun) resume(toast, state);
            else pause(state);
            if (interactive && state.pendingAnnouncement) {
                state.pendingAnnouncement = false;
                announce(toast);
            }
        }
        if (expanded) expandDeck(key, front.position, entries, viewport, budget);
        else for (const { toast } of entries) restoreToast(toast);
        if (previous) animateDeck(entries, previous, expanded, group.edge === 'top' ? 1 : -1);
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

    const host = toast.closest('dialog[open]') ?? document.body;
    let channels = announcers.get(host);
    if (!channels) {
        channels = new Map();
        announcers.set(host, channels);
    }
    let queue = channels.get(role);
    if (!queue) {
        const region = document.createElement('div');
        region.className = 'sr-only';
        region.setAttribute('role', role);
        region.setAttribute('aria-atomic', 'true');
        host.append(region);
        queue = { region, pending: [], running: false };
        channels.set(role, queue);
    }
    const { region } = queue;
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

function dismissFromDeck(toast, deck, state) {
    const entries = [...deck.children]
        .filter(card => card !== toast && notices.has(card) && !states.get(card).closing)
        .map(card => ({ toast: card, state: states.get(card) }));
    if (!entries.length || reducedMotion.matches) return null;
    const visible = deck.getBoundingClientRect();
    const before = snapshotDeck(entries);
    // When browsing older entries, keep the first fully visible surviving card in view.
    // At the resting edge (scrollTop = 0 on both orientations), preserve the dock instead.
    const anchor = Math.abs(deck.scrollTop) > 1
        ? entries.map(entry => entry.toast)
            .filter(card => {
                const box = before.get(card);
                return box && box.top >= visible.top && box.bottom <= visible.bottom;
            })
            .sort((a, b) => before.get(a).top - before.get(b).top)[0]
        : null;
    return () => {
        if (decks.get(state.lane) !== deck || !deck.isConnected) return;
        if (anchor?.parentNode === deck) {
            deck.scrollTop += anchor.getBoundingClientRect().top - before.get(anchor).top;
        }
        animateDeck(entries.filter(entry => entry.toast.parentNode === deck), before, true,
            deck.dataset.toastLane.startsWith('top-') ? 1 : -1);
    };
}

function focusDeckNeighbor(toast, deck) {
    const candidate = [toast.nextElementSibling, toast.previousElementSibling]
        .find(card => card && !states.get(card)?.closing && !card.inert);
    const close = candidate?.querySelector('[data-ui-toast-close]:not([hidden])');
    // A notice without a close button leaves focus in the scrollable region.
    (close || deck).focus({ preventScroll: true });
}

export function dismissToast(toast, reason = 'manual') {
    const state = states.get(toast);
    if (!state || toast.hidden || state.closing) return;
    if (!toast.dispatchEvent(new CustomEvent('ui:toast-before-dismiss', { bubbles: true, cancelable: true, detail: { reason } }))) return;
    pause(state);
    state.deckMotion?.cancel();
    clearTimeout(state.unhover);
    state.closing = true;
    const deck = decks.get(state.lane);
    const inDeck = deck?.contains(toast);
    if (toast.contains(document.activeElement)) {
        if (inDeck && deck.children.length > 2) focusDeckNeighbor(toast, deck);
        else focusTarget(toast, state);
    }
    toast.inert = true;
    if (!inDeck) {
        notices.delete(toast);
        observer?.unobserve(toast);
        scheduleLayout();
    }

    const finish = () => {
        if (!state.closing) return;
        clearTimeout(state.closeTimer);
        state.closeTimer = null;
        const reflow = inDeck && deck.contains(toast) ? dismissFromDeck(toast, deck, state) : null;
        state.closing = false;
        toast.hidden = true;
        restoreToast(toast);
        delete toast.dataset.toastLeaving;
        if (inDeck) {
            notices.delete(toast);
            observer?.unobserve(toast);
            layout();
            reflow?.();
        }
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
    state.gestureTouch = false;
    state.pendingAnnouncement = announceMessage;
    state.order = ++bump;
    pause(state);
    state.remaining = state.duration;
    delete toast.dataset.toastLeaving;
    toast.hidden = false;
    toast.dataset.uiToastEnhanced = '';
    toast.dataset.toastEntering = '';
    clearTimeout(state.enterTimer);
    state.enterTimer = setTimeout(() => { delete toast.dataset.toastEntering; }, 350);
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
    const duration = Number(toast.dataset.toastDuration ?? 12000);
    const isListingNotice = Boolean(toast.closest('[data-listing-preview]'));
    const anchor = document.createComment('toast');
    toast.before(anchor);
    state = {
        duration: Number.isFinite(duration) && duration > 0 ? Math.min(60000, Math.max(5000, duration)) : 0,
        remaining: 0, timer: null, started: 0, closeTimer: null, exitEvents: new AbortController(),
        closing: false, gestureTouch: false, unhover: null, canRun: false, anchor,
        originalTabindex: toast.getAttribute('tabindex'),
        returnFocus: isListingNotice ? document.getElementById('listing-results') : null,
        fill: toast.querySelector('[data-toast-progress-fill]'),
    };
    states.set(toast, state);

    const close = toast.querySelector('[data-ui-toast-close]');
    if (close) {
        close.hidden = false;
        close.addEventListener('click', () => dismissToast(toast, 'button'));
    }
    toast.addEventListener('pointerdown', event => {
        state.gestureTouch = event.pointerType === 'touch';
    });
    toast.addEventListener('pointerenter', event => {
        if (event.pointerType === 'touch') return;
        state.gestureTouch = false;
        clearTimeout(state.unhover);
        layout();
    });
    toast.addEventListener('pointerleave', () => {
        clearTimeout(state.unhover);
        state.unhover = setTimeout(layout, 120);
    });
    toast.addEventListener('focusin', event => {
        const previous = event.relatedTarget;
        if (previous instanceof HTMLElement && !toast.contains(previous) && !toast.dataset.toastReturn && !isListingNotice) state.returnFocus = previous;
        scheduleLayout();
    });
    toast.addEventListener('focusout', scheduleLayout);
    toast.addEventListener('keydown', event => {
        if (event.defaultPrevented || event.key !== 'Escape') return;
        if (preferences.get(state.lane)?.expanded) {
            event.preventDefault();
            event.stopPropagation();
            collapseLane(state.lane);
        } else if (close) {
            event.preventDefault();
            event.stopPropagation();
            dismissToast(toast, 'escape');
        }
    });
    toast.addEventListener('click', event => {
        const target = event.target instanceof Element ? event.target : null;
        const lane = preferences.get(state.lane);
        if (state.gestureTouch && lane && toast.dataset.toastLayer === 'front'
            && !target?.closest('button, a, input, select, textarea, [data-toast-action]')
            && [...notices].some(other => other !== toast && states.get(other).lane === state.lane)) {
            lane.touchOpen = !lane.expanded;
            lane.override = lane.touchOpen;
            layout();
        }
        const action = target?.closest('[data-toast-action]');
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
        if (!lane.touchOpen || decks.get(key)?.contains(event.target)
            || [...notices].some(toast => states.get(toast).lane === key && toast.contains(event.target))) continue;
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
            for (const toast of notices) {
                const state = states.get(toast);
                state.deckMotion?.cancel();
                pause(state);
            }
            layout();
        });
    }
    for (const toast of document.querySelectorAll('[data-ui-toast]')) {
        enhance(toast);
        if (!toast.hidden && !notices.has(toast)) showToast(toast, null, { announceMessage: false });
    }
}
