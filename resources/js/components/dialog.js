function enhanceOverlay(panel, opener = null) {
    const dialog = document.createElement('dialog');
    if (typeof dialog.showModal !== 'function') return;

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
        panel.querySelector('[data-preview-overlay-cancel]').addEventListener('click', (event) => {
            event.preventDefault();
            dialog.close();
        });
    }
    dialog.showModal();
    panel.querySelector('[data-overlay-close]').hidden = false;
    panel.querySelector('[data-overlay-close-fallback]').hidden = true;
    dialog.querySelector('[data-listing-initial]')?.focus();
}

export function init() {
    document.querySelectorAll('[data-listing-overlay]').forEach((panel) => enhanceOverlay(panel));
    if (typeof document.createElement('dialog').showModal === 'function') {
        document.querySelectorAll('[data-preview-overlay]').forEach((opener) => {
            opener.addEventListener('click', (event) => {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                const template = document.getElementById('preview-overlay-' + opener.dataset.previewOverlay);
                if (!template) return;
                event.preventDefault();
                const panel = template.content.firstElementChild.cloneNode(true);
                panel.dataset.overlaySize = opener.dataset.previewSize || 'md';
                const sizeField = panel.querySelector('[name="preview_overlay_size"]');
                if (sizeField) sizeField.value = panel.dataset.overlaySize;
                template.after(panel);
                enhanceOverlay(panel, opener);
            });
        });
    }
}
