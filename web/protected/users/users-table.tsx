import { useId } from 'react';
import { Link } from 'react-router';
import { Badge } from '../../shared/ui/badge';
import { usersCopy, type UsersLocale } from './users-copy';
import { sortDirection, usersSearch, type UsersPageData, type UsersQuery } from './users-query';

function SortIcon({ direction }: { direction: 'asc' | 'desc' | null }) {
    const path = direction === 'asc' ? 'M6 15l6-6 6 6' : direction === 'desc' ? 'M6 9l6 6 6-6' : 'M8 9l4-4 4 4M8 15l4 4 4-4';

    return <svg className="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d={path} /></svg>;
}

export function UsersTable({ data, query, locale, timeZone, pending, onSort }: {
    data: UsersPageData['data'];
    query: UsersQuery;
    locale: UsersLocale;
    timeZone: string;
    pending: boolean;
    onSort: (sort: 'name' | 'last_login') => void;
}) {
    const captionId = useId();
    const copy = usersCopy[locale];
    const date = new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short', timeZone });
    const sortedColumn = query.sort ?? 'name';
    const direction = sortDirection(query) === 'asc' ? 'ascending' : 'descending';

    return (
        <div className="ds-table-region" role="region" aria-labelledby={captionId} tabIndex={0} aria-busy={pending}>
            <table className="ds-table">
                <caption id={captionId} className="sr-only">{copy.results}</caption>
                <thead>
                    <tr>
                        <th scope="col" aria-sort={sortedColumn === 'name' ? direction : undefined}>
                            <button className="ds-sort-control" type="button" onClick={() => onSort('name')}>{copy.account}
                                <SortIcon direction={sortedColumn === 'name' ? (direction === 'ascending' ? 'asc' : 'desc') : null} />
                            </button>
                        </th>
                        <th scope="col">{copy.status}</th>
                        <th scope="col">{copy.role}</th>
                        <th scope="col" aria-sort={sortedColumn === 'last_login' ? direction : undefined}>
                            <button className="ds-sort-control" type="button" onClick={() => onSort('last_login')}>{copy.lastLogin}
                                <SortIcon direction={sortedColumn === 'last_login' ? (direction === 'ascending' ? 'asc' : 'desc') : null} />
                            </button>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {data.map((user) => (
                        <tr key={user.uuid}>
                            <th scope="row">
                                <Link className="ui-text-link" to={{
                                    pathname: '/admin/pilot/users/' + encodeURIComponent(user.uuid),
                                    search: usersSearch(query),
                                }}>{user.name}</Link>
                                <div className="ui-text--muted font-normal">{user.email}</div>
                            </th>
                            <td>
                                <Badge variant={user.is_active ? 'success' : 'outline'}>
                                    {user.is_active ? copy.active : copy.inactive}
                                </Badge>
                            </td>
                            <td>
                                {user.roles.length ? <div className="pilot-users__roles">
                                    {user.roles.map((role) => <Badge key={role}>
                                        {Object.hasOwn(copy.knownRoles, role) ? copy.knownRoles[role as keyof typeof copy.knownRoles] : role}
                                    </Badge>)}
                                </div> : <span className="ui-text ui-text--sm ui-text--muted">{copy.noRole}</span>}
                            </td>
                            <td>{user.last_login_at
                                ? <time dateTime={user.last_login_at}>{date.format(new Date(user.last_login_at))}</time>
                                : <span className="ui-text--muted">{copy.never}</span>}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
