export function init() {
    for (const logo of document.querySelectorAll('[data-shell-brand-image]')) {
        const sync = () => {
            const ready = logo.complete && logo.naturalWidth > 0;
            logo.hidden = !ready;
            logo.parentElement.toggleAttribute('data-shell-brand-ready', ready);
        };
        logo.addEventListener('load', sync);
        logo.addEventListener('error', sync);
        sync();
    }
}
