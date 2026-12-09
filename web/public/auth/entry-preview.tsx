import { createRoot } from 'react-dom/client';
import { EntryFields } from './entry-form';

const copy = {
    en: {
        login: 'Sign in', register: 'Create an account', identifier: 'Email or username',
        password: 'Password', name: 'Name', username: 'Username', email: 'Email',
        confirmation: 'Confirm password', remember: 'Remember me', label: 'Read-only preview',
        notice: 'Controls are disabled. This preview does not sign in or create accounts.',
    },
    id: {
        login: 'Masuk', register: 'Buat akun', identifier: 'Email atau nama pengguna',
        password: 'Kata sandi', name: 'Nama', username: 'Nama pengguna', email: 'Email',
        confirmation: 'Konfirmasi kata sandi', remember: 'Ingat saya', label: 'Pratinjau hanya baca',
        notice: 'Isian dinonaktifkan. Pratinjau ini tidak bisa dipakai untuk masuk atau membuat akun.',
    },
};

const path = '/__preview/auth';
const language = new URLSearchParams(location.search).get('lang') === 'id' ? 'id' : 'en';
const text = copy[language];
const login = location.pathname === path + '/login';
const title = login ? text.login : text.register;
const href = (screen: 'login' | 'register') => `${path}/${screen}?lang=${language}`;
const field = (name: string, label: string, type = 'text') => ({
    id: `preview-${name}`, name, label, type, autoComplete: 'off',
});

document.documentElement.lang = language;
document.title = `${title} | ${text.label}`;
const target = document.getElementById('auth-preview');
if (target) {
    createRoot(target).render(<>
        <h1>{title}</h1>
        <p id="preview-notice">{text.notice}</p>
        <fieldset disabled aria-describedby="preview-notice">
            <legend>{text.label}</legend>
            <EntryFields language={language} submitLabel={title} rememberLabel={login ? text.remember : undefined}
                fields={login
                    ? [field('login', text.identifier), field('password', text.password, 'password')]
                    : [field('name', text.name), field('username', text.username), field('email', text.email, 'email'),
                        field('password', text.password, 'password'), field('password_confirmation', text.confirmation, 'password')]} />
        </fieldset>
        <a href={href(login ? 'register' : 'login')}>{login ? text.register : text.login}</a>
    </>);
}
