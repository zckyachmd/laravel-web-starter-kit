import { useEffect, useRef } from 'react';
import { isRouteErrorResponse, useLocation, useRouteError } from 'react-router';
import { Button, buttonVariants } from '../../shared/ui/button';
import './workspace-route-error.css';

const copy = {
    en: {
        failed: 'This page couldn’t load',
        help: 'Reload the page to try again, or return to the dashboard.',
        missing: 'This page isn’t available',
        missingHelp: 'Return to the dashboard to find another page.',
        retry: 'Reload page',
        home: 'Go to dashboard',
    },
    id: {
        failed: 'Halaman ini gagal dimuat',
        help: 'Muat ulang untuk mencoba lagi, atau kembali ke dashboard.',
        missing: 'Halaman ini tidak tersedia',
        missingHelp: 'Kembali ke dashboard untuk membuka halaman lain.',
        retry: 'Muat ulang halaman',
        home: 'Buka dashboard',
    },
} as const;

export function WorkspaceRouteError({ locale, standalone = false }: { locale: keyof typeof copy; standalone?: boolean }) {
    const error = useRouteError();
    const { key } = useLocation();
    const missing = isRouteErrorResponse(error) && error.status === 404;
    const text = copy[locale];
    const title = missing ? text.missing : text.failed;
    const heading = useRef<HTMLHeadingElement>(null);

    useEffect(() => {
        if (standalone) document.title = title;
        heading.current?.focus();
    }, [key, standalone, title]);

    const content = <section className="ds-state ds-state--centered workspace-route-error" aria-labelledby="workspace-route-error-title">
        <div className="ds-state__icon workspace-route-error__icon" aria-hidden="true">
            <svg className="ui-icon ui-icon--lg" viewBox="0 0 24 24" fill="none" focusable="false">
                <path d="M7 3h6l6 6v10a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                <path d="M13 3v6h6m-7 3v2.5m0 3h.01" />
            </svg>
        </div>
        <div className="ds-state__copy">
            <h1 ref={heading} id="workspace-route-error-title" tabIndex={-1} className="ui-heading ui-heading--title workspace-route-error__heading">{title}</h1>
            <p className="ui-text ui-text--base ui-text--muted">{missing ? text.missingHelp : text.help}</p>
        </div>
        <div className="ds-state__actions workspace-route-error__actions">
            {!missing && <Button className="ui-button--lg" onClick={() => window.location.reload()}>{text.retry}</Button>}
            <a className={buttonVariants(missing ? 'primary' : 'ghost', 'ui-button--lg')} href="/dashboard">{text.home}</a>
        </div>
    </section>;

    return standalone ? <main className="workspace-route-error-page">{content}</main> : content;
}
