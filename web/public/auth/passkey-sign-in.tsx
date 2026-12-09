import { createPortal, flushSync } from 'react-dom';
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

type PasskeyPageData = {
    label: string;
    password: { path: string; label: string };
};

function PasswordFallback({ path, label }: PasskeyPageData['password']) {
    return <div className="auth-footer">
        <a href={path} className="ui-button ui-button--back ui-button--md">
            <svg className="ui-icon ui-icon--md ui-button__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="m14 6-6 6 6 6" />
            </svg>
            <span className="ui-button__back-label">{label}</span>
        </a>
    </div>;
}

function readPageData(script: HTMLScriptElement): PasskeyPageData | undefined {
    try {
        const data = JSON.parse(script.textContent ?? '') as Partial<PasskeyPageData> | null;
        const password = data?.password;
        if (typeof data?.label === 'string' && data.label.trim()
            && typeof password?.label === 'string' && password.label.trim()
            && typeof password.path === 'string' && password.path.startsWith('/') && !password.path.startsWith('//')
            && new URL(password.path, window.location.origin).origin === window.location.origin) {
            return { label: data.label, password };
        }
    } catch {
        // The independently loaded native ceremony and password link stay available.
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

export function mountPasskeySignIn(target: HTMLElement, script: HTMLScriptElement, navigation: HTMLElement, fallback: HTMLElement) {
    const form = target.closest<HTMLFormElement>('form[data-passkey-form][data-mode="login"]');
    const button = form?.querySelector<HTMLButtonElement>('button[type="submit"]');
    const feedback = form?.querySelector<HTMLElement>('[role="status"]');
    const failure = form?.querySelector<HTMLElement>('[data-passkey-login-error]');
    const data = readPageData(script);
    if (!form || !button || !feedback || !failure || !data || !fallback.querySelector('a[href]')) return;

    form.addEventListener(presentationEvent, (event) => {
        const initial = stateFromEvent(event);
        // Keep the native control if its interaction already started.
        if (!initial || initial.pending || button === document.activeElement || button.hasAttribute('aria-busy')
            || fallback.contains(document.activeElement)) return;

        const root = createRoot(target);
        const render = (state: PasskeyPresentation) => root.render(<>
            <PasskeySignIn label={data.label} {...state} />
            {createPortal(<PasswordFallback {...data.password} />, navigation)}
        </>);
        flushSync(() => render(initial));
        if (!target.querySelector('button') || !navigation.querySelector('a[href]')) {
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
        fallback.remove();
        script.remove();
        target.hidden = false;
        navigation.hidden = false;
    }, { once: true });
}
