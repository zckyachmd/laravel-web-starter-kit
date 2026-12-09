import { act, fireEvent } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountChallengeControls } from './login-challenge';

function setup(name: 'code' | 'recovery_code', raw?: string | Record<string, unknown>) {
    document.body.innerHTML = `<div data-auth-challenge-fallback>
      <form class="auth-form" method="post" action="/two-factor-challenge">
        <input type="hidden" name="_token" value="csrf-fixture">
        <label for="auth-${name}">Native fallback label</label>
        <input id="auth-${name}" name="${name}" type="text" required>
        <button type="submit">Verify</button>
      </form>
    </div>
    <div data-auth-challenge-controls hidden></div>
    <script type="application/json"></script>`;

    const fallback = document.querySelector<HTMLElement>('[data-auth-challenge-fallback]')!;
    const target = document.querySelector<HTMLElement>('[data-auth-challenge-controls]')!;
    const script = document.querySelector('script')!;
    script.textContent = typeof raw === 'string' ? raw : JSON.stringify({
        name, label: 'Authentication code', hint: 'Enter an unused code.', error: 'Check the code and try again.', submit: 'Verify code',
        action: '/two-factor-challenge', csrf: 'csrf-fixture', status: 'Continue here.', errors: ['Check the form.'],
        errorHeading: 'Fix the following.',
        navigation: { url: '/two-factor-challenge?method=recovery', ariaLabel: 'Verification method', label: 'Use a recovery code' },
        ...raw,
    });

    return {
        form: document.querySelector('form')!,
        fallback: document.querySelector<HTMLInputElement>('input:not([type=hidden])')!,
        target, script,
        mount: () => act(() => mountChallengeControls(target, fallback, script)),
    };
}

afterEach(() => document.body.replaceChildren());

it('uses six decorative cells and one native OTP input with paste and caret synchronization', () => {
    const { target, script, mount } = setup('code');
    mount();
    const form = target.querySelector('form')!;

    const input = form.querySelector<HTMLInputElement>('input[name=code]')!;
    const cells = target.querySelector('.auth-otp__slots')!;
    expect(script.isConnected).toBe(false);
    expect(target.querySelector('label')?.textContent).toBe('Authentication code');
    expect(target.querySelector('button')?.textContent).toBe('Verify code');
    expect(cells.children).toHaveLength(6);
    expect(cells.getAttribute('aria-hidden')).toBe('true');
    expect(input.autocomplete).toBe('one-time-code');
    expect(input.inputMode).toBe('numeric');
    expect(document.activeElement).toBe(document.body);
    expect(form.method).toBe('post');
    expect(form.getAttribute('action')).toBe('/two-factor-challenge');
    expect(target.querySelector('[role=status]')?.textContent).toBe('Continue here.');
    expect(target.querySelector('.ui-alert--danger')?.nextElementSibling).toBe(form);
    expect(target.querySelector('nav a')?.getAttribute('href')).toBe('/two-factor-challenge?method=recovery');
    expect(target.querySelectorAll('input:not([type=hidden])')).toHaveLength(1);
    expect(input.getAttribute('aria-describedby')).toBe('auth-code-hint auth-code-error');

    fireEvent.paste(input, { clipboardData: { getData: () => '123-456' } });
    expect(cells.textContent).toBe('123456');
    expect(new FormData(form).get('code')).toBe('123456');
    expect(new FormData(form).get('_token')).toBe('csrf-fixture');

    input.setSelectionRange(2, 2);
    fireEvent.keyUp(input, { key: 'ArrowLeft' });
    expect(cells.children[2].classList.contains('is-active')).toBe(true);
});

it('preserves the native recovery form and one accessible error without retaining a secret', () => {
    const { target, mount } = setup('recovery_code');
    mount();
    const form = target.querySelector('form')!;
    const input = form.querySelector<HTMLInputElement>('input[name=recovery_code]')!;
    expect(input.value).toBe('');
    expect(input.maxLength).toBe(64);
    expect(target.querySelector('#auth-recovery_code-error[role=alert]')?.textContent).toBe('Check the code and try again.');
    expect(form.querySelector<HTMLButtonElement>('button[type=submit]')?.form).toBe(form);
});

it('keeps a focused or already populated native fallback rather than replacing it', () => {
    const { fallback, target, mount } = setup('code');
    fallback.focus();
    mount();
    expect(target.hidden).toBe(true);
    fallback.blur();
    fallback.value = '123456';
    mount();
    expect(target.hidden).toBe(true);
    expect(fallback.isConnected).toBe(true);
});

it.each([
    '{', 'null', '{"name":"wrong"}',
    { name: 'recovery_code' }, { action: '/login' }, { csrf: 'wrong-token' },
    { navigation: { url: 'https://example.test/other', ariaLabel: 'Methods', label: 'Unavailable' } },
])('leaves the native form on an invalid or mismatched handoff', (raw) => {
    const { fallback, target, mount } = setup('code', raw);
    mount();
    expect(target.hidden).toBe(true);
    expect(fallback.isConnected).toBe(true);
});
