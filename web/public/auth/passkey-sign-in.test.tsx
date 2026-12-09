import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountPasskeySignIn } from './passkey-sign-in';

function fixture(bound: boolean) {
    document.body.innerHTML = `
        <form method="post" data-passkey-form data-mode="login" ${bound ? 'data-passkey-login-bound' : ''}>
            <input type="hidden" name="_token" value="fixture-csrf">
            <p data-passkey-login-error role="alert" hidden></p>
            <button type="submit" ${bound ? '' : 'disabled'}>Continue with a passkey</button>
            <p role="status"></p>
            <div data-auth-passkey-sign-in hidden></div>
        </form>`;
    const form = document.querySelector('form')!;
    const target = form.querySelector<HTMLElement>('[data-auth-passkey-sign-in]')!;
    const button = form.querySelector('button')!;
    return { form, target, button };
}

const ready = { disabled: false, pending: false, status: '', error: '' };
function publish(form: HTMLFormElement, state = ready) {
    act(() => form.dispatchEvent(new CustomEvent('passkey-login-presentation', { detail: state })));
}

afterEach(() => document.body.replaceChildren());

it('waits for the native form binding, then renders waiting and the cancellation alert before the retry button', () => {
    const { form, target, button: fallback } = fixture(false);
    act(() => mountPasskeySignIn(target));
    expect(target.hidden).toBe(true);
    expect(fallback.isConnected).toBe(true);
    fallback.disabled = false;
    publish(form);

    expect(target.hidden).toBe(false);
    const button = target.querySelector('button')!;
    expect(button.form).toBe(form);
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
    const { target, button } = fixture(true);
    button.focus();
    act(() => mountPasskeySignIn(target));
    expect(document.activeElement).toBe(button);
    expect(target.hidden).toBe(true);
});
