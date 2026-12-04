export function init() {
    document.querySelectorAll('[data-ui-password]').forEach((root) => {
        const input = root.querySelector('[data-ui-password-control]');
        const toggle = root.querySelector('[data-ui-password-toggle]');
        const eye = root.querySelector('[data-ui-password-eye]');
        const eyeOff = root.querySelector('[data-ui-password-eye-off]');
        if (!input || !toggle || !eye || !eyeOff) return;

        function setVisible(visible) {
            const start = input.selectionStart;
            const end = input.selectionEnd;
            const direction = input.selectionDirection;
            input.type = visible ? 'text' : 'password';
            if (start !== null && end !== null) input.setSelectionRange(start, end, direction);
            toggle.setAttribute('aria-pressed', String(visible));
            eye.toggleAttribute('hidden', visible);
            eyeOff.toggleAttribute('hidden', !visible);
        }

        function syncDisabled() {
            toggle.disabled = input.disabled;
            if (input.disabled && input.type === 'text') setVisible(false);
        }

        toggle.addEventListener('click', () => {
            if (!input.matches(':disabled')) setVisible(input.type === 'password');
        });
        input.form?.addEventListener('reset', () => setVisible(false));
        new MutationObserver(syncDisabled).observe(input, { attributes: true, attributeFilter: ['disabled'] });
        syncDisabled();
        root.dataset.enhanced = '';
        toggle.hidden = false;
    });
}
