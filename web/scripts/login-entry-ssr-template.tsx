import { renderToStaticMarkup } from 'react-dom/server';
import { EntryScreen } from '../public/auth/entry-form';

// One structural superset per locale; Laravel prunes or binds only the known slots.
export function buildLoginBodyTemplates() {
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
