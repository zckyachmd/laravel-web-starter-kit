import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';

type TextProfileFieldProps = {
    name: 'name' | 'username';
    label: string;
    value: string;
    hint?: string;
    desktopHint: boolean;
    error?: string;
};

export function TextProfileField({ name, label, value, hint, desktopHint, error }: TextProfileFieldProps) {
    const id = 'profile-' + name;
    const describedBy = [error ? id + '-error' : '', hint ? id + '-hint' : ''].filter(Boolean).join(' ');

    return (
        <div className="account-profile-field grid min-w-0 gap-field">
            <label className="ui-label" htmlFor={id}>{label}</label>
            <input id={id} name={name} type="text" autoComplete={name === 'name' ? 'name' : 'username'}
                maxLength={name === 'name' ? 255 : 32} defaultValue={value} required
                className="ui-input ui-input--lg" aria-invalid={error ? true : undefined}
                aria-describedby={describedBy || undefined} />
            {error ? <small id={id + '-error'} className="text-danger">{error}</small>
                : null}
            {hint && <p id={id + '-hint'} className={'ui-text ui-text--sm ui-text--muted' + (desktopHint ? ' account-profile-desktop-hint' : '')}>{hint}</p>}
        </div>
    );
}

export function mountProfileEditField(element: HTMLElement) {
    const name = element.dataset.profileEditField;
    const fallback = element.previousElementSibling;
    if ((name !== 'name' && name !== 'username') || !fallback?.hasAttribute('data-profile-edit-fallback')) return;

    const input = fallback.querySelector<HTMLInputElement>('input[name="' + name + '"]');
    const label = fallback.querySelector('label')?.textContent?.trim();
    const hint = fallback.querySelector<HTMLElement>('[id$="-hint"]');
    const error = fallback.querySelector<HTMLElement>('[id$="-error"]');
    // If the browser or user already changed this native field, leave it alone.
    if (!input || !label || document.activeElement === input || input.value !== input.defaultValue) return;

    const root = createRoot(element);
    // Commit before replacing the native input, without yielding to a submit or keystroke in between.
    flushSync(() => root.render(
        <TextProfileField name={name} label={label} value={input.value} hint={hint?.textContent?.trim()}
            desktopHint={hint?.classList.contains('account-profile-desktop-hint') ?? false}
            error={error?.textContent?.trim()} />,
    ));
    if (!element.querySelector('input')) return;

    fallback.remove();
    element.classList.add('contents');
    element.hidden = false;
}
