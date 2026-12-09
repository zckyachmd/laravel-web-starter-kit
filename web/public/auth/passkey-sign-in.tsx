import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';

type PasskeyPresentation = {
    disabled: boolean;
    pending: boolean;
    status: string;
    error: string;
};

const presentationEvent = 'passkey-login-presentation';

function PasskeySignIn({ label, disabled, pending, status, error }: PasskeyPresentation & { label: string }) {
    return <>
        <p className="ui-alert ui-alert--danger" role="alert" data-passkey-login-error hidden={!error}>{error}</p>
        <button type="submit" className="ui-button ui-button--primary ui-button--lg w-full" disabled={disabled}
            aria-busy={pending || undefined} aria-disabled={pending || undefined}>
            <span data-passkey-login-idle aria-hidden="true" hidden={pending}>
                <svg className="ui-icon ui-icon--md ui-button__icon" viewBox="0 0 24 24" focusable="false">
                    <path d="M12 3 5 6v5c0 4 3 8 7 10 4-2 7-6 7-10V6zM9 12l2 2 4-4" />
                </svg>
            </span>
            <span data-passkey-login-pending aria-hidden="true" hidden={!pending}>
                <span aria-hidden="true" className="ui-spinner ui-button__spinner" />
            </span>
            {label}
        </button>
        <p className="auth-factor-feedback" role="status">{status}</p>
    </>;
}

function readLabel(script: HTMLScriptElement): string | undefined {
    try {
        const data = JSON.parse(script.textContent ?? '') as { label?: unknown } | null;
        if (typeof data?.label === 'string' && data.label.trim()) return data.label;
    } catch {
        // The independently loaded native ceremony stays available.
    }
}

function stateFromEvent(event: Event): PasskeyPresentation | undefined {
    if (!(event instanceof CustomEvent)) return;
    const state: Partial<PasskeyPresentation> | null = event.detail;
    if (typeof state?.disabled === 'boolean' && typeof state.pending === 'boolean'
        && typeof state.status === 'string' && typeof state.error === 'string') {
        return { disabled: state.disabled, pending: state.pending, status: state.status, error: state.error };
    }
}

export function mountPasskeySignIn(target: HTMLElement, script: HTMLScriptElement) {
    const form = target.closest<HTMLFormElement>('form[data-passkey-form][data-mode="login"]');
    const button = form?.querySelector<HTMLButtonElement>('button[type="submit"]');
    const feedback = form?.querySelector<HTMLElement>('[role="status"]');
    const failure = form?.querySelector<HTMLElement>('[data-passkey-login-error]');
    const label = readLabel(script);
    if (!form || !button || !feedback || !failure || !label) return;

    form.addEventListener(presentationEvent, (event) => {
        const initial = stateFromEvent(event);
        // Keep the native control if its interaction already started.
        if (!initial || initial.pending || button === document.activeElement || button.hasAttribute('aria-busy')) return;

        const root = createRoot(target);
        const render = (state: PasskeyPresentation) => root.render(<PasskeySignIn label={label} {...state} />);
        flushSync(() => render(initial));
        if (!target.querySelector('button')) {
            root.unmount();
            return;
        }

        form.addEventListener(presentationEvent, (next) => {
            const state = stateFromEvent(next);
            if (state) render(state);
        });
        button.remove();
        feedback.remove();
        failure.remove();
        script.remove();
        target.hidden = false;
    }, { once: true });
}
