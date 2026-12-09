import { useState, type ClipboardEvent, type FormEvent } from 'react';
import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button, buttonVariants } from '../../shared/ui/button';
import { Input } from '../../shared/ui/input';

type Challenge = {
    name: 'code' | 'recovery_code';
    label: string;
    hint?: string;
    error?: string;
    submit: string;
};

function AuthenticatorCode({ id, describedBy, error }: { id: string; describedBy?: string; error: boolean }) {
    const [digits, setDigits] = useState('');
    const [caret, setCaret] = useState(0);

    function sync(input: HTMLInputElement) {
        const value = input.value;
        const cleaned = value.replace(/\D/g, '').slice(0, 6);

        if (value !== cleaned) {
            const start = input.selectionStart ?? cleaned.length;
            const end = input.selectionEnd ?? start;
            input.value = cleaned;
            input.setSelectionRange(
                value.slice(0, start).replace(/\D/g, '').length,
                value.slice(0, end).replace(/\D/g, '').length,
            );
        }

        setDigits(cleaned);
        setCaret(input.selectionStart ?? 0);
    }

    function paste(event: ClipboardEvent<HTMLInputElement>) {
        const code = event.clipboardData.getData('text').replace(/[\s-]/g, '');
        if (!/^[0-9]{6}$/.test(code)) return;
        event.preventDefault();
        event.currentTarget.value = code;
        event.currentTarget.setSelectionRange(6, 6);
        sync(event.currentTarget);
    }

    return <div className="auth-otp is-enhanced">
        <div className="auth-otp__slots" aria-hidden="true">
            {Array.from({ length: 6 }, (_, index) => (
                <span key={index} className={index === Math.min(caret, 5) ? 'is-active' : undefined}>{digits[index]}</span>
            ))}
        </div>
        <Input id={id} name="code" type="text" required inputMode="numeric" autoComplete="one-time-code"
            maxLength={6} pattern="[0-9]{6}" spellCheck={false} aria-invalid={error || undefined} aria-describedby={describedBy}
            onInput={(event: FormEvent<HTMLInputElement>) => sync(event.currentTarget)} onPaste={paste}
            onFocus={(event) => setCaret(event.currentTarget.selectionStart ?? 0)}
            onSelect={(event) => setCaret(event.currentTarget.selectionStart ?? 0)}
            onClick={(event) => setCaret(event.currentTarget.selectionStart ?? 0)}
            onKeyUp={(event) => setCaret(event.currentTarget.selectionStart ?? 0)} />
    </div>;
}

function ChallengeControls({ name, label, hint, error, submit }: Challenge) {
    const id = `auth-${name}`;
    const describedBy = [hint && `${id}-hint`, error && `${id}-error`].filter(Boolean).join(' ') || undefined;

    return <>
        <div className="auth-field">
            <div className="auth-field__heading"><label className="ui-label" htmlFor={id}>{label}</label></div>
            {name === 'code'
                ? <AuthenticatorCode id={id} describedBy={describedBy} error={Boolean(error)} />
                : <Input id={id} name="recovery_code" type="text" required autoComplete="off" autoCapitalize="none"
                    maxLength={64} spellCheck={false} aria-invalid={error ? true : undefined} aria-describedby={describedBy} />}
            {hint && <small id={`${id}-hint`}>{hint}</small>}
            {error && <small id={`${id}-error`} className="ui-field-error" role="alert">{error}</small>}
        </div>
        <Button type="submit" className="ui-button--lg w-full">{submit}</Button>
    </>;
}

type ChallengeScreenData = Challenge & {
    action: string;
    csrf: string;
    status?: string;
    errors: string[];
    errorHeading: string;
    navigation: { url: string; label: string; ariaLabel: string };
};

function ChallengeScreen({ action, csrf, status, errors, errorHeading, navigation, ...field }: ChallengeScreenData) {
    return <>
        {status && <div className="ui-alert ui-alert--info" role="status">
            <div className="ui-alert__content">{status}</div>
        </div>}
        {errors.length > 0 && <div className="ui-alert ui-alert--danger" role="alert">
            <div className="ui-alert__content">
                <p>{errorHeading}</p>
                <ul>{errors.map((message, index) => <li key={index}>{message}</li>)}</ul>
            </div>
        </div>}
        <form className="auth-form" method="post" action={action}>
            <input type="hidden" name="_token" value={csrf} autoComplete="off" />
            <ChallengeControls {...field} />
        </form>
        <nav className="auth-challenge-navigation" aria-label={navigation.ariaLabel} data-auth-challenge-navigation>
            <a className={buttonVariants('outline', 'ui-button--lg')} href={navigation.url}>
                <svg className="ui-icon ui-icon--md ui-button__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M21 7a5 5 0 0 1-6.8 4.7L7 19H3v-4l7.3-7.2A5 5 0 1 1 21 7Z" /><path d="M17 7h.01" />
                </svg>
                <span>{navigation.label}</span>
            </a>
        </nav>
    </>;
}

function isText(value: unknown): value is string {
    return typeof value === 'string' && value.trim().length > 0;
}

function isSameOrigin(value: unknown): value is string {
    if (!isText(value)) return false;
    const url = new URL(value, location.origin);
    return url.origin === location.origin && ['http:', 'https:'].includes(url.protocol);
}

function readChallenge(script: HTMLScriptElement): ChallengeScreenData | undefined {
    try {
        const data = JSON.parse(script.textContent ?? '') as Partial<ChallengeScreenData> | null;
        const navigation = data?.navigation;
        if (data && (data.name === 'code' || data.name === 'recovery_code')
            && isText(data.label) && isText(data.submit) && isText(data.hint)
            && isSameOrigin(data.action) && isText(data.csrf)
            && isText(data.errorHeading) && Array.isArray(data.errors) && data.errors.every(isText)
            && navigation && isSameOrigin(navigation.url) && isText(navigation.label) && isText(navigation.ariaLabel)) {
            return {
                name: data.name, label: data.label, submit: data.submit, hint: data.hint,
                error: isText(data.error) ? data.error : undefined, action: data.action, csrf: data.csrf,
                status: isText(data.status) ? data.status : undefined, errors: data.errors,
                errorHeading: data.errorHeading, navigation,
            };
        }
    } catch {
        // Keep the native Fortify form if the handoff cannot be read.
    }
}

export function mountChallengeControls(target: HTMLElement, fallback: HTMLElement, script: HTMLScriptElement) {
    const form = fallback.querySelector<HTMLFormElement>('form.auth-form');
    if (!form || form.method !== 'post' || fallback.contains(document.activeElement)) return;

    const data = readChallenge(script);
    const token = form.elements.namedItem('_token');
    if (!data || form.action !== new URL(data.action, location.origin).href
        || !(token instanceof HTMLInputElement) || token.value !== data.csrf) return;

    // Never replace an input that already holds a typed or autofilled factor.
    const input = form.elements.namedItem(data.name);
    if (!(input instanceof HTMLInputElement) || !fallback.contains(input) || input.id !== `auth-${data.name}`
        || input.type !== 'text' || !input.required || input.value !== '') return;

    const root = createRoot(target);
    flushSync(() => root.render(<ChallengeScreen {...data} />));
    if (!target.querySelector('button[type="submit"]')) {
        root.unmount();
        return;
    }

    fallback.remove();
    script.remove();
    target.hidden = false;
}
