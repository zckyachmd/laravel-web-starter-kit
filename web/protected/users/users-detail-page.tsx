import { useEffect, useRef, type ReactNode } from 'react';
import { Link, useLoaderData, useLocation, useNavigationType, useRevalidator } from 'react-router';
import type { UserDetailResult } from './users-routes';
import { Badge } from '../../shared/ui/badge';
import { Button, buttonVariants } from '../../shared/ui/button';
import { usersCopy, type UsersLocale } from './users-copy';
import { readUsersQuery, usersPath, usersSearch } from './users-query';
import './users.css';

function DetailField({ label, children, breakAnywhere = false }: { label: string; children: ReactNode; breakAnywhere?: boolean }) {
    return (
        <div className="grid min-w-0 gap-field">
            <dt className="text-sm font-semibold">{label}</dt>
            <dd className={breakAnywhere ? 'break-all' : 'break-words'}>{children}</dd>
        </div>
    );
}

export function UsersDetailPage({ locale, timeZone }: { locale: UsersLocale; timeZone: string }) {
    const result = useLoaderData<UserDetailResult>();
    const { search, pathname, key, state } = useLocation();
    const navigationType = useNavigationType();
    const revalidator = useRevalidator();
    const copy = usersCopy[locale];
    const heading = useRef<HTMLHeadingElement>(null);
    const back = usersPath + usersSearch(readUsersQuery(new URLSearchParams(search)).query);

    useEffect(() => {
        if (navigationType === 'PUSH' && state?.focusHeading === true) {
            heading.current?.focus({ preventScroll: true });
        }
    }, [key, navigationType, state]);

    return (
        <section className="grid min-w-0 gap-group">
            <Link className="ui-button ui-button--back ui-button--md" to={back}>
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" className="ui-icon ui-icon--md ui-button__icon">
                    <path d="m14 6-6 6 6 6" />
                </svg>
                <span className="ui-button__back-label">{copy.backToUsers}</span>
            </Link>
            <header className="app-shell-page-heading">
                <div className="grid min-w-0 gap-field">
                    <h1 ref={heading} tabIndex={-1} className="ui-heading ui-heading--display break-words">
                        {result.kind === 'ready' ? result.member.name : copy.detail}
                    </h1>
                    {result.kind === 'ready' && <p className="ui-text ui-text--muted">{copy.detail}</p>}
                </div>
                {result.kind === 'ready' && <Badge variant={result.member.is_active ? 'success' : 'outline'}>
                    {result.member.is_active ? copy.active : copy.inactive}
                </Badge>}
            </header>
            {result.kind === 'ready' ? (
                <section className="ds-card">
                    <header className="ds-card__heading">
                        <h2 className="ui-heading ui-heading--subsection">{copy.accountInformation}</h2>
                    </header>
                    <dl className="grid gap-group sm:grid-cols-2">
                        <DetailField label={copy.email} breakAnywhere>{result.member.email}</DetailField>
                        <DetailField label={copy.username} breakAnywhere>{result.member.username ?? copy.noUsername}</DetailField>
                        <DetailField label={copy.role}>
                            {result.member.roles.length ? <span className="pilot-users__roles">
                                {result.member.roles.map((role) => <Badge key={role}>
                                    {Object.hasOwn(copy.knownRoles, role) ? copy.knownRoles[role as keyof typeof copy.knownRoles] : role}
                                </Badge>)}
                            </span> : copy.noRole}
                        </DetailField>
                        <DetailField label={copy.lastLogin}>
                            {result.member.last_login_at ? <time dateTime={result.member.last_login_at}>
                                {new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short', timeZone })
                                    .format(new Date(result.member.last_login_at))}
                            </time> : copy.never}
                        </DetailField>
                    </dl>
                </section>
            ) : (
                <div className="ds-card grid gap-group">
                    <p role="status" className="ui-text ui-text--muted">
                        {result.kind === 'missing' ? copy.detailMissing
                            : result.kind === 'expired' ? copy.expired
                            : result.kind === 'forbidden' ? copy.forbidden : copy.detailError}
                    </p>
                    {result.kind === 'expired' && <a href={pathname + search} className={buttonVariants('outline')}>{copy.signIn}</a>}
                    {result.kind === 'error' && <Button variant="outline" disabled={revalidator.state !== 'idle'}
                        onClick={() => void revalidator.revalidate()}>{copy.retry}</Button>}
                </div>
            )}
        </section>
    );
}
