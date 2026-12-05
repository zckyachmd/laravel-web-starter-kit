const digitsOnly = (text) => text.replace(/[^0-9]/g, '');

function enhanceOtp(input, group) {
    const slots = [...group.querySelectorAll('.auth-code__slots > span')];
    const sync = () => {
        const start = input.selectionStart ?? 0;
        const end = input.selectionEnd ?? start;
        slots.forEach((slot, index) => {
            slot.textContent = input.value[index] ?? '';
            slot.toggleAttribute('data-active', index === Math.min(start, slots.length - 1));
            slot.toggleAttribute('data-selected', index >= start && index < end);
        });
    };

    for (const event of ['focus', 'keyup', 'select', 'selectionchange']) input.addEventListener(event, sync);

    let pointer;
    input.addEventListener('pointerdown', ({ clientX, clientY }) => { pointer = { clientX, clientY }; });
    input.addEventListener('click', ({ clientX, clientY, detail }) => {
        const tap = pointer && Math.hypot(clientX - pointer.clientX, clientY - pointer.clientY) < 8;
        pointer = undefined;
        if (tap && detail <= 1) {
            const index = slots.findIndex((slot) => {
                const { left, right, width } = slot.getBoundingClientRect();
                return width > 0 && clientX >= left && clientX <= right;
            });
            if (index >= 0) {
                const start = Math.min(index, input.value.length);
                input.setSelectionRange(start, Math.min(start + 1, input.value.length));
            }
        }
        sync();
    });

    input.addEventListener('input', () => {
        const value = digitsOnly(input.value).slice(0, slots.length);
        if (input.value !== value) {
            const caret = digitsOnly(input.value.slice(0, input.selectionStart)).length;
            input.value = value;
            input.setSelectionRange(caret, caret);
        }
        sync();
    });

    input.addEventListener('paste', (event) => {
        const text = event.clipboardData?.getData('text');
        if (text == null) return;
        event.preventDefault();
        const digits = digitsOnly(text);
        if (!digits) return;
        const replaceAll = digits.length >= slots.length;
        const start = replaceAll ? 0 : (input.selectionStart ?? 0);
        const end = replaceAll ? input.value.length : (input.selectionEnd ?? start);
        const room = Math.max(0, slots.length - input.value.length + end - start);
        input.setRangeText(digits.slice(0, room), start, end, 'end');
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });

    sync();
    group.dataset.enhanced = 'true';
    input.dataset.authOtpReady = 'true';
}

function enhancePreview(container) {
    const button = container.querySelector('[data-auth-preview-button]');
    const status = container.querySelector('[role="status"]');
    const otp = container.querySelector('[data-auth-otp]');
    if (!button || !status) return;

    if (otp) otp.setAttribute('aria-describedby', [otp.getAttribute('aria-describedby'), status.id].filter(Boolean).join(' '));

    const showStatus = () => {
        const invalid = Boolean(otp && !otp.validity.valid);
        status.textContent = invalid ? status.dataset.incomplete : status.dataset.preview;
        status.toggleAttribute('data-invalid', invalid);
        if (invalid) {
            otp.setAttribute('aria-invalid', 'true');
            otp.focus();
        }
    };

    button.addEventListener('click', showStatus);
    container.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.isComposing && event.target.matches('input')) {
            event.preventDefault();
            showStatus();
        }
    });
    container.addEventListener('input', () => {
        status.textContent = '';
        status.removeAttribute('data-invalid');
        otp?.removeAttribute('aria-invalid');
    });
    button.disabled = false;
}

export function init() {
    for (const group of document.querySelectorAll('[data-auth-otp-group]')) {
        enhanceOtp(group.querySelector('[data-auth-otp]'), group);
    }
    for (const container of document.querySelectorAll('[data-auth-preview-action]')) enhancePreview(container);
}
