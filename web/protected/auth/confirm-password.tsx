import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button } from '../../shared/ui/button';
import { PasswordInput } from '../../shared/ui/input';

type ConfirmPasswordPageData = {
    label: string;
    submit: string;
    error: string | null;
    language: 'en' | 'id';
    passkeyEnabled: boolean;
};

function ConfirmPassword({ label, submit, error, language, passkeyEnabled, passkeyReady }: ConfirmPasswordPageData & { passkeyReady: boolean }) {
    return <>
        <div className="auth-field">
            <label htmlFor="auth-password" className="ui-label">{label}</label>
            <PasswordInput id="auth-password" name="password" autoComplete="current-password" required language={language}
                aria-invalid={error ? true : undefined} aria-describedby={error ? 'auth-password-error' : undefined} />
            {error && <small id="auth-password-error" className="ui-field-error" role="alert">{error}</small>}
        </div>
        <Button type="submit" variant={passkeyReady ? 'outline' : 'primary'} className="ui-button--lg w-full"
            data-password-fallback={passkeyEnabled ? '' : undefined}>{submit}</Button>
    </>;
}

function isText(value: unknown): value is string {
    return typeof value === 'string' && value.trim().length > 0;
}

function readPageData(script: HTMLScriptElement): ConfirmPasswordPageData | undefined {
    try {
        const data = JSON.parse(script.textContent ?? '') as Partial<ConfirmPasswordPageData> | null;

        if (data && isText(data.label) && isText(data.submit) && (data.error === null || isText(data.error))
            && (data.language === 'en' || data.language === 'id') && typeof data.passkeyEnabled === 'boolean') {
            return { label: data.label, submit: data.submit, error: data.error, language: data.language, passkeyEnabled: data.passkeyEnabled };
        }
    } catch {
        // An invalid document handoff leaves the native form in place.
    }
}

export function mountConfirmPassword(target: HTMLElement, fallback: HTMLElement, script: HTMLScriptElement) {
    const form = target.closest('form');
    if (!form || form.method !== 'post' || fallback.closest('form') !== form || script.closest('form') !== form
        || fallback.contains(document.activeElement)) return;

    const input = fallback.querySelector<HTMLInputElement>('input[name=password]');
    const button = fallback.querySelector<HTMLButtonElement>('button[type=submit]');
    if (!input || input.type !== 'password' || input.value || input.form !== form || button?.form !== form) return;

    const data = readPageData(script);
    if (!data) return;

    // The server supplies eligibility; the native WebAuthn adapter owns browser readiness.
    const passkeyReady = data.passkeyEnabled
        && form.previousElementSibling?.matches('[data-passkey-confirmation]:not([hidden])') === true;
    const root = createRoot(target);
    flushSync(() => root.render(<ConfirmPassword {...data} passkeyReady={passkeyReady} />));
    if (!target.querySelector('button[type=submit]')) {
        root.unmount();
        return;
    }

    fallback.remove();
    script.remove();
    target.hidden = false;
}
