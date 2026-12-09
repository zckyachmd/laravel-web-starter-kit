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

export function mountPasskeySignIn(target: HTMLElement) {
    const form = target.closest<HTMLFormElement>('form[data-passkey-form][data-mode="login"]');
    const button = form?.querySelector<HTMLButtonElement>('button[type="submit"]');
    const feedback = form?.querySelector<HTMLElement>('[role="status"]');
    const failure = form?.querySelector<HTMLElement>('[data-passkey-login-error]');
    const label = button?.textContent?.trim();
    if (!form || !button || !feedback || !failure || !label) return;

    const enhance = () => {
        // Leave an already focused or in-progress fallback undisturbed.
        if (button === document.activeElement || button.hasAttribute('aria-busy')) return;

        const root = createRoot(target);
        const render = (state: PasskeyPresentation) => root.render(<PasskeySignIn label={label} {...state} />);
        flushSync(() => render({
            disabled: button.disabled,
            pending: false,
            status: feedback.textContent,
            error: failure.textContent,
        }));
        if (!target.querySelector('button')) return;

        form.addEventListener(presentationEvent, (event) => render((event as CustomEvent<PasskeyPresentation>).detail));
        button.remove();
        feedback.remove();
        failure.remove();
        target.hidden = false;
    };

    if (form.hasAttribute('data-passkey-login-bound')) enhance();
    else form.addEventListener(presentationEvent, enhance, { once: true });
}
