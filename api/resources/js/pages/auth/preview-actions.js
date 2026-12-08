export function init() {
    for (const action of document.querySelectorAll('[data-auth-preview-action]')) {
        const feedback = action.nextElementSibling;
        if (!feedback?.matches('[data-auth-preview-feedback]')) continue;
        action.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            feedback.textContent = feedback.dataset.message;
        });
        action.dataset.authPreviewReady = '';
    }
}
