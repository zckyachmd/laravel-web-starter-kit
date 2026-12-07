const authenticator = window.PublicKeyCredential;
for (const form of document.querySelectorAll('[data-passkey-form]')) {
    const registering = form.dataset.mode === 'register';
    const parseOptions = registering ? 'parseCreationOptionsFromJSON' : 'parseRequestOptionsFromJSON';
    const canUsePasskeys = window.isSecureContext
        && typeof authenticator?.[parseOptions] === 'function'
        && typeof authenticator?.prototype?.toJSON === 'function';

    const wizard = registering ? form.closest('[data-account-passkey-wizard]') : null;
    const button = wizard?.querySelector('[data-passkey-submit]') ?? form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('[role="status"]');
    const guide = wizard?.querySelector('[data-passkey-guide]');
    const success = wizard?.querySelector('[data-passkey-success]');
    const name = registering ? form.elements.namedItem('name') : null;
    name?.addEventListener('input', () => name.setCustomValidity(''));
    if (!canUsePasskeys) {
        feedback.textContent = form.dataset.unsupported;
        continue;
    }

    button.disabled = false;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled) return;
        if (name && !name.value.trim()) {
            name.setCustomValidity(name.dataset.passkeyNameRequired || '');
            name.reportValidity();
            return;
        }
        button.disabled = true;
        form.setAttribute('aria-busy', 'true');
        feedback.textContent = form.dataset.waiting;

        try {
            const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': form.elements._token.value };
            const optionsResponse = await fetch(form.dataset.options, { headers, cache: 'no-store' });
            if (optionsResponse.status === 401 || optionsResponse.status === 423 || optionsResponse.status === 419) {
                feedback.textContent = form.dataset.expired;
                return;
            }
            if (!optionsResponse.ok || !optionsResponse.headers.get('content-type')?.includes('application/json')) {
                throw new Error();
            }

            const { options } = await optionsResponse.json();
            const credential = registering
                ? await navigator.credentials.create({ publicKey: authenticator.parseCreationOptionsFromJSON(options) })
                : await navigator.credentials.get({ publicKey: authenticator.parseRequestOptionsFromJSON(options) });
            if (!credential) {
                feedback.textContent = form.dataset.cancelled;
                return;
            }

            const payload = { credential: credential.toJSON() };
            if (name) payload.name = name.value.trim();

            const result = await fetch(form.dataset.submit, {
                method: 'POST',
                headers: { ...headers, 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            if (result.status === 401 || result.status === 419 || result.status === 423) {
                feedback.textContent = form.dataset.expired;
                return;
            }
            if (!result.ok) throw new Error();
            if (registering) {
                const confirmation = await result.json();
                if (confirmation.status !== 'passkey-registered' || typeof confirmation.id !== 'string') throw new Error();
                if (!success || !guide) {
                    window.location.reload();
                    return;
                }
                guide.hidden = true;
                success.hidden = false;
                button.hidden = true;
                wizard.querySelector('[data-passkey-cancel]').hidden = true;
                wizard.querySelector('[data-passkey-done]').hidden = false;
                success.querySelector('[data-passkey-success-name]').textContent = confirmation.name ?? payload.name;
                success.querySelector('[data-passkey-success-heading]').focus();
                return;
            }

            const data = await result.json();
            const destination = new URL(data.redirect ?? '/dashboard', window.location.origin);
            window.location.assign(destination.origin === window.location.origin ? destination.href : '/dashboard');
        } catch (error) {
            feedback.textContent = error?.name === 'NotAllowedError' || error?.name === 'AbortError'
                ? form.dataset.cancelled
                : form.dataset.error;
        } finally {
            form.removeAttribute('aria-busy');
            button.disabled = false;
        }
    });
}

for (const input of document.querySelectorAll('[data-auth-otp]')) {
    const container = input.parentElement;
    const slots = [...container.querySelectorAll('[data-auth-otp-slot]')];
    const update = () => {
        slots.forEach((slot, index) => {
            slot.textContent = input.value[index] || '';
            slot.classList.toggle('is-active', index === Math.min(input.selectionStart ?? 0, 5));
        });
    };
    for (const event of ['input', 'focus', 'click', 'keyup', 'select']) input.addEventListener(event, update);
    input.addEventListener('paste', (event) => {
        const text = event.clipboardData?.getData('text') ?? '';
        const digits = text.replace(/[\s-]/g, '');
        if (!/^[0-9]{6}$/.test(digits)) return;
        event.preventDefault();
        input.value = digits;
        input.setSelectionRange(6, 6);
        update();
    });
    container.classList.add('is-enhanced');
    update();
}
