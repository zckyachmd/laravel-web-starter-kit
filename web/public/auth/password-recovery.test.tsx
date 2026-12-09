import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountRecoveryControls } from './password-recovery';

const data = {
    screen: 'reset-password',
    language: 'en',
    fields: {
        new_password: { label: 'New password', hint: 'Long password' },
        password_confirmation: { label: 'Confirm password', error: 'Values must match' },
    },
    submitLabel: 'Save password',
};

function setup(screen: 'forgot-password' | 'reset-password' = 'reset-password', script = JSON.stringify(data)) {
    const isReset = screen === 'reset-password';

    document.body.innerHTML = `<form method="post" action="/${screen}"><input type="hidden" name="_token" value="csrf-fixture">
        ${isReset ? '<input type="hidden" name="token" value="fixture-only"><input type="email" name="email" value="fixture@example.test" readonly>' : ''}
        <div data-password-recovery-fallback>
            ${isReset ? '<input id="auth-new_password" name="password" type="password"><input id="auth-password_confirmation" name="password_confirmation" type="password">'
                : '<input id="auth-email" name="email" type="email">'}
            <button type="submit">Native label</button>
        </div>
        <div data-password-recovery-controls="${screen}" hidden></div>
        <script type="application/json" id="password-recovery-data"></script></form>`;

    const form = document.querySelector('form')!;
    const target = form.querySelector<HTMLElement>('[data-password-recovery-controls]')!;
    const fallback = form.querySelector<HTMLElement>('[data-password-recovery-fallback]')!;
    const handoff = form.querySelector<HTMLScriptElement>('#password-recovery-data')!;
    handoff.textContent = script;
    return { form, target, fallback, handoff };
}

afterEach(() => document.body.replaceChildren());

it('mounts localized reset controls and preserves the native read-only email and hidden inputs', () => {
    const { form, target, fallback, handoff } = setup();
    const email = form.querySelector<HTMLInputElement>('[name=email]')!;
    const token = form.querySelector('[name=token]');
    act(() => mountRecoveryControls(target, fallback, handoff));

    expect(target.hidden).toBe(false);
    expect(handoff.isConnected).toBe(false);
    expect(form.querySelector('[name=email]')).toBe(email);
    expect(form.querySelector('[name=token]')).toBe(token);
    expect(email.readOnly).toBe(true);
    expect(new FormData(form).get('email')).toBe('fixture@example.test');
    expect(new FormData(form).get('token')).toBe('fixture-only');
    expect(new FormData(form).get('_token')).toBe('csrf-fixture');
    expect(form.querySelectorAll('[name=password]')).toHaveLength(1);
    expect(form.querySelector('input[name=password]')?.getAttribute('aria-describedby')).toContain('auth-new_password-hint');
    expect(form.querySelector('input[name=password_confirmation]')?.getAttribute('aria-invalid')).toBe('true');
    expect(form.querySelector('#auth-password_confirmation-error.ui-field-error[role=alert]')?.textContent).toBe('Values must match');
    expect(form.querySelector('label[for=auth-new_password]')?.textContent).toBe('New password');
    expect(form.querySelector<HTMLButtonElement>('button[type=submit]')?.form).toBe(form);
    expect(form.querySelector('button[type=submit]')?.textContent).toBe('Save password');
});

it('mounts the forgot email control from handoff and never replays supplied values', () => {
    const { target, fallback, handoff } = setup('forgot-password', JSON.stringify({
        screen: 'forgot-password', language: 'id', submitLabel: 'Minta tautan',
        fields: { email: { label: 'Alamat email', value: 'ignore@example.test' } },
    }));
    act(() => mountRecoveryControls(target, fallback, handoff));
    expect(target.hidden).toBe(false);
    expect(target.querySelector('label')?.textContent).toBe('Alamat email');
    expect(target.querySelector('input')?.value).toBe('');
    expect(target.querySelector('button')?.textContent).toBe('Minta tautan');
});

it('keeps focused and already populated native controls in place', () => {
    const { target, fallback, handoff } = setup();
    const password = fallback.querySelector('input')!;
    password.focus();
    act(() => mountRecoveryControls(target, fallback, handoff));
    expect(target.hidden).toBe(true);
    password.blur();
    password.value = 'already entered';
    act(() => mountRecoveryControls(target, fallback, handoff));
    expect(target.hidden).toBe(true);
    expect(password.isConnected).toBe(true);
});

it('leaves the native form for a bad payload or the wrong screen', () => {
    for (const invalid of ['{', JSON.stringify({ ...data, screen: 'forgot-password' }),
        JSON.stringify({ ...data, fields: {} })]) {
        const { target, fallback, handoff } = setup('reset-password', invalid);
        act(() => mountRecoveryControls(target, fallback, handoff));
        expect(target.hidden).toBe(true);
        expect(fallback.isConnected).toBe(true);
    }
});
