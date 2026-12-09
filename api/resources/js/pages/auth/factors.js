const authenticator = window.PublicKeyCredential;
for (const form of document.querySelectorAll('[data-passkey-form]')) {
    const registering = form.dataset.mode === 'register';
    const confirmation = form.closest('[data-passkey-confirmation]');
    const parseOptions = registering ? 'parseCreationOptionsFromJSON' : 'parseRequestOptionsFromJSON';
    const canUsePasskeys = typeof authenticator?.[parseOptions] === 'function'
        && typeof authenticator?.prototype?.toJSON === 'function';

    const wizard = registering ? form.closest('[data-account-passkey-wizard]') : null;
    const button = wizard?.querySelector('[data-passkey-submit]') ?? form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('[role="status"]');
    const failure = form.querySelector('[data-passkey-login-error], [data-passkey-confirmation-error]');
    const loginIdle = button?.querySelector('[data-passkey-login-idle]');
    const loginPending = button?.querySelector('[data-passkey-login-pending]');
    const reactLogin = form.querySelector('[data-auth-passkey-sign-in]');
    const publishLoginPresentation = () => {
        if (!reactLogin) return;
        form.dataset.passkeyLoginBound = '';
        form.dispatchEvent(new CustomEvent('passkey-login-presentation', {
            detail: {
                disabled: button.disabled,
                pending: button.hasAttribute('aria-busy'),
                status: feedback.textContent,
                error: failure.textContent,
            },
        }));
    };
    const showLoginProgress = (active) => {
        if (!loginIdle || !loginPending) return;
        loginIdle.hidden = active;
        loginPending.hidden = !active;
        if (active) button.setAttribute('aria-busy', 'true');
        else button.removeAttribute('aria-busy');
    };
    const showFailure = (message) => {
        if (!failure) {
            feedback.textContent = message;
            return;
        }
        feedback.textContent = '';
        failure.hidden = false;
        failure.textContent = message;
    };
    const name = registering ? form.elements.namedItem('name') : null;
    name?.addEventListener('input', () => name.setCustomValidity(''));
    const validOrigin = window.isSecureContext && form.dataset.originAllowed === 'true';
    if (!validOrigin || !canUsePasskeys) {
        feedback.textContent = validOrigin ? form.dataset.unsupported : form.dataset.unavailable;
        publishLoginPresentation();
        continue;
    }

    feedback.textContent = '';
    button.disabled = false;
    if (confirmation) {
        const fallback = confirmation.nextElementSibling?.querySelector('[data-password-fallback]');
        fallback?.classList.replace('ui-button--primary', 'ui-button--outline');
        confirmation.hidden = false;
    }
    let pending = false;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (pending || button.disabled) return;
        if (name && !name.value.trim()) {
            name.setCustomValidity(name.dataset.passkeyNameRequired || '');
            name.reportValidity();
            return;
        }
        pending = true;
        button.setAttribute('aria-disabled', 'true');
        if (failure) {
            failure.hidden = true;
            failure.textContent = '';
        }
        showLoginProgress(true);
        feedback.textContent = form.dataset.waiting;
        publishLoginPresentation();

        try {
            const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': form.elements._token.value };
            const optionsResponse = await fetch(form.dataset.options, { headers, cache: 'no-store' });
            if (optionsResponse.status === 401 || optionsResponse.status === 423 || optionsResponse.status === 419) {
                showFailure(form.dataset.expired);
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
                showFailure(form.dataset.cancelled);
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
                showFailure(form.dataset.expired);
                return;
            }
            if (!result.ok) throw new Error();
            if (registering) {
                const confirmation = await result.json();
                if (confirmation.status !== 'passkey-registered' || typeof confirmation.id !== 'string') throw new Error();
                window.location.assign(form.dataset.return);
                return;
            }

            const data = await result.json();
            const destination = new URL(data.redirect ?? '/dashboard', window.location.origin);
            window.location.assign(destination.origin === window.location.origin ? destination.href : '/dashboard');
        } catch (error) {
            showFailure(['NotAllowedError', 'AbortError'].includes(error?.name)
                ? form.dataset.cancelled
                : error?.name === 'SecurityError' ? form.dataset.unavailable : form.dataset.error);
        } finally {
            pending = false;
            showLoginProgress(false);
            button.removeAttribute('aria-disabled');
            publishLoginPresentation();
        }
    });
    publishLoginPresentation();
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
