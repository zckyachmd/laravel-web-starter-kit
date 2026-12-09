import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';

type NotFoundCopy = { heading: string; description: string; action: string; home: string };

function NotFoundContent({ heading, description, action, home }: NotFoundCopy) {
    return <>
        <p className="status">
            <svg aria-hidden="true" width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" strokeWidth="1.3" strokeLinecap="round"><circle cx="8" cy="8" r="6" /><path d="M8 4.5v4M8 11h.01" /></svg>
            <span>HTTP 404</span>
        </p>
        <h1 id="error-title">{heading}</h1>
        <p className="description">{description}</p>
        <a className="action" href={home}>
            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round"><path d="m11 6-6 6 6 6M5 12h14" /></svg>
            {action}
        </a>
    </>;
}

export function enhanceNotFound() {
    const native = document.getElementById('error-copy-native');
    const handoff = document.getElementById('error-404-data');
    if (!native || !handoff?.textContent || native.contains(document.activeElement)) return;

    try {
        const copy = JSON.parse(handoff.textContent);
        if (!copy || !['heading', 'description', 'action', 'home'].every(key => typeof copy[key] === 'string')
            || new URL(copy.home, document.baseURI).origin !== location.origin) return;

        const mount = document.createElement('div');
        mount.className = native.className;
        mount.dataset.error404React = '';
        const root = createRoot(mount);
        flushSync(() => root.render(<NotFoundContent {...copy} />));
        if (!mount.querySelector('h1 + p + a')) {
            root.unmount();
            return;
        }
        native.replaceWith(mount);
    } catch {
        // Invalid data or a failed mount leaves the original document usable.
    }
}

enhanceNotFound();
