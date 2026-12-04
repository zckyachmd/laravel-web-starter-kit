function restoreContext() {
    const id = location.hash.slice(1);
    if (!/^(listing-menu-\d+|overlay-modal-(sm|md|lg|2lg|fullscreen)|overlay-drawer|overlay-confirm)$/.test(id)) return;
    document.getElementById(id)?.focus();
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

export function init() {
    document.querySelectorAll('[data-listing-form]').forEach(enhanceForm);
    document.querySelectorAll('[data-listing-toast]').forEach((toast) => {
        const button = toast.querySelector('[data-listing-dismiss]');
        if (!button) return;
        button.hidden = false;
        button.addEventListener('click', () => {
            const target = document.getElementById(toast.dataset.toastReturn || 'listing-results');
            if (target) {
                target.tabIndex = -1;
                target.focus({ preventScroll: true });
            }
            toast.hidden = true;
        });
    });
    restoreContext();
}
