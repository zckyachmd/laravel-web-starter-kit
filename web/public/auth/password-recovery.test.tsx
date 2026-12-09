import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountRecoveryBody, mountRecoveryControls } from './password-recovery';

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

function setupBody(screen: 'forgot-sent' | 'reset-invalid' | 'reset-password', body: Record<string, unknown>) {
    document.body.innerHTML = '<div id="fallback"><div role="alert">Blade feedback</div></div><div id="body" hidden></div>'
        + '<div id="links-fallback"><a href="/login">Native back</a></div><div id="links" hidden></div>'
        + '<script type="application/json"></script>';
    const root = document.querySelector<HTMLElement>('#body')!;
    const fallback = document.querySelector<HTMLElement>('#fallback')!;
    const links = document.querySelector<HTMLElement>('#links')!;
    const linksFallback = document.querySelector<HTMLElement>('#links-fallback')!;
    const script = document.querySelector<HTMLScriptElement>('script')!;
    script.textContent = JSON.stringify({ screen, body: {
        status: null, message: null, errors: [], errorHeading: 'Check the form', request: null, back: null, ...body,
    } });
    const render = () => act(() => mountRecoveryBody(root, fallback, links, linksFallback, script));
    return { root, fallback, links, linksFallback, render };
}

it('shows server sent feedback once and keeps a native same-origin back link', () => {
    const { root, fallback, links, render } = setupBody('forgot-sent', {
        message: 'Check your spam folder.', back: { url: '/login', label: 'Back to sign in' },
    });
    render();
    expect(fallback.isConnected).toBe(false);
    expect(root.querySelector('[role=status]')?.textContent).toBe('Check your spam folder.');
    expect(document.querySelectorAll('[role=status]')).toHaveLength(1);
    expect(links.querySelector('a')?.getAttribute('href')).toBe('/login');
});

it('offers a new link on an invalid reset and leaves focus/native copy for an unsafe handoff', () => {
    const unsafe = setupBody('reset-invalid', { request: { url: 'https://example.test/forgot-password', label: 'Try again' } });
    unsafe.render();
    expect(unsafe.fallback.isConnected).toBe(true);
    expect(unsafe.root.hidden).toBe(true);

    const safe = setupBody('reset-invalid', { request: { url: '/forgot-password', label: 'Request a new link' } });
    const active = safe.linksFallback.querySelector('a')!;
    active.focus();
    safe.render();
    expect(document.activeElement).toBe(active);
    active.blur();
    safe.render();
    expect(safe.links.querySelector('a')?.getAttribute('href')).toBe('/forgot-password');
});

it('replaces native form-wide feedback with one alert without discarding native form state', () => {
    const { root, render } = setupBody('reset-password', { errors: ['Try again'] });
    render();
    expect(document.querySelectorAll('[role=alert]')).toHaveLength(1);
    expect(root.querySelector('li')?.textContent).toBe('Try again');
});
