import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';

type SessionRow = {
    device: string;
    active: string;
    action: { href: string; label: string; name: string };
};
type SessionList = { rows: SessionRow[] } | { empty: string };

export function DeviceSessionsList({ data, showActions = true }: { data: SessionList; showActions?: boolean }) {
    if ('empty' in data) {
        return <p className="ui-text ui-text--sm ui-text--muted">{data.empty}</p>;
    }

    return (
        <ul className="account-session-list" role="list">
            {data.rows.map(({ device, active, action }) => (
                <li key={action.href} className="account-session-row">
                    <span className="account-security-feature__icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" className="ui-icon ui-icon--sm">
                            <rect x="3" y="4" width="18" height="13" rx="2" />
                            <path d="M8 21h8m-4-4v4" />
                        </svg>
                    </span>
                    <div className="grid min-w-0 gap-field">
                        <h3 className="ui-heading ui-heading--label">{device}</h3>
                        <p className="ui-text ui-text--sm ui-text--muted">{active}</p>
                    </div>
                    {showActions && <a className="ui-button ui-button--ghost ui-button--lg" href={action.href} aria-label={action.label}>
                        {action.name}
                    </a>}
                </li>
            ))}
        </ul>
    );
}

function readList(fallback: Element): SessionList | null {
    const list = fallback.querySelector('.account-session-list');
    if (!list) {
        const empty = fallback.querySelector('p')?.textContent?.trim();
        return empty ? { empty } : null;
    }

    const rows: SessionRow[] = [];
    for (const entry of list.querySelectorAll(':scope > .account-session-row')) {
        const device = entry.querySelector('h3')?.textContent?.trim();
        const active = entry.querySelector('p')?.textContent?.trim();
        const action = entry.querySelector<HTMLAnchorElement>('a[href]');
        const label = action?.getAttribute('aria-label');
        const name = action?.textContent?.trim();

        // Keep Laravel's existing opaque links; never expose raw IDs or handle revocations here.
        if (!device || !active || !action || !label || !name || action.origin !== window.location.origin) return null;
        rows.push({ device, active, action: { href: action.href, label, name } });
    }

    return rows.length ? { rows } : null;
}

export function mountDeviceSessionsList(element: HTMLElement) {
    const fallback = element.previousElementSibling;
    if (fallback?.id !== 'device-sessions-list-fallback' || fallback.contains(document.activeElement)) return;

    const data = readList(fallback);
    if (!data) return;

    const root = createRoot(element);
    // Avoid dropping focus if the user reaches the server-rendered links before the module loads.
    flushSync(() => root.render(<DeviceSessionsList data={data} />));
    if (!element.firstElementChild) return;

    fallback.remove();
    element.classList.add('contents');
    element.hidden = false;
}
