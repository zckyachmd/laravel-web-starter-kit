import { renderToStaticMarkup } from 'react-dom/server';
import { EntryScreen } from '../public/auth/entry-form';

export const fixtures = {
    ready: {
        identifier: '',
        csrf: 'synthetic-static-csrf',
    },
    rejected: {
        identifier: 'fixture<&"mail@example.test',
        error: 'Coba lagi. <img src=x onerror=fixture>',
        csrf: 'synthetic-static-rejected-csrf',
    },
} as const;

export function buildLoginFixtures() {
    return {
        ready: renderToStaticMarkup(<EntryScreen language="en" submitLabel="Sign in" rememberLabel="Remember me"
            action="/login" csrf={fixtures.ready.csrf} errors={[]} errorHeading="Check the fields"
            fields={[
                { id: 'auth-login', name: 'login', type: 'text', autoComplete: 'username', label: 'Email or username' },
                { id: 'auth-password', name: 'password', type: 'password', autoComplete: 'current-password', label: 'Password' },
            ]} />),
        rejected: renderToStaticMarkup(<EntryScreen language="id" submitLabel="Masuk" rememberLabel="Ingat saya"
            action="/login" csrf={fixtures.rejected.csrf} errors={[]} errorHeading="Periksa isian"
            passkey={{ href: '/login/passkey', label: 'Masuk dengan passkey' }}
            navigation={{ href: '/register', label: 'Daftar', prompt: 'Belum punya akun?' }}
            fields={[
                { id: 'auth-login', name: 'login', type: 'text', autoComplete: 'username', label: 'Email atau nama pengguna',
                    defaultValue: fixtures.rejected.identifier, error: fixtures.rejected.error },
                { id: 'auth-password', name: 'password', type: 'password', autoComplete: 'current-password', label: 'Kata sandi',
                    link: { href: '/forgot-password', label: 'Lupa kata sandi?' } },
            ]} />),
    };
}

// One test-only structural superset per locale; PHP prunes or binds known optional slots.
export function buildLoginBridgeFixtures() {
    const templates: Record<string, string> = {};
    for (const language of ['en', 'id'] as const) {
        templates[language] = renderToStaticMarkup(
            <EntryScreen language={language} submitLabel="submit-slot" rememberLabel="remember-slot"
                action="/login" csrf="csrf-slot" status="status-slot" errors={[]} errorHeading="form-errors-slot"
                passkey={{ href: '/login/passkey', label: 'passkey-slot' }}
                navigation={{ href: '/register', label: 'register-slot', prompt: 'register-prompt-slot' }}
                fields={[
                    { id: 'auth-login', name: 'login', type: 'text', autoComplete: 'username',
                        label: 'identifier-label-slot', error: 'identifier-error-slot' },
                    { id: 'auth-password', name: 'password', type: 'password', autoComplete: 'current-password',
                        label: 'password-label-slot', link: { href: '/forgot-password', label: 'forgot-slot' } },
                ]} />,
        );
    }
    return templates;
}
