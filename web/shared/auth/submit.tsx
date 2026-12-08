import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { Button } from '../ui/button';

export function mountAuthSubmit(target: HTMLElement) {
    const fallback = target.previousElementSibling;
    if (!(fallback instanceof HTMLButtonElement) || !fallback.hasAttribute('data-auth-submit-fallback')) return;

    const form = target.closest('form');
    const label = fallback.textContent?.trim();
    if (!form || fallback.form !== form || !label || fallback.type !== 'submit' || fallback.disabled
        || fallback === document.activeElement || fallback.hasAttribute('data-password-fallback')) return;
    if (['name', 'value', 'formaction', 'formenctype', 'formmethod', 'formnovalidate', 'formtarget']
        .some((attribute) => fallback.hasAttribute(attribute))) return;

    const root = createRoot(target);
    flushSync(() => root.render(<Button type="submit" className="ui-button--lg">{label}</Button>));
    if (!target.querySelector('button[type="submit"]')) return;

    fallback.remove();
    target.hidden = false;
}
