import { useEffect } from 'react';
import { flushSync } from 'react-dom';
import { createRoot, hydrateRoot } from 'react-dom/client';
import { Button } from '../../shared/ui/button';
import { Input, PasswordInput } from '../../shared/ui/input';

type Field = {
    id: string;
    name: string;
    label: string;
    hint?: string;
    error?: string;
    value?: string;
    readOnly?: boolean;
};

function RecoveryFields({ fields, action, language }: { fields: Field[]; action: string; language: 'id' | 'en' }) {
    return <>
        {fields.map(({ id, name, label, hint, error, value, readOnly }) => {
            const properties = {
                id, name, required: true,
                'aria-invalid': error ? true : undefined,
                'aria-describedby': [hint && `${id}-hint`, error && `${id}-error`].filter(Boolean).join(' ') || undefined,
            };

            return <div className="auth-field" key={id}>
                <div className="auth-field__heading"><label className="ui-label" htmlFor={id}>{label}</label></div>
                {name === 'email'
                    ? <Input {...properties} type="email" autoComplete="email" defaultValue={value} readOnly={readOnly} />
                    : <PasswordInput {...properties} autoComplete="new-password" language={language} />}
                {hint && <small id={`${id}-hint`}>{hint}</small>}
                {error && <small id={`${id}-error`} className="ui-field-error">{error}</small>}
            </div>;
        })}
        <Button type="submit" className="ui-button--lg w-full">{action}</Button>
    </>;
}

export function mountRecoveryControls(target: HTMLElement) {
    const fallback = target.previousElementSibling;
    const form = target.closest('form[method="post"]');
    if (!(form instanceof HTMLFormElement) || !fallback?.hasAttribute('data-password-recovery-fallback')
        || fallback.contains(document.activeElement)) return;

    const inputs = [...fallback.querySelectorAll('input')];
    const expectedNames = inputs.length === 1 ? ['email'] : ['email', 'password', 'password_confirmation'];
    if (inputs.length !== expectedNames.length || inputs.some((input, index) => input.name !== expectedNames[index])) return;

    const submit = fallback.querySelector<HTMLButtonElement>('button[type="submit"]');
    const action = submit?.textContent?.trim();
    if (!action || submit?.form !== form) return;

    const fields: Field[] = [];
    for (const input of inputs) {
        const wrapper = input.closest('.auth-field');
        const label = wrapper?.querySelector('label')?.textContent?.trim();
        const expectedId = input.name === 'password' ? 'auth-new_password' : `auth-${input.name}`;
        const email = input.name === 'email';

        // Preserve early user input or password manager autofill. Hidden CSRF and
        // reset tokens stay inside the original native form, outside this island.
        if (!label || input.id !== expectedId || !input.required || input.form !== form
            || input.type !== (email ? 'email' : 'password')
            || input.autocomplete !== (email ? 'email' : 'new-password')
            || input.value !== input.defaultValue || (!email && input.value !== '')) return;

        const message = (suffix: string) => wrapper?.querySelector(`#${input.id}-${suffix}`)?.textContent?.trim();
        fields.push({ id: input.id, name: input.name, label, hint: message('hint'), error: message('error'), value: email ? input.defaultValue : undefined, readOnly: input.readOnly });
    }

    const language = document.documentElement.lang === 'id' ? 'id' : 'en';
    const root = createRoot(target);
    flushSync(() => root.render(<RecoveryFields fields={fields} action={action} language={language} />));
    fallback.remove();
    target.hidden = false;
}

function RecoveryText({ copy, marker }: { copy: string; marker: HTMLElement }) {
    useEffect(() => marker.setAttribute('data-password-recovery-ready', ''), [marker]);

    return copy;
}

export function hydrateRecoveryFeedback(element: HTMLElement) {
    const content = element.querySelector<HTMLElement>('.ui-alert__content');
    if (!content || content.hasAttribute('data-password-recovery-ready')) return;
    if (content.childNodes.length === 1 && content.firstChild?.nodeType === Node.TEXT_NODE) {
        hydrateRoot(content, <RecoveryText copy={content.textContent ?? ''} marker={content} />);
        return;
    }

    // Form-wide errors use the same existing danger alert and retain their full list.
    const summary = content.querySelector(':scope > p')?.textContent?.trim();
    const messages = [...content.querySelectorAll(':scope > ul > li')].map((entry) => entry.textContent?.trim());
    if (!summary || messages.length === 0 || messages.some((message) => !message)) return;
    const root = createRoot(content);
    flushSync(() => root.render(<><p>{summary}</p><ul>{messages.map((message, index) => <li key={index}>{message}</li>)}</ul></>));
    content.setAttribute('data-password-recovery-ready', '');
}

export function hydrateRecoveryNavigation(element: HTMLElement) {
    const link = element.querySelector('a');
    if (!link || element.querySelector('span') || link.childNodes.length !== 1
        || link.firstChild?.nodeType !== Node.TEXT_NODE) return;
    hydrateRoot(link, <RecoveryText copy={link.textContent ?? ''} marker={element} />);
}
