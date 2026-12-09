import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountConfirmPassword } from './confirm-password';

function setup(passkey = false, error = false, overrides: Record<string, unknown> = {}) {
    document.body.innerHTML = `
        <div data-auth-confirm-feedback-fallback>Native form-wide error</div>
        <div data-auth-confirm-feedback-react hidden></div>
        ${passkey ? '<div data-passkey-confirmation>Passkey</div>' : ''}
        <div data-auth-confirm-password-host>
            <div data-auth-confirm-password-fallback>
                <form method="post" class="auth-form" action="/user/confirm-password">
                    <input type="hidden" name="_token" value="fixture-csrf">
                    <label for="auth-password">Native password</label>
                    <input name="password" id="auth-password" type="password" autocomplete="current-password" required>
                    ${error ? '<div id="auth-password-error">Native error</div>' : ''}
                    <button type="submit">Native confirm</button>
                </form>
            </div>
            <div data-auth-confirm-password-react hidden></div>
            <script type="application/json">
                ${JSON.stringify({
                    label: 'Password', submit: 'Confirm', error: error ? 'Password is incorrect.' : null,
                    language: 'en', passkeyEnabled: passkey, action: '/user/confirm-password', csrf: 'fixture-csrf',
                    errors: [], errorHeading: 'Check the form', ...overrides,
                })}
            </script>
        </div>`;
    const target = document.querySelector<HTMLElement>('[data-auth-confirm-password-react]')!;
    const fallback = document.querySelector<HTMLElement>('[data-auth-confirm-password-fallback]')!;
    const script = document.querySelector<HTMLScriptElement>('script[type="application/json"]')!;
    const mount = () => act(() => mountConfirmPassword(target, fallback, script));
    return { target, fallback, script, mount };
}

afterEach(() => document.body.replaceChildren());

it('keeps Fortify’s form, posted password name, CSRF input, and native submission', () => {
    const { target, mount } = setup();
    mount();
    const form = target.querySelector('form')!;

    expect(target.hidden).toBe(false);
    expect(form.getAttribute('action')).toBe('/user/confirm-password');
    expect(form.method).toBe('post');
    expect(document.querySelectorAll('form')).toHaveLength(1);
    expect(form.querySelectorAll('[name=password]')).toHaveLength(1);
    expect(new FormData(form).get('_token')).toBe('fixture-csrf');
    expect(form.querySelector('[name=password]')?.getAttribute('autocomplete')).toBe('current-password');
    expect(target.querySelector('button[type=submit]')?.classList.contains('ui-button--primary')).toBe(true);
    expect(target.querySelector('button[type=submit]')?.textContent).toBe('Confirm');
    expect(target.querySelector('label')?.textContent).toBe('Password');
});

it('uses the shared inline field error and keeps password as fallback when a passkey is ready', () => {
    const { target, mount } = setup(true, true);
    mount();

    expect(target.querySelector('button[type=submit]')?.classList.contains('ui-button--outline')).toBe(true);
    const error = target.querySelector('[role=alert]');
    expect(error?.textContent).toBe('Password is incorrect.');
    expect(error?.classList.contains('ui-field-error')).toBe(true);
    expect(error?.closest('.auth-field')?.contains(target.querySelector('input[name=password]'))).toBe(true);
    expect(target.querySelector('input[name=password]')?.getAttribute('aria-describedby')).toContain('auth-password-error');
});

it('does not replace a field that already has focus or a password filled', () => {
    const { target, mount } = setup();
    const input = document.querySelector<HTMLInputElement>('[name=password]')!;
    input.focus();
    mount();
    expect(target.hidden).toBe(true);
    input.blur();
    input.value = 'fixture-kept';
    mount();
    expect(target.hidden).toBe(true);
});

it('leaves the native form visible when the presentation handoff is invalid', () => {
    const { target, fallback, script, mount } = setup();
    script.textContent = '{broken';
    mount();

    expect(target.hidden).toBe(true);
    expect(fallback.isConnected).toBe(true);
    expect(fallback.querySelector('button')?.textContent).toBe('Native confirm');
});

it('owns the form-level error above the passkey without duplicating the native alert', () => {
    const { target, mount } = setup(true, true, { errors: ['Confirmation is not available.'] });
    mount();
    const banner = document.querySelector('[data-auth-confirm-feedback-react]')!;
    expect(banner.hasAttribute('hidden')).toBe(false);
    expect(banner.querySelector('[role=alert] li')?.textContent).toBe('Confirmation is not available.');
    expect(banner.nextElementSibling?.matches('[data-passkey-confirmation]')).toBe(true);
    expect(document.querySelector('[data-auth-confirm-feedback-fallback]')).toBeNull();
    expect(target.querySelectorAll('.ui-field-error')).toHaveLength(1);
});

it.each([
    { action: '/login' }, { csrf: 'wrong-csrf' }, { action: 'https://other.example/confirm' },
])('will not replace an unmatched or external form', (overrides) => {
    const { target, fallback, mount } = setup(false, false, overrides);
    mount();
    expect(target.hidden).toBe(true);
    expect(fallback.isConnected).toBe(true);
});
