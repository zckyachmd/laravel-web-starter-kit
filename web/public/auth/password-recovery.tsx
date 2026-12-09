import { createPortal, flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button, buttonVariants } from '../../shared/ui/button';
import { Input, PasswordInput } from '../../shared/ui/input';

type Field = {
    id: string;
    name: string;
    label: string;
    hint?: string;
    error?: string;
};

function RecoveryFields({ fields, action, language }: { fields: Field[]; action: string; language: 'id' | 'en' }) {
    return <>
        {fields.map(({ id, name, label, hint, error }) => {
            const properties = {
                id, name, required: true,
                'aria-invalid': error ? true : undefined,
                'aria-describedby': [hint && `${id}-hint`, error && `${id}-error`].filter(Boolean).join(' ') || undefined,
            };

            return <div className="auth-field" key={id}>
                <div className="auth-field__heading"><label className="ui-label" htmlFor={id}>{label}</label></div>
                {name === 'email'
                    ? <Input {...properties} type="email" autoComplete="email" />
                    : <PasswordInput {...properties} autoComplete="new-password" language={language} />}
                {hint && <small id={`${id}-hint`}>{hint}</small>}
                {error && <small id={`${id}-error`} className="ui-field-error" role="alert">{error}</small>}
            </div>;
        })}
        <Button type="submit" className="ui-button--lg w-full">{action}</Button>
    </>;
}

const screenFields = {
    'forgot-password': ['email'],
    'reset-password': ['new_password', 'password_confirmation'],
} as const;

type Screen = keyof typeof screenFields;

function isRecord(value: unknown): value is Record<string, unknown> {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}

function optionalText(value: unknown): string | undefined {
    return typeof value === 'string' && value.trim() ? value : undefined;
}

function readRecoveryData(script: HTMLScriptElement, screen: Screen): { fields: Field[]; action: string; language: 'en' | 'id' } | undefined {
    try {
        const page: unknown = JSON.parse(script.textContent ?? '');
        if (!isRecord(page) || page.screen !== screen || (page.language !== 'en' && page.language !== 'id')
            || !isRecord(page.fields)) return;

        const action = optionalText(page.submitLabel);
        if (!action) return;

        const fields: Field[] = [];
        for (const key of screenFields[screen]) {
            const field = page.fields[key];
            if (!isRecord(field)) return;
            const label = optionalText(field.label);
            if (!label) return;

            fields.push({
                id: `auth-${key}`,
                name: key === 'new_password' ? 'password' : key,
                label,
                hint: optionalText(field.hint),
                error: optionalText(field.error),
            });
        }

        return { fields, action, language: page.language };
    } catch {
        // Leave the native form in place if the handoff is unavailable.
    }
}

export function mountRecoveryControls(target: HTMLElement, fallback: HTMLElement, script: HTMLScriptElement) {
    const form = target.closest('form');
    const screen = target.dataset.passwordRecoveryControls;
    if (!form || form.method !== 'post' || fallback.closest('form') !== form
        || fallback.contains(document.activeElement)
        || (screen !== 'forgot-password' && screen !== 'reset-password')) return;

    const data = readRecoveryData(script, screen);
    if (!data) return;

    // Do not discard typed, prefilled (old input), or password-manager values.
    // Read only whether editable controls are blank; never copy their values or
    // touch the verified email, reset token, and CSRF fields outside the island.
    if (data.fields.some(({ name, id }) => {
        const input = form.elements.namedItem(name);
        return !(input instanceof HTMLInputElement) || !fallback.contains(input) || input.id !== id
            || input.type !== (name === 'email' ? 'email' : 'password') || input.value !== '';
    })) return;

    const root = createRoot(target);
    flushSync(() => root.render(<RecoveryFields {...data} />));
    fallback.remove();
    script.remove();
    target.hidden = false;
}


type RecoveryLink = { href: string; label: string };

function readLink(value: unknown): RecoveryLink | undefined {
    if (!isRecord(value)) return;
    const href = optionalText(value.url);
    const label = optionalText(value.label);
    if (!href || !label) return;
    const url = new URL(href, location.origin);
    if (!['http:', 'https:'].includes(url.protocol) || url.origin !== location.origin) return;
    return { href, label };
}

function readBody(script: HTMLScriptElement) {
    try {
        const page: unknown = JSON.parse(script.textContent ?? '');
        if (!isRecord(page) || !['forgot-password', 'forgot-sent', 'reset-password', 'reset-invalid'].includes(String(page.screen))
            || !isRecord(page.body)) return;

        const { status, message, errors, errorHeading, request, back } = page.body;
        const requestLink = readLink(request);
        const backLink = readLink(back);
        if ((status !== null && !optionalText(status)) || (message !== null && !optionalText(message))
            || !Array.isArray(errors) || !errors.every((error): error is string => Boolean(optionalText(error)))
            || !optionalText(errorHeading) || (request !== null && !requestLink) || (back !== null && !backLink)) return;

        return { status: optionalText(status), message: optionalText(message), errors, errorHeading: optionalText(errorHeading),
            request: requestLink, back: backLink };
    } catch {
        // Keep server-rendered copy and links if the handoff cannot be read.
    }
}

type RecoveryBody = NonNullable<ReturnType<typeof readBody>>;

function RecoveryCopy({ status, message, errors, errorHeading, request, back, navigation }: RecoveryBody & { navigation: HTMLElement }) {
    return <>
        {status && <div className="ui-alert ui-alert--info" role="status"><div className="ui-alert__content">{status}</div></div>}
        {errors.length > 0 && <div className="ui-alert ui-alert--danger" role="alert"><div className="ui-alert__content">
            <p>{errorHeading}</p>
            <ul>{errors.map((error, index) => <li key={index}>{error}</li>)}</ul>
        </div></div>}
        {message && <div className="ui-alert ui-alert--info" role="status"><div className="ui-alert__content">{message}</div></div>}
        {createPortal(<>
            {request && <div className="contents"><a className={buttonVariants('primary', 'ui-button--lg')} href={request.href}>{request.label}</a></div>}
            {back && <div className="auth-footer"><a className="auth-link" href={back.href}>{back.label}</a></div>}
        </>, navigation)}
    </>;
}

export function mountRecoveryBody(target: HTMLElement, fallback: HTMLElement, navigation: HTMLElement,
    navigationFallback: HTMLElement, script: HTMLScriptElement) {
    if (fallback.contains(document.activeElement) || navigationFallback.contains(document.activeElement)) return;
    const data = readBody(script);
    if (!data) return;

    const root = createRoot(target);
    flushSync(() => root.render(<RecoveryCopy {...data} navigation={navigation} />));
    fallback.remove();
    navigationFallback.remove();
    target.hidden = false;
    navigation.hidden = false;
}
