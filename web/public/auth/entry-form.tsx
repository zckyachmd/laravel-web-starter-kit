import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button } from '../../shared/ui/button';
import { Input, PasswordInput } from '../../shared/ui/input';

const screenFields = {
    login: ['login', 'password'],
    register: ['name', 'username', 'email', 'new_password', 'password_confirmation'],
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

function EntryFields({ fields, rememberLabel, submitLabel, language }: {
    fields: Field[];
    rememberLabel?: string;
    submitLabel: string;
    language: 'en' | 'id';
}) {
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
                {field.error && <small id={`${field.id}-error`} className="ui-field-error">{field.error}</small>}
            </div>;
        })}
        {rememberLabel && <label className="auth-remember">
            <input type="checkbox" className="ui-choice ui-choice--checkbox" name="remember" value="1" />
            {rememberLabel}
        </label>}
        <Button type="submit" className="ui-button--lg w-full">{submitLabel}</Button>
    </>;
}

function readField(container: Element, key: string, form: HTMLFormElement): Field | undefined {
    const id = `auth-${key}`;
    const input = container.querySelector<HTMLInputElement>(`input[id="${id}"]`);
    const label = container.querySelector(`label[for="${id}"]`)?.textContent?.trim();
    if (!input || !label || !input.required || input.form !== form || input.value !== input.defaultValue) return;

    const group = input.closest('.auth-field');
    const link = group?.querySelector<HTMLAnchorElement>('.auth-text-link');
    const href = link?.getAttribute('href');
    const linkLabel = link?.textContent?.trim();
    return {
        id, name: input.name, type: input.type, autoComplete: input.autocomplete, label,
        defaultValue: input.type === 'password' ? undefined : input.defaultValue,
        hint: container.querySelector(`[id="${id}-hint"]`)?.textContent?.trim(),
        error: container.querySelector(`[id="${id}-error"]`)?.textContent?.trim(),
        link: href && linkLabel ? { href, label: linkLabel } : undefined,
    };
}

export function mountAuthEntry(target: HTMLElement) {
    const screen = target.dataset.authEntry;
    const fallback = target.previousElementSibling;
    const form = target.closest('form');
    if (screen !== 'login' && screen !== 'register') return;
    if (!fallback?.hasAttribute('data-auth-entry-fallback') || !form || form.method !== 'post' ||
        (document.activeElement && fallback.contains(document.activeElement))) return;

    const fields = screenFields[screen].map((key) => readField(fallback, key, form));
    if (!fields.every((field): field is Field => field !== undefined)) return;
    const remember = fallback.querySelector<HTMLInputElement>('input[name="remember"]');
    const rememberLabel = remember?.closest('label')?.textContent?.trim();
    const submit = fallback.querySelector<HTMLButtonElement>('button[type="submit"]');
    const submitLabel = submit?.textContent?.trim();
    if ((screen === 'login' && (!rememberLabel || remember?.checked)) || !submitLabel || submit?.form !== form) return;

    const language = document.documentElement.lang === 'id' ? 'id' : 'en';
    const root = createRoot(target);
    flushSync(() => root.render(<EntryFields fields={fields} rememberLabel={rememberLabel} submitLabel={submitLabel} language={language} />));
    if (!target.querySelector('button[type="submit"]')) return;
    fallback.remove();
    target.classList.add('contents');
    target.hidden = false;
}
