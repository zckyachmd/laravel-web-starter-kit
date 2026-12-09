import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountConfirmPassword } from './confirm-password';

function setup(passkey = false, error = false) {
    document.body.innerHTML = `${passkey ? '<div data-passkey-confirmation>Passkey</div>' : ''}
        <form method="post" action="/user/confirm-password">
            <input type="hidden" name="_token" value="fixture-csrf">
            <div data-auth-confirm-password-fallback>
                <label for="auth-password">Password</label>
                <input name="password" id="auth-password" type="password" autocomplete="current-password" required>
                ${error ? '<div id="auth-password-error">Password is incorrect.</div>' : ''}
                <button type="submit">Confirm</button>
            </div>
            <div data-auth-confirm-password-react hidden></div>
        </form>`;
    return document.querySelector<HTMLElement>('[data-auth-confirm-password-react]')!;
}

afterEach(() => document.body.replaceChildren());

it('keeps Fortify’s form, posted password name, CSRF input, and native submission', () => {
    const target = setup();
    const form = target.closest('form')!;
    act(() => mountConfirmPassword(target));

    expect(target.hidden).toBe(false);
    expect(form.getAttribute('action')).toBe('/user/confirm-password');
    expect(form.querySelectorAll('[name=password]')).toHaveLength(1);
    expect(new FormData(form).get('_token')).toBe('fixture-csrf');
    expect(form.querySelector('[name=password]')?.getAttribute('autocomplete')).toBe('current-password');
    expect(target.querySelector('button[type=submit]')?.classList.contains('ui-button--primary')).toBe(true);
});

it('uses the shared inline field error and keeps password as fallback when a passkey is ready', () => {
    const target = setup(true, true);
    act(() => mountConfirmPassword(target));

    expect(target.querySelector('button[type=submit]')?.classList.contains('ui-button--outline')).toBe(true);
    const error = target.querySelector('[role=alert]');
    expect(error?.textContent).toBe('Password is incorrect.');
    expect(error?.classList.contains('ui-field-error')).toBe(true);
    expect(error?.closest('.auth-field')?.contains(target.querySelector('input'))).toBe(true);
    expect(target.querySelector('input')?.getAttribute('aria-describedby')).toContain('auth-password-error');
});

it('does not replace a field that already has focus or a password filled', () => {
    const target = setup();
    const input = document.querySelector<HTMLInputElement>('[name=password]')!;
    input.focus();
    act(() => mountConfirmPassword(target));
    expect(target.hidden).toBe(true);
    input.blur();
    input.value = 'fixture-kept';
    act(() => mountConfirmPassword(target));
    expect(target.hidden).toBe(true);
});
