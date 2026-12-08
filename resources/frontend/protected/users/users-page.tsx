import { useRef, useState, type ChangeEvent, type FormEvent } from 'react';
import { useLoaderData, useLocation, useNavigate, useNavigation, useRevalidator } from 'react-router';
import type { UsersResult } from '../../router';
import { usersCopy, type UsersLocale } from './users-copy';
import { pageSizes, readUsersQuery, roles, sortDirection, statuses, usersSearch, type UsersQuery } from './users-query';
import { UsersTable } from './users-table';
import './users.css';

export function UsersPage({ locale, timeZone }: { locale: UsersLocale; timeZone: string }) {
    const result = useLoaderData<UsersResult>();
    const location = useLocation();
    const navigate = useNavigate();
    const navigation = useNavigation();
    const revalidator = useRevalidator();
    const [edits, setEdits] = useState({ key: '', fields: {} as Record<string, string> });
    const copy = usersCopy[locale];
    const searchInput = useRef<HTMLInputElement>(null);
    const pending = navigation.state !== 'idle' || revalidator.state !== 'idle';
    const page = result.kind === 'ready' ? result.data : undefined;
    const pagination = page?.pagination;
    const invalid = result.kind === 'invalid' ? result.fields : [];
    const hasFilters = invalid.length > 0 || Object.keys(result.query).some((key) => key !== 'page');
    const fields = edits.key === location.key ? edits.fields : {};
    const number = new Intl.NumberFormat(locale);
    const fieldLabels = {
        q: copy.search, status: copy.status, role: copy.role, sort: copy.sort,
        dir: copy.direction, per_page: copy.size, page: copy.page,
    };

    function go(query: UsersQuery, replace = false) {
        const search = usersSearch(query);
        setEdits({ key: '', fields: {} });

        void navigate({ search, hash: location.hash }, { replace: replace || search === location.search });
    }

    function apply(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        const [sort, direction] = String(form.get('order')).split(':');
        const { query } = readUsersQuery(new URLSearchParams({
            q: String(form.get('q')),
            status: String(form.get('status')),
            role: String(form.get('role')),
            per_page: fields.per_page ?? String(result.query.per_page ?? ''),
            sort: fields.order ? sort : result.query.sort ?? '',
            dir: fields.order ? direction : result.query.dir ?? '',
        }));

        go(query, result.kind === 'invalid');
    }

    function change(name: string, value: string) {
        setEdits({ key: location.key, fields: { ...fields, [name]: value } });
    }

    function field(name: string, value: string, invalidField = false) {
        return {
            name,
            value: fields[name] ?? value,
            onChange: (event: ChangeEvent<HTMLInputElement | HTMLSelectElement>) => change(name, event.target.value),
            'aria-invalid': invalidField || undefined,
            'aria-describedby': invalidField ? 'pilot-users-status' : undefined,
        };
    }

    const range = pagination && page?.data.length
        ? copy.range(number.format((pagination.page - 1) * pagination.per_page + 1),
            number.format((pagination.page - 1) * pagination.per_page + page.data.length),
            number.format(pagination.total))
        : copy.empty;
    const message = result.kind === 'ready' ? range
        : result.kind === 'invalid' ? `${copy.invalid} (${new Intl.ListFormat(locale).format(invalid.map((name) => fieldLabels[name]))})`
            : copy[result.kind];

    return (
        <section className="ds-card pilot-users user-directory">
            <form className="pilot-users__filters" method="get" onSubmit={apply}>
                <label className="pilot-users__search ui-label">
                    {copy.search}
                    <input ref={searchInput} className="ui-input" type="search" maxLength={100} enterKeyHint="search"
                        autoComplete="off" placeholder={copy.searchHint} {...field('q', result.query.q ?? '', invalid.includes('q'))} />
                </label>
                <label className="ui-label">
                    {copy.status}
                    <select className="ui-select" {...field('status', result.query.status ?? '', invalid.includes('status'))}>
                        <option value="">{copy.allStatuses}</option>
                        {statuses.map((status) => <option key={status} value={status}>{copy[status]}</option>)}
                    </select>
                </label>
                <label className="ui-label">
                    {copy.role}
                    <select className="ui-select" {...field('role', result.query.role ?? '', invalid.includes('role'))}>
                        <option value="">{copy.allRoles}</option>
                        {roles.map((role) => <option key={role} value={role}>{copy.knownRoles[role]}</option>)}
                    </select>
                </label>
                <label className="ui-label">
                    {copy.sort}
                    <select className="ui-select" {...field('order', `${result.query.sort ?? 'name'}:${sortDirection(result.query)}`,
                        invalid.includes('sort') || invalid.includes('dir'))}>
                        {Object.entries(copy.sorts).map(([sort, label]) => <option key={sort} value={sort}>{label}</option>)}
                    </select>
                </label>
                <label className="ui-label">
                    {copy.size}
                    <select className="ui-select" {...field('per_page', String(result.query.per_page ?? 10), invalid.includes('per_page'))}>
                        {pageSizes.map((size) => <option key={size} value={size}>{number.format(size)}</option>)}
                    </select>
                </label>
                <div className="pilot-users__actions">
                    <button className="ui-button ui-button--primary" type="submit">{copy.apply}</button>
                    {hasFilters && (
                        <button className="ui-button ui-button--ghost" type="button" onClick={() => {
                            go({}, result.kind === 'invalid');
                            searchInput.current?.focus();
                        }}>
                            {copy.clear}
                        </button>
                    )}
                </div>
            </form>

            <div className="pilot-users__results-bar">
                <p className={`ui-text ${!pending && !['ready', 'invalid'].includes(result.kind) ? 'pilot-users__error' : 'ui-text--muted'}`}
                    id="pilot-users-status" role="status">{pending ? copy.loading : message}</p>
                <div className="pilot-users__actions">
                    {result.kind === 'expired' && (
                        <a className="ui-button ui-button--outline" href={location.pathname + location.search}>{copy.signIn}</a>
                    )}
                    <button className="ui-button ui-button--outline" type="button"
                        aria-disabled={pending || result.kind === 'invalid'}
                        onClick={() => { if (!pending && result.kind !== 'invalid') void revalidator.revalidate(); }}>
                        {result.kind === 'error' ? copy.retry : copy.reload}
                    </button>
                </div>
            </div>
            {page && page.data.length > 0 && (
                <UsersTable data={page.data} query={result.query} locale={locale} timeZone={timeZone} pending={pending} />
            )}
            <nav className="pilot-users__results-bar pilot-users__pager" aria-label={copy.pages}
                data-single-page={!pagination || pagination.last_page === 1}>
                {pagination && <p className="ui-text ui-text--muted">{copy.pageOf(number.format(pagination.page), number.format(pagination.last_page))}</p>}
                <div className="pilot-users__actions">
                    {([-1, 1] as const).map((step) => {
                        const target = (pagination?.page ?? 1) + step;
                        const disabled = pending || !pagination || target < 1 || target > pagination.last_page;
                        return (
                            <button key={step} className="ui-button ui-button--outline" type="button" aria-disabled={disabled}
                                onClick={() => { if (!disabled) go({ ...result.query, page: target }); }}>
                                {step === -1 ? copy.previous : copy.next}
                            </button>
                        );
                    })}
                </div>
            </nav>
        </section>
    );
}
