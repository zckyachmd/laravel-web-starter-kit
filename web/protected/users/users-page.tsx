import { useEffect, useRef, useState, type ChangeEvent, type FormEvent } from 'react';
import { useLoaderData, useLocation, useNavigate, useNavigation, useRevalidator } from 'react-router';
import type { UsersResult } from './users-routes';
import { Button, buttonVariants } from '../../shared/ui/button';
import { Select } from '../../shared/ui/select';
import { toast } from '../../shared/ui/sonner';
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
    const [filterPanel, setFilterPanel] = useState<{ key: string; open: boolean } | null>(null);
    const [edits, setEdits] = useState({ key: '', fields: {} as Record<string, string> });
    const copy = usersCopy[locale];
    const searchInput = useRef<HTMLInputElement>(null);
    const focusResult = useRef(false);
    const pending = navigation.state !== 'idle' || revalidator.state !== 'idle';
    const page = result.kind === 'ready' ? result.data : undefined;
    const pagination = page?.pagination;
    const invalid = result.kind === 'invalid' ? result.fields : [];
    const advancedKeys = ['status', 'role'];
    const filtersOpen = filterPanel?.key === location.key ? filterPanel.open
        : invalid.some((key) => advancedKeys.includes(key));
    const hasFiltersApplied = Boolean(result.query.q || result.query.status || result.query.role);
    const hasFilters = invalid.length > 0 || hasFiltersApplied;
    const fields = edits.key === location.key ? edits.fields : {};
    const number = new Intl.NumberFormat(locale);
    const fieldLabels = {
        q: copy.search, status: copy.status, role: copy.role, sort: copy.sort,
        dir: copy.direction, per_page: copy.size, page: copy.page,
    };

    function go(query: UsersQuery, replace = false) {
        focusResult.current = false;
        const search = usersSearch(query);
        setEdits({ key: '', fields: {} });

        void navigate({ search, hash: location.hash }, { replace: replace || search === location.search });
    }

    function apply(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        const { query } = readUsersQuery(new URLSearchParams({
            q: String(form.get('q')),
            status: String(form.get('status')),
            role: String(form.get('role')),
            sort: result.query.sort ?? '',
            dir: result.query.dir ?? '',
            per_page: result.query.per_page ? String(result.query.per_page) : '',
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
            onChange: (event: ChangeEvent<HTMLInputElement>) => change(name, event.target.value),
            'aria-invalid': invalidField || undefined,
            'aria-describedby': invalidField ? 'pilot-users-results-status' : undefined,
        };
    }

    const range = pagination && page?.data.length
        ? copy.range(number.format((pagination.page - 1) * pagination.per_page + 1),
            number.format((pagination.page - 1) * pagination.per_page + page.data.length),
            number.format(pagination.total))
        : copy.emptyCount;
    const message = result.kind === 'ready' ? range
        : result.kind === 'invalid' ? `${copy.invalid} (${new Intl.ListFormat(locale).format(invalid.map((name) => fieldLabels[name]))})`
            : copy[result.kind];

    useEffect(() => {
        if (pending || result.kind !== 'ready' || !focusResult.current) return;

        const target = document.querySelector<HTMLElement>('.pilot-users .ds-table-region')
            ?? document.getElementById('pilot-users-results-status');
        if (target) {
            target.focus();
            focusResult.current = false;
        }
    }, [pending, result]);

    return (
        <section className="ds-card pilot-users user-directory">
            <div className="ds-table-stack">
                <div className="ds-table-toolbar">
                    <form className="ds-table-toolbar__controls pilot-users__filters" method="get" onSubmit={apply}
                        role="search" aria-label={copy.filters} data-pilot-filters-collapsed={filtersOpen ? undefined : ''}>
                        <div className="ds-table-toolbar__search pilot-users__search">
                            <label className="ui-label" htmlFor="pilot-users-search">{copy.search}</label>
                            <span className="ds-search-control">
                                                        <svg className="ui-icon ui-icon--sm" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <circle cx="10.5" cy="10.5" r="6.5" />
                                    <path d="m16 16 4 4" />
                                </svg>
                                <input id="pilot-users-search" ref={searchInput} className="ui-input" type="search" maxLength={100} enterKeyHint="search"
                                    autoComplete="off" placeholder={copy.searchHint} {...field('q', result.query.q ?? '', invalid.includes('q'))} />
                            </span>
                        </div>
                        <Button variant="secondary" className="pilot-users__filters-toggle"
                            aria-expanded={filtersOpen} aria-controls="pilot-users-filters pilot-users-actions"
                            onClick={() => setFilterPanel({ key: location.key, open: !filtersOpen })}>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                        strokeWidth="1.7" strokeLinecap="round" aria-hidden="true">
                        <path d="M4 7h5m4 0h7M4 17h9m4 0h3M9 4v6m4 4v6" />
                    </svg>
                    {copy.filters}
                    {hasFiltersApplied && <>
                        <span className="ds-table-toolbar__active" aria-hidden="true" />
                        <span className="sr-only"> {copy.filterActive}</span>
                    </>}
                </Button>
                        <div className="ds-table-toolbar__filters pilot-users__advanced" id="pilot-users-filters" data-expanded={filtersOpen}>
                            <div className="pilot-users__field">
                        <label className="ui-label" htmlFor="pilot-users-status">{copy.status}</label>
                        <Select id="pilot-users-status" name="status" value={fields.status ?? result.query.status ?? ''}
                            options={statuses.map((status) => ({ value: status, label: copy[status] }))} placeholder={copy.allStatuses} allowEmpty
                            onValueChange={(value) => change('status', value)} aria-invalid={invalid.includes('status')}
                            aria-describedby={invalid.includes('status') ? 'pilot-users-results-status' : undefined} />
                            </div>
                            <div className="pilot-users__field">
                        <label className="ui-label" htmlFor="pilot-users-role">{copy.role}</label>
                        <Select id="pilot-users-role" name="role" value={fields.role ?? result.query.role ?? ''}
                            options={roles.map((role) => ({ value: role, label: copy.knownRoles[role] }))} placeholder={copy.allRoles} allowEmpty
                            onValueChange={(value) => change('role', value)} aria-invalid={invalid.includes('role')}
                            aria-describedby={invalid.includes('role') ? 'pilot-users-results-status' : undefined} />
                            </div>
                        </div>
                        <div className="ds-table-toolbar__actions" id="pilot-users-actions">
                            {hasFilters && <Button variant="ghost" onClick={(event) => {
                                go({}, result.kind === 'invalid');
                                if (event.detail === 0) searchInput.current?.focus({ preventScroll: true });
                                toast.success(copy.filtersCleared, { id: 'users-filters-cleared' });
                            }}>
                                <svg className="ui-icon ui-icon--sm ui-button__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                    <path d="M20 4H4l6 7v5l3 2m7-14-5 5m1 3 5 5m0-5-5 5" />
                                </svg>
                                {copy.clear}
                            </Button>}
                            <Button type="submit" aria-label={copy.apply}>{copy.applyCompact}</Button>
                        </div>
                    </form>
                </div>
                {result.kind === 'ready' && page?.data.length ? <p className="sr-only" id="pilot-users-results-status" role="status">{pending ? copy.loading : message}</p> : null}
                {result.kind !== 'ready' || !page ? (
                    <div className="ds-table-region__empty">
                        <p className="pilot-users__error" id="pilot-users-results-status" role="status" tabIndex={-1}>{pending ? copy.loading : message}</p>
                        {result.kind === 'expired' && <a className={buttonVariants('outline')} href={location.pathname + location.search}>{copy.signIn}</a>}
                        {['error', 'unavailable'].includes(result.kind) && <Button variant="outline" onClick={() => {
                            focusResult.current = true;
                            void revalidator.revalidate();
                        }}>{result.kind === 'error' ? copy.retry : copy.reload}</Button>}
                    </div>
                ) : <UsersTable data={page.data} query={result.query} locale={locale} timeZone={timeZone} pending={pending}
                    onSort={(sort) => go({ ...result.query, sort, dir: sort === (result.query.sort ?? 'name') ? (sortDirection(result.query) === 'asc' ? 'desc' : 'asc') : sort === 'last_login' ? 'desc' : 'asc', page: undefined })} />}
                <div className="ds-pagination ds-pagination--compact pilot-users__pager">
                    <div className="ds-pagination__meta">
                        {pagination && <div className="ds-page-size"><label className="ui-label" htmlFor="pilot-users-per-page">{copy.size}</label>
                            <Select id="pilot-users-per-page" name="per_page" className="ui-select--sm" value={String(pagination.per_page)}
                                options={pageSizes.map((size) => ({ value: String(size), label: number.format(size) }))} placeholder={copy.size}
                                onValueChange={(value) => go({ ...result.query, per_page: Number(value) as UsersQuery['per_page'], page: undefined })} />
                        </div>}
                        <p>{pagination ? range : null}</p>
                        {pagination && pagination.last_page > 1 && <nav className="ds-pagination__links" aria-label={copy.pages}>
                            <button className="ds-action-link" type="button" aria-disabled={pending || pagination.page === 1}
                                onClick={() => { if (!pending && pagination.page > 1) go({ ...result.query, page: pagination.page - 1 }); }}>
                                <svg className="ui-icon ui-icon--sm" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m14 6-6 6 6 6" /></svg>
                                <span className="sr-only">{copy.previous}</span>
                            </button>
                            <span aria-current="page">
                                <span aria-hidden="true">{number.format(pagination.page)} / {number.format(pagination.last_page)}</span>
                                <span className="sr-only">{copy.pageOf(number.format(pagination.page), number.format(pagination.last_page))}</span>
                            </span>
                            <button className="ds-action-link" type="button" aria-disabled={pending || pagination.page === pagination.last_page}
                                onClick={() => { if (!pending && pagination.page < pagination.last_page) go({ ...result.query, page: pagination.page + 1 }); }}>
                                <svg className="ui-icon ui-icon--sm" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m10 6 6 6-6 6" /></svg>
                                <span className="sr-only">{copy.next}</span>
                            </button>
                        </nav>}
                    </div>
                </div>
            </div>
        </section>
    );
}
