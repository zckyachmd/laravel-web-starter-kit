import { useId } from 'react';
import { usersCopy, type UsersLocale } from './users-copy';
import { sortDirection, type UsersPageData, type UsersQuery } from './users-query';

export function UsersTable({ data, query, locale, timeZone, pending }: {
    data: UsersPageData['data'];
    query: UsersQuery;
    locale: UsersLocale;
    timeZone: string;
    pending: boolean;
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
                        <th scope="col" aria-sort={sortedColumn === 'name' ? direction : undefined}>{copy.account}</th>
                        <th scope="col">{copy.status}</th>
                        <th scope="col">{copy.role}</th>
                        <th scope="col" aria-sort={sortedColumn === 'last_login' ? direction : undefined}>{copy.lastLogin}</th>
                    </tr>
                </thead>
                <tbody>
                    {data.map((user) => (
                        <tr key={user.uuid}>
                            <th scope="row">
                                <div>{user.name}</div>
                                <div className="ui-text--muted font-normal">{user.email}</div>
                            </th>
                            <td>
                                <span className={`ui-badge ui-badge--${user.is_active ? 'success' : 'outline'}`}>
                                    {user.is_active ? copy.active : copy.inactive}
                                </span>
                            </td>
                            <td>{user.roles.map((role) => Object.hasOwn(copy.knownRoles, role)
                                ? copy.knownRoles[role as keyof typeof copy.knownRoles]
                                : role).join(', ') || copy.noRole}</td>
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
