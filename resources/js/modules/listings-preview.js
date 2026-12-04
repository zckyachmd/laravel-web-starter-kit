function restoreContext() {
    const id = location.hash.slice(1);
    if (!/^listing-actions-\d+$/.test(id)) return;
    const link = document.getElementById(id);
    const menu = link?.closest('details');
    if (!menu) return;
    menu.open = true;
    link.focus();
}

function enhanceOverlay(panel) {
    const dialog = document.createElement('dialog');
    if (typeof dialog.showModal !== 'function') return;

    const variant = panel.dataset.overlayVariant;
    dialog.className = 'ds-native-overlay';
    dialog.dataset.variant = variant;
    dialog.setAttribute('aria-labelledby', panel.getAttribute('aria-labelledby'));
    if (variant === 'confirm') dialog.setAttribute('role', 'alertdialog');
    const returnUrl = new URL(panel.dataset.returnUrl, location.href);
    if (returnUrl.origin !== location.origin) return;

    panel.before(dialog);
    dialog.append(panel);
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        location.assign(returnUrl.href);
    });
    dialog.showModal();
    dialog.querySelector('[data-listing-initial]')?.focus();
}

function enhanceMenu(menu) {
    menu.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !menu.open) return;
        event.preventDefault();
        menu.open = false;
        menu.querySelector('summary')?.focus();
    });
}

function enhanceForm(form) {
    const status = form.querySelector('[data-listing-pending]');
    if (!status) return;

    const restore = () => {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
        status.hidden = true;
    };
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        if ('submitting' in form.dataset) {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = '';
        form.setAttribute('aria-busy', 'true');
        status.hidden = false;
    });
    window.addEventListener('pageshow', restore);
}

function enhanceBulkSelection() {
    const form = document.getElementById('listing-bulk-form');
    const submit = form?.querySelector('button[type="submit"]');
    if (!submit) return;

    const choices = [...document.querySelectorAll('input[type="checkbox"][form="listing-bulk-form"]:not(:disabled)')];
    const sync = () => { submit.disabled = !choices.some((control) => control.checked); };
    for (const choice of choices) choice.addEventListener('change', sync);
    window.addEventListener('pageshow', sync);
    sync();
}

export function init() {
    enhanceBulkSelection();
    document.querySelectorAll('[data-listing-menu]').forEach(enhanceMenu);
    document.querySelectorAll('[data-listing-overlay]').forEach(enhanceOverlay);
    document.querySelectorAll('[data-listing-form]').forEach(enhanceForm);
    document.querySelectorAll('[data-listing-toast]').forEach((toast) => {
        const button = toast.querySelector('[data-listing-dismiss]');
        if (!button) return;
        button.hidden = false;
        button.addEventListener('click', () => {
            const target = document.getElementById('listing-results');
            if (target) {
                target.tabIndex = -1;
                target.focus({ preventScroll: true });
            }
            toast.hidden = true;
        });
    });
    restoreContext();
}
