import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { hydrateRecoveryFeedback, hydrateRecoveryNavigation, mountRecoveryControls } from './password-recovery';

const field = (id: string, name: string, type: string, autocomplete: string, extra = '') => `
<div class="auth-field"><label for="${id}">${name}</label>
<input id="${id}" name="${name}" type="${type}" autocomplete="${autocomplete}" required>${extra}</div>`;

function setup() {
    document.body.innerHTML = `<form method="post" action="/reset-password"><input type="hidden" name="token" value="fixture-only">
        <input type="hidden" name="_token" value="csrf-fixture">
        <div data-password-recovery-fallback>
        ${field('auth-email', 'email', 'email', 'email')}
        ${field('auth-new_password', 'password', 'password', 'new-password', '<small id="auth-new_password-hint">Long password</small>')}
        ${field('auth-password_confirmation', 'password_confirmation', 'password', 'new-password',
            '<small id="auth-password_confirmation-error">Values must match</small>')}
        <button type="submit">Save password</button>
        </div><div data-password-recovery-controls hidden></div></form>`;

    return {
        form: document.querySelector('form')!,
        target: document.querySelector<HTMLElement>('[data-password-recovery-controls]')!,
        originalEmail: document.querySelector<HTMLInputElement>('input[name=email]')!,
    };
}

afterEach(() => document.body.replaceChildren());

it('mounts each reset control in the native form and preserves hidden inputs and error association', () => {
    const { form, target } = setup();
    form.querySelector<HTMLInputElement>('[name=email]')!.readOnly = true;
    form.querySelector<HTMLInputElement>('[name=email]')!.defaultValue = 'fixture@example.test';
    act(() => mountRecoveryControls(target));

    expect(form.querySelector<HTMLInputElement>('[name=email]')?.readOnly).toBe(true);
    expect(new FormData(form).get('email')).toBe('fixture@example.test');
    expect(target.hidden).toBe(false);
    expect(new FormData(form).get('token')).toBe('fixture-only');
    expect(new FormData(form).get('_token')).toBe('csrf-fixture');
    expect(form.querySelectorAll('[name=password]')).toHaveLength(1);
    expect(form.querySelector('input[name=password]')?.getAttribute('aria-describedby')).toContain('auth-new_password-hint');
    expect(form.querySelector('input[name=password_confirmation]')?.getAttribute('aria-invalid')).toBe('true');
    expect(form.querySelector('#auth-password_confirmation-error')?.classList.contains('ui-field-error')).toBe(true);
    expect(form.querySelector<HTMLButtonElement>('button[type=submit]')?.form).toBe(form);
});

it('keeps active or early edited inputs in the Blade fallback', () => {
    const { target, originalEmail } = setup();
    originalEmail.focus();
    act(() => mountRecoveryControls(target));
    expect(target.hidden).toBe(true);
    originalEmail.blur();
    originalEmail.value = 'early@example.test';
    act(() => mountRecoveryControls(target));
    expect(target.hidden).toBe(true);
    expect(originalEmail.isConnected).toBe(true);
});

it('keeps all server messages in the same form-error alert', () => {
    document.body.innerHTML = '<div role="alert"><div class="ui-alert__content"><p>Try again</p><ul><li>Invalid link</li><li>Request a new link</li></ul></div></div>';
    const alert = document.querySelector<HTMLElement>('[role=alert]')!;
    act(() => hydrateRecoveryFeedback(alert));
    expect(alert.querySelector('[data-password-recovery-ready] li')?.textContent).toBe('Invalid link');
    expect(alert.querySelectorAll('li')).toHaveLength(2);
});

it('hydrates sent feedback and keeps the genuine login link', () => {
    document.body.innerHTML = '<div role="status"><div class="ui-alert__content">Periksa folder spam.</div></div><div id="footer"><a href="/login">Kembali ke halaman masuk</a></div>';
    const alert = document.querySelector<HTMLElement>('[role=status]')!;
    const footer = document.querySelector<HTMLElement>('#footer')!;
    act(() => {
        hydrateRecoveryFeedback(alert);
        hydrateRecoveryNavigation(footer);
    });
    expect(alert.querySelector('[data-password-recovery-ready]')?.textContent).toBe('Periksa folder spam.');
    expect(footer.hasAttribute('data-password-recovery-ready')).toBe(true);
    expect(footer.querySelector('a')?.getAttribute('href')).toBe('/login');
});
