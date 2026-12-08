export function init() {
    let button;
    let pointerId;

    function clear(event) {
        if (event && 'pointerId' in event && event.pointerId !== pointerId) return;
        button?.removeAttribute('data-ui-pressed');
        button = undefined;
        pointerId = undefined;
    }

    document.addEventListener('pointerdown', (event) => {
        if (!event.isPrimary || !['touch', 'pen'].includes(event.pointerType)) return;
        const target = event.target instanceof Element ? event.target.closest('button.ui-button:not(:disabled)') : null;
        if (!target) return;
        clear();
        button = target;
        pointerId = event.pointerId;
        button.setAttribute('data-ui-pressed', '');
    }, { capture: true, passive: true });

    for (const name of ['pointerup', 'pointercancel', 'lostpointercapture']) {
        document.addEventListener(name, clear, { capture: true, passive: true });
    }
    window.addEventListener('blur', clear);
    document.documentElement.setAttribute('data-ui-button-press', '');
}
