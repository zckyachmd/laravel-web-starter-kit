import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button } from '../../shared/ui/button';
import { PasswordInput } from '../../shared/ui/input';

type ConfirmPasswordProps = {
    label: string;
    submit: string;
    error?: string;
    language: 'en' | 'id';
    passkeyEnabled: boolean;
    passkeyReady: boolean;
};

function ConfirmPassword({ label, submit, error, language, passkeyEnabled, passkeyReady }: ConfirmPasswordProps) {
    return <>
        <div className="auth-field">
            <label htmlFor="auth-password" className="ui-label">{label}</label>
            <PasswordInput id="auth-password" name="password" autoComplete="current-password" required language={language}
                aria-invalid={error ? true : undefined} aria-describedby={error ? 'auth-password-error' : undefined} />
            {error && <div id="auth-password-error" className="ui-alert ui-alert--danger" role="alert">
                <div className="ui-alert__content">{error}</div>
            </div>}
        </div>
        <Button type="submit" variant={passkeyReady ? 'outline' : 'primary'} className="ui-button--lg w-full"
            data-password-fallback={passkeyEnabled ? '' : undefined}>{submit}</Button>
    </>;
}

export function mountConfirmPassword(target: HTMLElement) {
    const form = target.closest('form');
    const fallback = target.previousElementSibling;
    if (!(fallback instanceof HTMLElement) || !fallback.hasAttribute('data-auth-confirm-password-fallback') ||
        !form || form.method !== 'post' || fallback.contains(document.activeElement)) return;

    const input = fallback.querySelector<HTMLInputElement>('input[name=password]');
    const button = fallback.querySelector<HTMLButtonElement>('button[type=submit]');
    const label = fallback.querySelector('label[for=auth-password]')?.textContent?.trim();
    const submit = button?.textContent?.trim();
    if (!input || input.type !== 'password' || input.value || input.form !== form || button?.form !== form ||
        !label || !submit) return;

    const passkey = form.previousElementSibling;
    const passkeyEnabled = passkey instanceof HTMLElement && passkey.hasAttribute('data-passkey-confirmation');
    const passkeyReady = passkeyEnabled && !passkey.hidden;
    const language = document.documentElement.lang === 'id' ? 'id' : 'en';
    const error = fallback.querySelector('#auth-password-error')?.textContent?.trim();
    const root = createRoot(target);
    flushSync(() => root.render(<ConfirmPassword {...{ label, submit, error, language, passkeyEnabled, passkeyReady }} />));
    if (!target.querySelector('button[type=submit]')) return;

    fallback.remove();
    target.hidden = false;
}
