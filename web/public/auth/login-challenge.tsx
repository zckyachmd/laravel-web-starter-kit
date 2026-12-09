import { useState, type ClipboardEvent, type FormEvent } from 'react';
import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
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
            {error && <small id={`${id}-error`} className="ui-field-error" role="alert">{error}</small>}
        </div>
        <Button type="submit" className="ui-button--lg w-full">{submit}</Button>
    </>;
}

function isText(value: unknown): value is string {
    return typeof value === 'string' && value.trim().length > 0;
}

function readChallenge(script: HTMLScriptElement): Challenge | undefined {
    try {
        const data = JSON.parse(script.textContent ?? '') as Partial<Challenge> | null;
        if (data && (data.name === 'code' || data.name === 'recovery_code')
            && isText(data.label) && isText(data.submit) && isText(data.hint)) {
            return {
                name: data.name, label: data.label, submit: data.submit, hint: data.hint,
                error: isText(data.error) ? data.error : undefined,
            };
        }
    } catch {
        // Keep the native Fortify form if the handoff cannot be read.
    }
}

export function mountChallengeControls(target: HTMLElement, fallback: HTMLElement, script: HTMLScriptElement) {
    const form = target.closest('form');
    if (!form || form.method !== 'post' || fallback.closest('form') !== form
        || fallback.contains(document.activeElement)) return;

    const data = readChallenge(script);
    if (!data) return;

    // Never replace an input that already holds a typed or autofilled factor.
    const input = form.elements.namedItem(data.name);
    if (!(input instanceof HTMLInputElement) || !fallback.contains(input) || input.id !== `auth-${data.name}`
        || input.type !== 'text' || !input.required || input.value !== '') return;

    const root = createRoot(target);
    flushSync(() => root.render(<ChallengeControls {...data} />));
    if (!target.querySelector('button[type="submit"]')) {
        root.unmount();
        return;
    }

    fallback.remove();
    script.remove();
    target.hidden = false;
}
