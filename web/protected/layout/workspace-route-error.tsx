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

    const content = <section className="ds-state" aria-labelledby="workspace-route-error-title">
        <div className="ds-state__copy">
            <h1 ref={heading} id="workspace-route-error-title" tabIndex={-1} className="ui-heading ui-heading--section workspace-route-error__heading">{title}</h1>
            <p className="ui-text ui-text--base ui-text--muted">{missing ? text.missingHelp : text.help}</p>
        </div>
        <div className="flex flex-wrap gap-action">
            {!missing && <Button className="ui-button--lg" onClick={() => window.location.reload()}>{text.retry}</Button>}
            <a className={buttonVariants(missing ? 'primary' : 'outline', 'ui-button--lg')} href="/dashboard">{text.home}</a>
        </div>
    </section>;

    return standalone ? <main className="mx-auto max-w-2xl p-4 sm:p-8">{content}</main> : content;
}
