import { act, fireEvent } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountChallengeControls } from './login-challenge';

function setup(name: 'code' | 'recovery_code') {
    document.body.innerHTML = `<form method="post" action="/two-factor-challenge">
        <input type="hidden" name="_token" value="csrf-fixture">
        <div data-auth-challenge-fallback>
          <label for="auth-${name}">Authentication code</label>
          <input id="auth-${name}" name="${name}" type="text" required>
          <small id="auth-${name}-hint">Enter an unused code.</small>
          <small id="auth-${name}-error">Check the code and try again.</small>
          <button type="submit">Verify</button>
        </div>
        <div data-auth-challenge-controls hidden></div>
    </form>`;

    return {
        form: document.querySelector('form')!,
        fallback: document.querySelector<HTMLInputElement>('input:not([type=hidden])')!,
        target: document.querySelector<HTMLElement>('[data-auth-challenge-controls]')!,
    };
}

afterEach(() => document.body.replaceChildren());

it('uses six decorative cells and one native OTP input with paste and caret synchronization', () => {
    const { form, target } = setup('code');
    act(() => mountChallengeControls(target));

    const input = form.querySelector<HTMLInputElement>('input[name=code]')!;
    const cells = target.querySelector('.auth-otp__slots')!;
    expect(cells.children).toHaveLength(6);
    expect(cells.getAttribute('aria-hidden')).toBe('true');
    expect(input.autocomplete).toBe('one-time-code');
    expect(input.inputMode).toBe('numeric');
    expect(document.activeElement).toBe(document.body);
    expect(target.querySelectorAll('input')).toHaveLength(1);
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
    const { form, target } = setup('recovery_code');
    act(() => mountChallengeControls(target));
    const input = form.querySelector<HTMLInputElement>('input[name=recovery_code]')!;
    expect(input.value).toBe('');
    expect(input.maxLength).toBe(64);
    expect(target.querySelector('[role=alert]')?.textContent).toBe('Check the code and try again.');
    expect(form.querySelector<HTMLButtonElement>('button[type=submit]')?.form).toBe(form);
});

it('keeps a focused or already populated native fallback rather than replacing it', () => {
    const { fallback, target } = setup('code');
    fallback.focus();
    act(() => mountChallengeControls(target));
    expect(target.hidden).toBe(true);
    fallback.blur();
    fallback.value = '123456';
    act(() => mountChallengeControls(target));
    expect(target.hidden).toBe(true);
    expect(fallback.isConnected).toBe(true);
});
