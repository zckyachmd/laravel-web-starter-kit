import { createPortal, flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button } from '../../shared/ui/button';
import { PasswordInput } from '../../shared/ui/input';

type ConfirmPasswordPageData = {
    label: string;
    submit: string;
    error: string | null;
    language: 'en' | 'id';
    passkeyEnabled: boolean;
    action: string;
    csrf: string;
    errors: string[];
    errorHeading: string;
};

function ConfirmPassword({ label, submit, error, language, passkeyEnabled, passkeyReady, action, csrf }: ConfirmPasswordPageData & { passkeyReady: boolean }) {
    return <form className="auth-form" method="post" action={action}>
        <input type="hidden" name="_token" value={csrf} autoComplete="off" />
        <div className="auth-field">
            <label htmlFor="auth-password" className="ui-label">{label}</label>
            <PasswordInput id="auth-password" name="password" autoComplete="current-password" required language={language}
                aria-invalid={error ? true : undefined} aria-describedby={error ? 'auth-password-error' : undefined} />
            {error && <small id="auth-password-error" className="ui-field-error" role="alert">{error}</small>}
        </div>
        <Button type="submit" variant={passkeyReady ? 'outline' : 'primary'} className="ui-button--lg w-full"
            data-password-fallback={passkeyEnabled ? '' : undefined}>{submit}</Button>
    </form>;
}

function FormErrors({ errors, heading }: { errors: string[]; heading: string }) {
    return <div className="ui-alert ui-alert--danger" role="alert">
        <div className="ui-alert__content">
            <p>{heading}</p>
            <ul>{errors.map((error, index) => <li key={index}>{error}</li>)}</ul>
        </div>
    </div>;
}

function isText(value: unknown): value is string {
    return typeof value === 'string' && value.trim().length > 0;
}

function readPageData(script: HTMLScriptElement): ConfirmPasswordPageData | undefined {
    try {
        const data = JSON.parse(script.textContent ?? '') as Partial<ConfirmPasswordPageData> | null;

        if (data && isText(data.label) && isText(data.submit) && (data.error === null || isText(data.error))
            && (data.language === 'en' || data.language === 'id') && typeof data.passkeyEnabled === 'boolean'
            && isText(data.action) && isText(data.csrf)
            && Array.isArray(data.errors) && data.errors.every(isText) && isText(data.errorHeading)) {
            const action = new URL(data.action, location.origin);
            if (action.origin !== location.origin || !['http:', 'https:'].includes(action.protocol)) return;
            return {
                label: data.label, submit: data.submit, error: data.error, language: data.language, passkeyEnabled: data.passkeyEnabled,
                action: data.action, csrf: data.csrf, errors: data.errors, errorHeading: data.errorHeading,
            };
        }
    } catch {
        // An invalid document handoff leaves the native form in place.
    }
}

export function mountConfirmPassword(target: HTMLElement, fallback: HTMLElement, script: HTMLScriptElement) {
    const host = target.closest('[data-auth-confirm-password-host]');
    const form = fallback.querySelector<HTMLFormElement>('form.auth-form');
    if (!host || fallback.parentElement !== host || script.parentElement !== host
        || !form || form.method !== 'post' || fallback.contains(document.activeElement)) return;

    const input = form.elements.namedItem('password');
    const token = form.elements.namedItem('_token');
    if (!(input instanceof HTMLInputElement) || input.type !== 'password' || input.value) return;

    const data = readPageData(script);
    if (!data || form.action !== new URL(data.action, location.origin).href
        || !(token instanceof HTMLInputElement) || token.value !== data.csrf) return;
    const feedback = host.parentElement?.querySelector<HTMLElement>('[data-auth-confirm-feedback-react]');
    const nativeFeedback = host.parentElement?.querySelector<HTMLElement>('[data-auth-confirm-feedback-fallback]');
    if (data.errors.length > 0 && (!feedback || !nativeFeedback)) return;

    // The browser adapter controls readiness; it can find the password button inside this host before or after mounting.
    const passkeyReady = data.passkeyEnabled
        && host.previousElementSibling?.matches('[data-passkey-confirmation]:not([hidden])') === true;
    const root = createRoot(target);
    flushSync(() => root.render(<>
        <ConfirmPassword {...data} passkeyReady={passkeyReady} />
        {feedback && data.errors.length > 0
            ? createPortal(<FormErrors errors={data.errors} heading={data.errorHeading} />, feedback) : null}
    </>));
    if (!target.querySelector('button[type=submit]')) {
        root.unmount();
        return;
    }

    fallback.remove();
    script.remove();
    if (feedback && nativeFeedback && data.errors.length > 0) {
        nativeFeedback.remove();
        feedback.hidden = false;
    }
    target.hidden = false;
}
