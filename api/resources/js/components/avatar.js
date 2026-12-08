export function init() {
    for (const image of document.querySelectorAll('[data-ui-avatar-image]')) {
        const wrapper = image.parentElement;
        if (!wrapper) continue;
        const sync = () => {
            wrapper.toggleAttribute('data-ui-avatar-ready', image.complete && image.naturalWidth > 0);
        };
        image.addEventListener('error', sync);
        image.addEventListener('load', sync);
        if (image.complete) sync();
    }
}
