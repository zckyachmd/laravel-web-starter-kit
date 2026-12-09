import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountConfirmPassword } from './confirm-password';

function setup(passkey = false, error = false) {
    document.body.innerHTML = `${passkey ? '<div data-passkey-confirmation>Passkey</div>' : ''}
        <form method="post" action="/user/confirm-password">
            <input type="hidden" name="_token" value="fixture-csrf">
            <div data-auth-confirm-password-fallback>
                <label for="auth-password">Native password</label>
                <input name="password" id="auth-password" type="password" autocomplete="current-password" required>
                ${error ? '<div id="auth-password-error">Native error</div>' : ''}
                <button type="submit">Native confirm</button>
            </div>
            <div data-auth-confirm-password-react hidden></div>
            <script type="application/json">
                ${JSON.stringify({ label: 'Password', submit: 'Confirm', error: error ? 'Password is incorrect.' : null, language: 'en', passkeyEnabled: passkey })}
            </script>
        </form>`;
    const target = document.querySelector<HTMLElement>('[data-auth-confirm-password-react]')!;
    const fallback = document.querySelector<HTMLElement>('[data-auth-confirm-password-fallback]')!;
    const script = document.querySelector<HTMLScriptElement>('script[type="application/json"]')!;
    const mount = () => act(() => mountConfirmPassword(target, fallback, script));
    return { target, fallback, script, mount };
}

afterEach(() => document.body.replaceChildren());

it('keeps Fortify’s form, posted password name, CSRF input, and native submission', () => {
    const { target, mount } = setup();
    const form = target.closest('form')!;
    mount();

    expect(target.hidden).toBe(false);
    expect(form.getAttribute('action')).toBe('/user/confirm-password');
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
    expect(error?.closest('.auth-field')?.contains(target.querySelector('input'))).toBe(true);
    expect(target.querySelector('input')?.getAttribute('aria-describedby')).toContain('auth-password-error');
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
