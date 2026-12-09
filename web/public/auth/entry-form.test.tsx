import { act, fireEvent, screen } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountAuthEntry } from './entry-form';

const loginPage = {
    screen: 'login',
    language: 'en',
    fields: {
        login: { label: 'Login', value: 'example', hint: null, error: 'Check your username.', link: null },
        password: { label: 'Password', value: 'must never render', hint: null, error: null,
            link: { url: '/forgot-password', label: 'Forgot password?' } },
    },
    rememberLabel: 'Remember me',
    submitLabel: 'Sign in',
    action: '/login',
    csrf: 'synthetic-fixture',
    status: 'Your password was updated.',
    errors: ['Check this form.'],
    errorHeading: 'Fix the following.',
    passkey: { url: '/login/passkey', label: 'Sign in with a passkey' },
    navigation: { url: '/register', label: 'Create account', prompt: 'New here?' },
};

function fixture(data: unknown = loginPage) {
    document.body.innerHTML = `<div data-auth-entry-fallback>
      <form class="auth-form" method="post" action="/login">
        <input type="hidden" name="_token" value="synthetic-fixture">
        <div class="auth-field">
          <label for="auth-login">Native login label</label>
          <input id="auth-login" name="login" value="example" autocomplete="username" required>
        </div>
        <div class="auth-field">
          <label for="auth-password">Password</label>
          <input id="auth-password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <label><input name="remember" type="checkbox" value="1">Remember me</label>
        <button type="submit">Sign in</button>
      </form>
      </div>
      <div data-auth-entry="login" hidden></div>
      <script type="application/json"></script>`;
    const fallback = document.querySelector<HTMLElement>('[data-auth-entry-fallback]')!;
    const target = document.querySelector<HTMLElement>('[data-auth-entry]')!;
    const script = document.querySelector('script')!;
    script.textContent = JSON.stringify(data);
    return {
        form: document.querySelector('form')!, target, fallback, script,
        mount: () => act(() => mountAuthEntry(target, fallback, script)),
        login: document.querySelector<HTMLInputElement>('#auth-login')!,
        password: document.querySelector<HTMLInputElement>('#auth-password')!,
        remember: document.querySelector<HTMLInputElement>('input[name=remember]')!,
    };
}

afterEach(() => document.body.replaceChildren());

it('preserves the browser submission contract, field error and only one password recovery link', () => {
    const { target, fallback, script, mount } = fixture();
    mount();
    expect(fallback.isConnected).toBe(false);
    expect(script.isConnected).toBe(false);

    expect(target.hidden).toBe(false);
    const form = target.querySelector('form')!;
    expect(form.getAttribute('action')).toBe('/login');
    expect(form.method).toBe('post');
    expect(document.querySelectorAll('form')).toHaveLength(1);
    expect(target.firstElementChild?.textContent).toBe('Your password was updated.');
    expect(target.querySelector('[role=alert]')?.nextElementSibling).toBe(form);
    expect(screen.getByRole('link', { name: 'Sign in with a passkey' }).getAttribute('href')).toBe('/login/passkey');
    expect(screen.getByRole('link', { name: 'Create account' }).closest('.auth-footer')?.textContent).toBe('New here?Create account');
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
    const { login, target, mount } = fixture();
    login.focus();
    mount();

    expect(document.activeElement).toBe(login);
    expect(target.hidden).toBe(true);
});

it('leaves a credential value inserted by the browser in its original input', () => {
    const { password, target, mount } = fixture();
    password.value = 'synthetic credential';
    mount();

    expect(target.hidden).toBe(true);
    expect(document.querySelector('#auth-password')).toBe(password);
});

it('leaves a Remember selection made before the React module arrives', () => {
    const { remember, target, mount } = fixture();
    remember.checked = true;
    mount();

    expect(target.hidden).toBe(true);
    expect(remember.checked).toBe(true);
});

it('renders registration native fields and never uses payload password values', () => {
    const { form, target, mount } = fixture({
        ...loginPage, screen: 'register', language: 'id', rememberLabel: null, submitLabel: 'Daftar',
        passkey: null, status: null, errors: [], navigation: null, action: '/register',
        fields: {
            name: { label: 'Nama', value: 'Test Name', link: null },
            username: { label: 'Nama pengguna', value: '<script>', link: null },
            email: { label: 'Email', value: 'fixture@example.test', link: null },
            new_password: { label: 'Kata sandi', value: 'omitted', link: null, hint: 'Min. 12 karakter', error: 'Koreksi kata sandi.' },
            password_confirmation: { label: 'Konfirmasi', value: 'omitted too', link: null },
        },
    });
    target.dataset.authEntry = 'register';
    form.action = '/register';
    form.innerHTML = `
      <input type="hidden" name="_token" value="synthetic-fixture">
      <input id="auth-name" name="name" type="text">
      <input id="auth-username" name="username" type="text">
      <input id="auth-email" name="email" type="email">
      <input id="auth-new_password" name="password" type="password">
      <input id="auth-password_confirmation" name="password_confirmation" type="password">`;
    mount();

    expect(target.hidden).toBe(false);
    expect(screen.getByRole('button', { name: 'Daftar' })).toBeDefined();
    expect(screen.getByRole('alert').textContent).toBe('Koreksi kata sandi.');
    expect(screen.getByLabelText('Kata sandi').getAttribute('aria-describedby')?.split(' ')).toEqual(expect.arrayContaining(['auth-new_password-hint', 'auth-new_password-error']));
    expect(screen.queryByRole('link', { name: 'Sign in with a passkey' })).toBeNull();
    expect(screen.queryByRole('status')).toBeNull();
    const fields = new FormData(target.querySelector('form')!);
    expect(fields.get('username')).toBe('<script>');
    expect(fields.get('password')).toBe('');
    expect(fields.get('password_confirmation')).toBe('');
    expect(fields.has('remember')).toBe(false);
});

it.each([
    null,
    { ...loginPage, fields: {} },
    { ...loginPage, action: '/register' },
    { ...loginPage, action: 'https://other.example/login' },
    { ...loginPage, csrf: 'wrong-token' },
    { ...loginPage, fields: { ...loginPage.fields, password: { ...loginPage.fields.password, link: { url: '//other.example/forgot', label: 'Link' } } } },
])('keeps the native form if page data is incomplete or external', (data) => {
    const { target, fallback, mount } = fixture(data);
    mount();
    expect(target.hidden).toBe(true);
    expect(fallback.isConnected).toBe(true);
});
