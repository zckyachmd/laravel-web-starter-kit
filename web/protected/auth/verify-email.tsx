import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button } from '../../shared/ui/button';

type NativeAction = { path: string; label: string };

type VerifyEmailPageData = {
    notice: string;
    errors: string[];
    errorHeading: string;
    csrf: string;
    resend: NativeAction;
    logout: NativeAction;
};

function isText(value: unknown): value is string {
    return typeof value === 'string' && value.trim().length > 0;
}

function isNativeAction(action: unknown): action is NativeAction {
    if (!action || typeof action !== 'object' || !('path' in action) || !('label' in action)) return false;
    return isText(action.path) && action.path.startsWith('/') && !action.path.startsWith('//')
        && new URL(action.path, window.location.origin).origin === window.location.origin && isText(action.label);
}

function readPageData(script: HTMLScriptElement): VerifyEmailPageData | undefined {
    try {
        const data = JSON.parse(script.textContent ?? '') as Partial<VerifyEmailPageData> | null;

        if (data && isText(data.notice) && isText(data.errorHeading) && isText(data.csrf)
            && Array.isArray(data.errors) && data.errors.every(isText)
            && isNativeAction(data.resend) && isNativeAction(data.logout)) {
            return {
                notice: data.notice, errorHeading: data.errorHeading, errors: data.errors,
                csrf: data.csrf, resend: data.resend, logout: data.logout,
            };
        }
    } catch {
        // An invalid document handoff leaves the native page in place.
    }
}

function VerifyEmailPage({ notice, errors, errorHeading, csrf, resend, logout }: VerifyEmailPageData) {
    return <>
        {errors.length > 0 && <div className="ui-alert ui-alert--danger" role="alert">
            <div className="ui-alert__content">
                <p>{errorHeading}</p>
                <ul>{errors.map((error, index) => <li key={index}>{error}</li>)}</ul>
            </div>
        </div>}
        <div className="ui-alert ui-alert--info" role="status">
            <div className="ui-alert__content">{notice}</div>
        </div>
        <form className="auth-form" method="post" action={resend.path}>
            <input type="hidden" name="_token" value={csrf} />
            <Button type="submit" className="ui-button--lg">{resend.label}</Button>
        </form>
        <form className="auth-footer" method="post" action={logout.path}>
            <input type="hidden" name="_token" value={csrf} />
            <button type="submit" className="ui-button ui-button--link ui-button--md">{logout.label}</button>
        </form>
    </>;
}

export function mountVerifyEmail(target: HTMLElement, fallback: HTMLElement, script: HTMLScriptElement) {
    if (fallback.contains(document.activeElement)) return;
    const data = readPageData(script);
    if (!data) return;

    const root = createRoot(target);
    flushSync(() => root.render(<VerifyEmailPage {...data} />));
    if (target.querySelectorAll('form').length !== 2) {
        root.unmount();
        return;
    }

    fallback.remove();
    script.remove();
    target.hidden = false;
}
