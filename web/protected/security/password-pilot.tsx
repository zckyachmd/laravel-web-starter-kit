import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';

export function PasswordIntro({ title, description }: { title: string; description: string }) {
    return (
        <header className="grid gap-field">
            <h2 className="ui-heading ui-heading--section">{title}</h2>
            <p className="ui-text ui-text--base ui-text--muted">{description}</p>
        </header>
    );
}

export function PasswordActions({ cancelHref, cancel, submit }: { cancelHref: string; cancel: string; submit: string }) {
    return (
        <div className="flex flex-wrap gap-action">
            <a href={cancelHref} className="ui-button ui-button--outline ui-button--lg">{cancel}</a>
            <button type="submit" className="ui-button ui-button--primary ui-button--lg">{submit}</button>
        </div>
    );
}

export function mountPasswordSection(element: HTMLElement) {
    const part = element.dataset.accountPasswordPilot;
    const fallback = element.previousElementSibling;
    if ((part !== 'intro' && part !== 'actions')
        || fallback?.getAttribute('data-password-pilot-fallback') !== part
        || fallback.contains(document.activeElement)) return;

    const label = (selector: string) => fallback.querySelector(selector)?.textContent?.trim();
    let content;
    if (part === 'intro') {
        const title = label('h2');
        const description = label('p');
        if (!title || !description) return;
        content = <PasswordIntro title={title} description={description} />;
    } else {
        const link = fallback.querySelector<HTMLAnchorElement>('a[href]');
        const cancel = label('a');
        const submit = label('button[type="submit"]');
        const cancelHref = link?.getAttribute('href');
        if (!link || link.origin !== window.location.origin || !cancelHref || !cancel || !submit || !element.closest('form')) return;
        content = <PasswordActions cancelHref={cancelHref} cancel={cancel} submit={submit} />;
    }

    const root = createRoot(element);
    // Preserve the original form and its inputs; only replace this section after commit.
    flushSync(() => root.render(content));
    if (!element.firstElementChild) return;
    fallback.remove();
    element.classList.add('contents');
    element.hidden = false;
}
