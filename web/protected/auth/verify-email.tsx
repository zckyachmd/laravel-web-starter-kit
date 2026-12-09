import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button } from '../../shared/ui/button';

type NativeAction = { action: string; csrf: string; label: string };

function readNativeAction(form: Element | null): NativeAction | undefined {
    if (!(form instanceof HTMLFormElement) || form.method !== 'post') return;
    const endpoint = new URL(form.action, window.location.href);
    const button = form.querySelector<HTMLButtonElement>('button[type=submit]');
    const token = form.elements.namedItem('_token');
    const label = button?.textContent?.trim();
    if (endpoint.origin !== window.location.origin || !label || button?.disabled
        || !(token instanceof HTMLInputElement) || !token.value) return;

    return { action: endpoint.href, csrf: token.value, label };
}

function VerifyEmail({ notice, resend, logout }: { notice: string; resend: NativeAction; logout: NativeAction }) {
    return <>
        <div className="ui-alert ui-alert--info" role="status">
            <div className="ui-alert__content">{notice}</div>
        </div>
        <form className="auth-form" method="post" action={resend.action}>
            <input type="hidden" name="_token" value={resend.csrf} />
            <Button type="submit" className="ui-button--lg">{resend.label}</Button>
        </form>
        <form className="auth-footer" method="post" action={logout.action}>
            <input type="hidden" name="_token" value={logout.csrf} />
            <button type="submit" className="ui-button ui-button--link ui-button--md">{logout.label}</button>
        </form>
    </>;
}

export function mountVerifyEmail(target: HTMLElement) {
    const fallback = target.previousElementSibling;
    if (!(fallback instanceof HTMLElement) || !fallback.hasAttribute('data-auth-verify-email-fallback')
        || fallback.contains(document.activeElement) || fallback.querySelector('[role=alert]')) return;

    const resend = readNativeAction(fallback.querySelector('.auth-form'));
    const logout = readNativeAction(fallback.querySelector('.auth-footer'));
    const notes = fallback.querySelectorAll('[data-auth-verify-email-note]');
    const [source] = notes;
    const text = source?.textContent?.trim();
    if (!resend || !logout || notes.length !== 1 || !text) return;

    const root = createRoot(target);
    flushSync(() => root.render(<VerifyEmail notice={text} resend={resend} logout={logout} />));
    if (target.querySelectorAll('form').length !== 2) return;

    fallback.remove();
    target.hidden = false;
}
