export function init() {
    for (const image of document.querySelectorAll('[data-ui-avatar-image]')) {
        const fallback = image.parentElement.querySelector('[data-ui-avatar-fallback]');
        if (!fallback) continue;
        const sync = () => {
            image.hidden = !image.naturalWidth;
            fallback.hidden = !image.hidden;
        };
        image.addEventListener('error', sync);
        image.addEventListener('load', sync);
        if (image.complete) sync();
    }
}
