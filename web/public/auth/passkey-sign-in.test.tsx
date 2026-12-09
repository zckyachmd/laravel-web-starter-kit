import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountPasskeySignIn } from './passkey-sign-in';

function fixture(raw = JSON.stringify({ label: 'Continue with a passkey', password: { path: '/login', label: 'Use your password instead' } })) {
    document.body.innerHTML = `
        <form method="post" data-passkey-form data-mode="login">
            <input type="hidden" name="_token" value="fixture-csrf">
            <p data-passkey-login-error role="alert" hidden>Fallback error</p>
            <button type="submit" disabled>Native label</button>
            <p role="status">Fallback status</p>
            <div data-auth-passkey-sign-in hidden></div>
        </form>
        <div data-auth-passkey-navigation-fallback><a href="/login">Native password link</a></div>
        <div data-auth-passkey-navigation hidden></div>
        <script type="application/json"></script>`;
    const form = document.querySelector('form')!;
    const target = form.querySelector<HTMLElement>('[data-auth-passkey-sign-in]')!;
    const button = form.querySelector('button')!;
    const script = document.querySelector('script')!;
    const navigation = document.querySelector<HTMLElement>('[data-auth-passkey-navigation]')!;
    const fallback = document.querySelector<HTMLElement>('[data-auth-passkey-navigation-fallback]')!;
    script.textContent = raw;
    return { form, target, button, script, navigation, fallback,
        mount: () => act(() => mountPasskeySignIn(target, script, navigation, fallback)) };
}

const ready = { disabled: false, pending: false, status: '', error: '' };
function publish(form: HTMLFormElement, state = ready) {
    act(() => form.dispatchEvent(new CustomEvent('passkey-login-presentation', { detail: state })));
}

afterEach(() => document.body.replaceChildren());

it('waits for the native form binding, then renders waiting and the cancellation alert before the retry button', () => {
    const { form, target, button: fallbackButton, script, navigation, fallback, mount } = fixture();
    mount();
    expect(target.hidden).toBe(true);
    expect(fallbackButton.isConnected).toBe(true);
    publish(form);

    expect(target.hidden).toBe(false);
    const button = target.querySelector('button')!;
    expect(button.form).toBe(form);
    expect(button.textContent).toBe('Continue with a passkey');
    expect(button.disabled).toBe(false);
    expect(script.isConnected).toBe(false);
    expect(fallback.isConnected).toBe(false);
    const password = navigation.querySelector('a[href="/login"]');
    expect(password?.textContent).toBe('Use your password instead');
    expect(navigation.hidden).toBe(false);
    expect(target.querySelector('[role=status]')?.textContent).toBe('');
    expect(new FormData(form).get('_token')).toBe('fixture-csrf');
    expect(form.querySelectorAll('button[type=submit]')).toHaveLength(1);
    expect(button.hasAttribute('aria-busy')).toBe(false);
    publish(form, { ...ready, pending: true, status: 'Confirm on your device.' });
    expect(button.getAttribute('aria-busy')).toBe('true');
    expect(button.getAttribute('aria-disabled')).toBe('true');
    expect(target.querySelector('[role=status]')?.textContent).toBe('Confirm on your device.');
    publish(form, { ...ready, error: 'Cancelled. Try again.' });
    const alert = target.querySelector('[role=alert]') as HTMLElement;
    expect(alert.hidden).toBe(false);
    expect(alert.textContent).toBe('Cancelled. Try again.');
    expect(alert.nextElementSibling).toBe(button);
    expect(button.hasAttribute('aria-disabled')).toBe(false);
});

it('leaves focus and the native fallback untouched if a user already reached the button', () => {
    const { form, target, button, mount } = fixture();
    button.disabled = false;
    button.focus();
    mount();
    publish(form);
    expect(document.activeElement).toBe(button);
    expect(target.hidden).toBe(true);
});

it('takes initial unsupported status from the ceremony event, not fallback content', () => {
    const { form, target, mount } = fixture();
    mount();
    publish(form, { ...ready, disabled: true, status: 'This connection does not support passkeys.' });
    expect(target.querySelector('button')?.disabled).toBe(true);
    expect(target.querySelector('[role=status]')?.textContent).toBe('This connection does not support passkeys.');
});

it('leaves the fallback link focused when mounting would interrupt keyboard navigation', () => {
    const { form, fallback, navigation, target, mount } = fixture();
    const anchor = fallback.querySelector('a')!;
    anchor.focus();
    mount();
    publish(form);
    expect(document.activeElement).toBe(anchor);
    expect(fallback.isConnected).toBe(true);
    expect(navigation.hidden).toBe(true);
    expect(target.hidden).toBe(true);
});

it.each(['{', 'null', '{"label":""}', '{"label":"Continue","password":{"path":"//example.invalid","label":"Password"}}'])('keeps native controls when data is invalid', (data) => {
    const { form, button, target, mount } = fixture(data);
    mount();
    publish(form);
    expect(button.isConnected).toBe(true);
    expect(target.hidden).toBe(true);
});
