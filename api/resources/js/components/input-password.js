export function init() {
    document.querySelectorAll('[data-ui-password]').forEach((root) => {
        const input = root.querySelector('[data-ui-password-control]');
        const toggle = root.querySelector('[data-ui-password-toggle]');
        const eye = root.querySelector('[data-ui-password-eye]');
        const eyeOff = root.querySelector('[data-ui-password-eye-off]');
        const shortcut = root.querySelector('[data-ui-password-shortcut]');
        if (!input || !toggle || !eye || !eyeOff || !shortcut) return;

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

        function toggleVisibility() {
            if (!input.matches(':disabled')) setVisible(input.type === 'password');
        }

        toggle.addEventListener('pointerdown', (event) => {
            if (event.pointerType === 'mouse' && document.activeElement === input) event.preventDefault();
        });
        toggle.addEventListener('click', toggleVisibility);
        input.addEventListener('keydown', (event) => {
            if (event.key !== 'F2' || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            if (!event.repeat) toggleVisibility();
        });
        input.form?.addEventListener('reset', () => setVisible(false));
        new MutationObserver(syncDisabled).observe(input, { attributes: true, attributeFilter: ['disabled'] });
        syncDisabled();
        root.dataset.enhanced = '';
        toggle.hidden = false;
        shortcut.hidden = false;
        input.setAttribute('aria-keyshortcuts', 'F2');
        const description = [input.getAttribute('aria-describedby'), shortcut.id].filter(Boolean).join(' ');
        input.setAttribute('aria-describedby', description);
    });
}
