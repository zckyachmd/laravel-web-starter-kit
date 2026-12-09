import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountVerifyEmail } from './verify-email';

function setup(sent = false) {
    document.body.innerHTML = `<div data-auth-verify-email-fallback>
        ${sent ? '<div class="ui-alert--info" data-auth-verify-email-note>New link sent. Check spam.</div>'
        : '<div data-auth-verify-email-note>Check spam.</div>'}
        <form class="auth-form" action="/email/verification-notification" method="post">
            <input type="hidden" name="_token" value="fixture-csrf">
            <button type="submit">Resend verification link</button>
        </form>
        <form class="auth-footer" action="/logout" method="post">
            <input type="hidden" name="_token" value="fixture-csrf">
            <button type="submit">Sign out</button>
        </form>
    </div><div data-auth-verify-email-react hidden></div>`;
    return {
        fallback: document.querySelector<HTMLElement>('[data-auth-verify-email-fallback]')!,
        target: document.querySelector<HTMLElement>('[data-auth-verify-email-react]')!,
    };
}

afterEach(() => document.body.replaceChildren());

it('uses the localized server-provided copy and preserves both native POST forms', () => {
    const { fallback, target } = setup();
    act(() => mountVerifyEmail(target));

    expect(fallback.isConnected).toBe(false);
    expect(target.hidden).toBe(false);
    expect(Array.from(target.querySelectorAll('form'), (form) => [
        new URL(form.action).pathname, form.method, new FormData(form).get('_token'), form.querySelector('button')?.textContent,
    ])).toEqual([
        ['/email/verification-notification', 'post', 'fixture-csrf', 'Resend verification link'],
        ['/logout', 'post', 'fixture-csrf', 'Sign out'],
    ]);
    expect(Array.from(target.querySelectorAll('[role=status]'), (notice) => notice.textContent)).toEqual(['Check spam.']);
});

it('only displays sent feedback when the server rendered it', () => {
    const { target } = setup(true);
    act(() => mountVerifyEmail(target));
    expect(Array.from(target.querySelectorAll('[role=status]'), (notice) => notice.textContent)).toEqual(['New link sent. Check spam.']);
    expect(target.querySelector('[role=status]')?.classList.contains('ui-alert--info')).toBe(true);
});

it('does not replace the native notice if keyboard focus has already entered its controls', () => {
    const { fallback, target } = setup();
    const button = fallback.querySelector('button')!;
    button.focus();

    act(() => mountVerifyEmail(target));

    expect(fallback.isConnected).toBe(true);
    expect(target.hidden).toBe(true);
    expect(document.activeElement).toBe(button);
});
