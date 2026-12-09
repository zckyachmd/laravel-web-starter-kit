import { act, fireEvent, screen } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountAuthEntry } from './entry-form';

function fixture() {
    document.body.innerHTML = `<form method="post" action="/login">
      <input type="hidden" name="_token" value="synthetic-fixture">
      <div data-auth-entry-fallback>
        <div class="auth-field">
          <label for="auth-login">Login</label>
          <input id="auth-login" name="login" value="example" autocomplete="username" required>
          <small id="auth-login-error">Check your username.</small>
        </div>
        <div class="auth-field">
          <label for="auth-password">Password</label>
          <a class="auth-text-link" href="/forgot-password">Forgot password?</a>
          <input id="auth-password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <label><input name="remember" type="checkbox" value="1">Remember me</label>
        <button type="submit">Sign in</button>
      </div>
      <div data-auth-entry="login" hidden></div>
    </form>`;
    return {
        form: document.querySelector('form')!,
        target: document.querySelector<HTMLElement>('[data-auth-entry]')!,
        login: document.querySelector<HTMLInputElement>('#auth-login')!,
        password: document.querySelector<HTMLInputElement>('#auth-password')!,
        remember: document.querySelector<HTMLInputElement>('input[name=remember]')!,
    };
}

afterEach(() => document.body.replaceChildren());

it('preserves the browser submission contract, field error and only one password recovery link', () => {
    const { form, target } = fixture();
    act(() => mountAuthEntry(target));

    expect(target.hidden).toBe(false);
    expect(form.getAttribute('action')).toBe('/login');
    expect(form.querySelectorAll('input[name=password]')).toHaveLength(1);
    expect(screen.getByLabelText('Login').getAttribute('aria-describedby')).toBe('auth-login-error');
    expect(screen.getByRole('link', { name: 'Forgot password?' }).closest('.auth-field')?.querySelector('#auth-password')).not.toBeNull();

    fireEvent.click(screen.getByLabelText('Remember me'));
    const data = new FormData(form);
    expect(data.get('_token')).toBe('synthetic-fixture');
    expect(data.get('login')).toBe('example');
    expect(data.get('password')).toBe('');
    expect(data.get('remember')).toBe('1');
});

it('does not replace focused controls or take focus on arrival', () => {
    const { login, target } = fixture();
    login.focus();
    act(() => mountAuthEntry(target));

    expect(document.activeElement).toBe(login);
    expect(target.hidden).toBe(true);
});

it('leaves a credential value inserted by the browser in its original input', () => {
    const { password, target } = fixture();
    password.value = 'synthetic credential';
    act(() => mountAuthEntry(target));

    expect(target.hidden).toBe(true);
    expect(document.querySelector('#auth-password')).toBe(password);
});

it('leaves a Remember selection made before the React module arrives', () => {
    const { remember, target } = fixture();
    remember.checked = true;
    act(() => mountAuthEntry(target));

    expect(target.hidden).toBe(true);
    expect(remember.checked).toBe(true);
});
