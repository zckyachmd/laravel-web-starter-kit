import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button, buttonVariants } from '../../shared/ui/button';
import { Input, PasswordInput } from '../../shared/ui/input';

const screenFields = {
    login: ['login', 'password'],
    register: ['name', 'username', 'email', 'new_password', 'password_confirmation'],
} as const;

const nativeFields = {
    login: ['login', 'text', 'username'],
    password: ['password', 'password', 'current-password'],
    name: ['name', 'text', 'name'],
    username: ['username', 'text', 'username'],
    email: ['email', 'email', 'email'],
    new_password: ['password', 'password', 'new-password'],
    password_confirmation: ['password_confirmation', 'password', 'new-password'],
} as const;

type Field = {
    id: string;
    name: string;
    type: string;
    autoComplete: string;
    label: string;
    defaultValue?: string;
    hint?: string;
    error?: string;
    link?: { href: string; label: string };
};

type EntryFormData = {
    fields: Field[];
    rememberLabel?: string;
    submitLabel: string;
    language: 'en' | 'id';
};

export function EntryFields({ fields, rememberLabel, submitLabel, language }: EntryFormData) {
    return <>
        {fields.map((field) => {
            const description = [field.hint && `${field.id}-hint`, field.error && `${field.id}-error`].filter(Boolean).join(' ');
            const props = {
                id: field.id, name: field.name, autoComplete: field.autoComplete, required: true,
                'aria-invalid': field.error ? true : undefined, 'aria-describedby': description || undefined,
            };
            return <div className="auth-field" key={field.id}>
                <div className="auth-field__heading">
                    <label className="ui-label" htmlFor={field.id}>{field.label}</label>
                    {field.link && <a className="auth-text-link" href={field.link.href}>{field.link.label}</a>}
                </div>
                {field.type === 'password'
                    ? <PasswordInput language={language} {...props} />
                    : <Input {...props} type={field.type} defaultValue={field.defaultValue} />}
                {field.hint && <small id={`${field.id}-hint`}>{field.hint}</small>}
                {field.error && <small id={`${field.id}-error`} className="ui-field-error" role="alert">{field.error}</small>}
            </div>;
        })}
        {rememberLabel && <label className="auth-remember">
            <input type="checkbox" className="ui-choice ui-choice--checkbox" name="remember" value="1" />
            {rememberLabel}
        </label>}
        <Button type="submit" className="ui-button--lg w-full">{submitLabel}</Button>
    </>;
}

type EntryScreenData = EntryFormData & {
    action: string;
    csrf: string;
    status?: string;
    errors: string[];
    errorHeading: string;
    passkey?: NonNullable<Field['link']>;
    navigation?: NonNullable<Field['link']> & { prompt: string };
};

export function EntryScreen({ action, csrf, status, errors, errorHeading, passkey, navigation, ...fields }: EntryScreenData) {
    return <>
        {status && <div className="ui-alert ui-alert--info" role="status">
            <div className="ui-alert__content">{status}</div>
        </div>}
        {errors.length > 0 && <div className="ui-alert ui-alert--danger" role="alert">
            <div className="ui-alert__content">
                <p>{errorHeading}</p>
                <ul>{errors.map((error, index) => <li key={index}>{error}</li>)}</ul>
            </div>
        </div>}
        <form className="auth-form" method="post" action={action}>
            <input type="hidden" name="_token" value={csrf} autoComplete="off" />
            <EntryFields {...fields} />
        </form>
        {passkey && <a href={passkey.href} className={buttonVariants('outline', 'ui-button--md')}>
            <svg className="ui-button__icon ui-icon ui-icon--md" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M12 3 5 6v5c0 4 3 8 7 10 4-2 7-6 7-10V6zM9 12l2 2 4-4" />
            </svg>
            {passkey.label}
        </a>}
        {navigation && <div className="auth-footer">
            <span>{navigation.prompt}</span>
            <a className="auth-link" href={navigation.href}>{navigation.label}</a>
        </div>}
    </>;
}

function isText(value: unknown): value is string {
    return typeof value === 'string' && value.trim().length > 0;
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return !!value && typeof value === 'object' && !Array.isArray(value);
}

function isSameOrigin(value: unknown): value is string {
    if (!isText(value)) return false;
    const url = new URL(value, location.origin);
    return url.origin === location.origin && ['http:', 'https:'].includes(url.protocol);
}

function readLink(link: unknown): Field['link'] {
    if (!isRecord(link) || !isSameOrigin(link.url) || !isText(link.label)) return;
    return { href: link.url, label: link.label };
}

function readEntryData(script: HTMLScriptElement, screen: string | undefined): EntryScreenData | undefined {
    try {
        const page: unknown = JSON.parse(script.textContent ?? '');
        if (!isRecord(page) || (screen !== 'login' && screen !== 'register') || page.screen !== screen
            || (page.language !== 'id' && page.language !== 'en') || !isRecord(page.fields) || !isText(page.submitLabel)
            || (screen === 'login' ? !isText(page.rememberLabel) : page.rememberLabel !== null)
            || !isSameOrigin(page.action) || !isText(page.csrf) || !isText(page.errorHeading)
            || (page.status !== null && !isText(page.status))
            || !Array.isArray(page.errors) || !page.errors.every(isText)) return;

        const passkey = page.passkey === null ? undefined : readLink(page.passkey);
        if (page.passkey !== null && (screen !== 'login' || !passkey)) return;

        let navigation: EntryScreenData['navigation'];
        if (page.navigation !== null) {
            const link = readLink(page.navigation);
            if (!link || !isRecord(page.navigation) || !isText(page.navigation.prompt)) return;
            navigation = { ...link, prompt: page.navigation.prompt };
        }

        const fields: Field[] = [];
        for (const key of screenFields[screen]) {
            const field = page.fields[key];
            const [name, type, autoComplete] = nativeFields[key];
            if (!isRecord(field) || !isText(field.label)) return;
            const link = field.link === null ? undefined : readLink(field.link);
            if (field.link !== null && (key !== 'password' || !link)) return;

            fields.push({
                id: `auth-${key}`, name, type, autoComplete, label: field.label, link,
                defaultValue: type !== 'password' && typeof field.value === 'string' ? field.value : undefined,
                hint: isText(field.hint) ? field.hint : undefined,
                error: isText(field.error) ? field.error : undefined,
            });
        }

        return {
            fields, language: page.language, submitLabel: page.submitLabel, action: page.action, csrf: page.csrf,
            status: page.status ?? undefined, errors: page.errors, errorHeading: page.errorHeading, passkey, navigation,
            rememberLabel: typeof page.rememberLabel === 'string' ? page.rememberLabel : undefined,
        };
    } catch {
        // The native form stays in place if its handoff cannot be read.
    }
}

export function mountAuthEntry(target: HTMLElement, fallback: HTMLElement, script: HTMLScriptElement) {
    const form = fallback.querySelector<HTMLFormElement>('form.auth-form');
    if (!form || form.method !== 'post' || fallback.contains(document.activeElement)) return;

    const data = readEntryData(script, target.dataset.authEntry);
    const token = form.elements.namedItem('_token');
    if (!data || form.action !== new URL(data.action, location.origin).href
        || !(token instanceof HTMLInputElement) || token.value !== data.csrf) return;

    // Only inspect live controls to avoid discarding edits, autofill, or password reveal state.
    const changed = data.fields.some(({ id, name, type }) => {
        const input = form.elements.namedItem(name);
        return !(input instanceof HTMLInputElement) || input.id !== id || input.type !== type
            || input.value !== input.defaultValue;
    });
    const remember = form.elements.namedItem('remember');
    if (changed || (data.rememberLabel && (!(remember instanceof HTMLInputElement) || remember.checked))) return;

    const root = createRoot(target);
    flushSync(() => root.render(<EntryScreen {...data} />));
    if (!target.querySelector('button[type="submit"]')) {
        root.unmount();
        return;
    }

    fallback.remove();
    script.remove();
    target.hidden = false;
}
