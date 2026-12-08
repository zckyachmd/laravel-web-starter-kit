function preserveBackdrop(dialog) {
    // Keep platform close requests (including Escape), but never light-dismiss.
    dialog.setAttribute('closedby', 'closerequest');
    if ('closedBy' in dialog) return;

    // Older native and polyfilled dialogs retarget backdrop mouse events here.
    const ignoreBackdrop = (event) => {
        if (event.target !== dialog) return;
        const { left, right, top, bottom } = dialog.getBoundingClientRect();
        if (event.clientX >= left && event.clientX <= right && event.clientY >= top && event.clientY <= bottom) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    };
    for (const type of ['pointerdown', 'pointerup', 'mousedown', 'mouseup', 'click']) {
        dialog.addEventListener(type, ignoreBackdrop, { capture: true });
    }
}

export function enhanceOverlay(panel, opener = null) {
    const dialog = document.createElement('dialog');
    if (typeof dialog.showModal !== 'function') return;
    if (panel.hasAttribute('data-overlay-prevent-backdrop-dismiss')) preserveBackdrop(dialog);

    const variant = panel.dataset.overlayVariant;
    dialog.className = 'ds-native-overlay';
    dialog.dataset.variant = variant;
    dialog.dataset.size = panel.dataset.overlaySize;
    dialog.setAttribute('aria-labelledby', panel.getAttribute('aria-labelledby'));
    if (variant === 'confirm') dialog.setAttribute('role', 'alertdialog');
    const description = panel.getAttribute('aria-describedby');
    if (description) dialog.setAttribute('aria-describedby', description);
    const returnUrl = new URL(panel.dataset.returnUrl, location.href);
    if (returnUrl.origin !== location.origin) return;

    const active = document.activeElement;
    const editing = active instanceof HTMLElement && panel.contains(active) ? active : null;
    const selection = (editing instanceof HTMLInputElement || editing instanceof HTMLTextAreaElement)
        && editing.selectionStart !== null
        ? [editing.selectionStart, editing.selectionEnd, editing.selectionDirection]
        : null;

    panel.before(dialog);
    dialog.append(panel);
    dialog.addEventListener('close', async () => {
        if (dialog.getAnimations) {
            await Promise.allSettled(dialog.getAnimations().map((animation) => animation.finished));
        }
        if (opener) {
            dialog.remove();
            opener.focus();
        } else {
            location.assign(returnUrl.href);
        }
    });
    // The native dialog makes the document inert; explicitly wrap Tab so
    // browsers cannot put the focus in their own toolbar at either boundary.
    dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const focusable = [...dialog.querySelectorAll('a[href], button, input, select, textarea, [tabindex]')]
            .filter((element) => element.tabIndex >= 0 && !element.matches(':disabled, [type="hidden"]')
                && !element.closest('[hidden], [inert]') && element.getClientRects().length);
        const first = focusable.at(0);
        const last = focusable.at(-1);
        if (!first || !last) return;
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
    if (opener) {
        panel.querySelector('[data-overlay-cancel]')?.addEventListener('click', (event) => {
            event.preventDefault();
            dialog.close();
        });
    }
    const closeButton = panel.querySelector('[data-overlay-close]');
    closeButton.hidden = false;
    panel.querySelector('[data-overlay-close-fallback]').hidden = true;
    const initialFocus = editing ?? panel.querySelector('[data-overlay-initial]') ?? closeButton;
    const focusInitialIfNeeded = () => {
        if (dialog.open && !dialog.contains(document.activeElement)) {
            initialFocus?.focus({ preventScroll: true });
        }
    };
    if (!opener && initialFocus) {
        const started = performance.now();
        // Fragment navigation can clear native autofocus just after a redirect.
        // Retry only that startup focus loss, not a later user-driven change.
        dialog.addEventListener('focusout', (event) => {
            if (event.target === initialFocus && !event.relatedTarget && performance.now() - started < 250) {
                requestAnimationFrame(focusInitialIfNeeded);
            }
        }, { once: true });
    }
    const temporaryAutofocus = initialFocus && !initialFocus.hasAttribute('autofocus');
    if (temporaryAutofocus) initialFocus.setAttribute('autofocus', '');
    dialog.showModal();
    if (temporaryAutofocus) initialFocus.removeAttribute('autofocus');
    if (document.activeElement !== initialFocus) initialFocus?.focus({ preventScroll: true });
    if (selection && document.activeElement === editing) editing.setSelectionRange(...selection);
}

export function init() {
    document.querySelectorAll('[data-listing-overlay]').forEach((panel) => enhanceOverlay(panel));
}
