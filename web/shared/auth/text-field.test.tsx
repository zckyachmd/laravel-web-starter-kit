import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountAuthTextField } from './text-field';

function setup() {
    document.body.innerHTML = `<form method="post" action="/login">
        <input type="hidden" name="_token" value="csrf-fixture">
        <div data-auth-field-fallback class="auth-field">
            <div class="auth-field__heading"><label class="ui-label" for="auth-login">Nama pengguna atau email</label></div>
            <input id="auth-login" name="login" value="reviewer@example.test" autocomplete="username" required
                aria-invalid="true" aria-describedby="auth-login-error">
            <small id="auth-login-error">Periksa lagi.</small>
        </div>
        <div data-auth-text-field="login" hidden></div>
        <input id="secret" type="password" name="password" autocomplete="current-password" required>
    </form>`;
    return {
        form: document.querySelector('form')!,
        input: document.querySelector<HTMLInputElement>('#auth-login')!,
        target: document.querySelector<HTMLElement>('[data-auth-text-field]')!,
        password: document.querySelector('#secret'),
    };
}

afterEach(() => document.body.replaceChildren());

it('keeps one native identity input, error association, form action, token and password control', () => {
    const { form, target, password } = setup();

    act(() => mountAuthTextField(target));

    const inputs = form.querySelectorAll<HTMLInputElement>('[name="login"]');
    expect(inputs).toHaveLength(1);
    expect(inputs[0].value).toBe('reviewer@example.test');
    expect(inputs[0].autocomplete).toBe('username');
    expect(inputs[0].required).toBe(true);
    expect(inputs[0].getAttribute('aria-describedby')).toBe('auth-login-error');
    expect(form.querySelector('#auth-login-error')?.textContent).toBe('Periksa lagi.');
    expect(form.querySelector<HTMLLabelElement>('label')?.control).toBe(inputs[0]);
    expect(form.querySelector('#secret')).toBe(password);
    expect(form.getAttribute('action')).toBe('/login');
    expect(new FormData(form).get('_token')).toBe('csrf-fixture');
    expect(new FormData(form).get('login')).toBe('reviewer@example.test');
});

it('does not switch an identity field if the user has focused it', () => {
    const { input, target } = setup();
    input.focus();

    act(() => mountAuthTextField(target));

    expect(document.activeElement).toBe(input);
    expect(target.hidden).toBe(true);
});

it('leaves a value inserted by autofill or typing in the original field', () => {
    const { form, input, target } = setup();
    input.value = 'edited@example.test';

    act(() => mountAuthTextField(target));

    expect(target.hidden).toBe(true);
    expect(new FormData(form).get('login')).toBe('edited@example.test');
});
