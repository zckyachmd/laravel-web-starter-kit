import { useEffect, useState, type ClipboardEvent, type FormEvent } from 'react';
import { flushSync } from 'react-dom';
import { createRoot, hydrateRoot } from 'react-dom/client';
import { Button } from '../../shared/ui/button';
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
            {error && <small id={`${id}-error`} role="alert">{error}</small>}
        </div>
        <Button type="submit" className="ui-button--lg w-full">{submit}</Button>
    </>;
}

export function mountChallengeControls(target: HTMLElement) {
    const fallback = target.previousElementSibling;
    const form = target.closest('form[method="post"]');
    if (!(form instanceof HTMLFormElement) || !fallback?.hasAttribute('data-auth-challenge-fallback')
        || fallback.contains(document.activeElement)) return;

    const inputs = fallback.querySelectorAll('input');
    const input = inputs[0];
    const name = input?.name;
    if (inputs.length !== 1 || (name !== 'code' && name !== 'recovery_code') || input.form !== form
        || input.id !== `auth-${name}` || input.type !== 'text' || !input.required || input.value !== '') return;

    const label = fallback.querySelector('label')?.textContent?.trim();
    const button = fallback.querySelector<HTMLButtonElement>('button[type="submit"]');
    const submit = button?.textContent?.trim();
    if (!label || !submit || button?.form !== form) return;

    const hint = fallback.querySelector(`#${input.id}-hint`)?.textContent?.trim();
    const error = fallback.querySelector(`#${input.id}-error`)?.textContent?.trim();
    const root = createRoot(target);
    flushSync(() => root.render(<ChallengeControls name={name} label={label} hint={hint} error={error} submit={submit} />));
    fallback.remove();
    target.hidden = false;
}

function NavigationCopy({ text, marker }: { text: string; marker?: HTMLElement }) {
    useEffect(() => marker?.setAttribute('data-auth-challenge-ready', ''), [marker]);

    return text;
}

export function hydrateChallengeNavigation(navigation: HTMLElement) {
    // Keep the native cancel form, CSRF and the server's alternate-method URL.
    const alternate = navigation.querySelector('a > span');
    const cancel = navigation.querySelector('form[method="post"] button[type="submit"]');
    if (alternate?.childNodes.length === 1 && alternate.firstChild?.nodeType === Node.TEXT_NODE) {
        hydrateRoot(alternate, <NavigationCopy text={alternate.textContent ?? ''} />);
    }
    if (cancel?.childNodes.length === 1 && cancel.firstChild?.nodeType === Node.TEXT_NODE) {
        hydrateRoot(cancel, <NavigationCopy text={cancel.textContent ?? ''} marker={navigation} />);
    }
}
