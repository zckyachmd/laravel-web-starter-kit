import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Input } from '../ui/input';

const definitions = {
    login: { type: 'text', autoComplete: 'username' },
    username: { type: 'text', autoComplete: 'username' },
    name: { type: 'text', autoComplete: 'name' },
    email: { type: 'email', autoComplete: 'email' },
} as const;

type FieldName = keyof typeof definitions;

function IdentityField({ field, label, defaultValue, error }: {
    field: FieldName;
    label: string;
    defaultValue: string;
    error?: string;
}) {
    const id = `auth-${field}`;

    return (
        <div className="auth-field">
            <div className="auth-field__heading">
                <label className="ui-label" htmlFor={id}>{label}</label>
            </div>
            <Input {...definitions[field]} id={id} name={field} defaultValue={defaultValue} required
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? `${id}-error` : undefined} />
            {error && <small id={`${id}-error`} className="ui-field-error">{error}</small>}
        </div>
    );
}

function isFieldName(value: string | undefined): value is FieldName {
    return value === 'login' || value === 'username' || value === 'name' || value === 'email';
}

export function mountAuthTextField(element: HTMLElement) {
    const field = element.dataset.authTextField;
    const fallback = element.previousElementSibling;
    if (!isFieldName(field) || !fallback?.hasAttribute('data-auth-field-fallback')) return;

    const input = fallback.querySelector<HTMLInputElement>('input');
    const label = fallback.querySelector('label')?.textContent?.trim();
    const error = fallback.querySelector('small')?.textContent?.trim();
    const definition = definitions[field];
    const id = `auth-${field}`;

    // Autofill or a keystroke may arrive before the module; keep that native field intact.
    if (!input || !label || input.id !== id || input.name !== field || input.type !== definition.type
        || input.getAttribute('autocomplete') !== definition.autoComplete || !input.required || !input.form
        || input === document.activeElement || input.value !== input.defaultValue) return;

    const root = createRoot(element);
    flushSync(() => root.render(<IdentityField field={field} label={label} defaultValue={input.defaultValue} error={error} />));
    fallback.remove();
    element.classList.add('contents');
    element.hidden = false;
}
