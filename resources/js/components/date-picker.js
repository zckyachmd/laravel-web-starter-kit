export function init() {
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    for (const button of document.querySelectorAll('[data-ui-date-launch]')) {
        const control = button.parentElement;
        const input = control?.querySelector('[data-ui-date-native]');

        if (!input || input.type !== 'date' || typeof input.showPicker !== 'function'
            || !CSS.supports('selector(input::-webkit-calendar-picker-indicator)')) continue;

        button.addEventListener('click', (event) => {
            if (!event.isTrusted || input.matches(':disabled') || input.readOnly) return;
            try {
                // Invoke immediately while the click's transient activation is available.
                input.showPicker();
            } catch {
                // Leave the actual form input available when a host blocks its picker.
                control.removeAttribute('data-ui-date-enhanced');
                button.hidden = true;
                input.focus();
            }
        });

        control.setAttribute('data-ui-date-enhanced', '');
        button.hidden = false;
    }
}
