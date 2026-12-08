import { createBrowserRouter, replace, type LoaderFunctionArgs } from 'react-router';
import { createUsersApi } from './protected/users/users-api';
import { UsersPage } from './protected/users/users-page';
import { readUsersQuery, usersSearch } from './protected/users/users-query';
import { usersCopy } from './protected/users/users-copy';

export function createUsersRouter({ locale, timeZone, apiBaseUrl }: {
    locale: 'en' | 'id';
    timeZone: string;
    apiBaseUrl?: string;
}) {
    const listUsers = createUsersApi(apiBaseUrl);
    const copy = usersCopy[locale];

    return createBrowserRouter([{
        path: '/admin/pilot/users',
        loader: usersLoader(listUsers),
        element: <UsersPage locale={locale} timeZone={timeZone} />,
        hydrateFallbackElement: <p className="ui-text ui-text--muted" role="status">{copy.loading}</p>,
    }]);
}

function usersLoader(listUsers: ReturnType<typeof createUsersApi>) {
    return async ({ request }: LoaderFunctionArgs) => {
        const url = new URL(request.url);
        const { query, fields } = readUsersQuery(url.searchParams);

        if (fields.length) {
            return { kind: 'invalid', query, fields } as const;
        }

        try {
            const { data, error, response } = await listUsers(query, request.signal);

            if (data && response.headers.get('content-type')?.includes('application/json')) {
                const canonical = usersSearch({ ...data.query, page: data.pagination.page });
                if (canonical !== usersSearch(query)) {
                    return replace(url.pathname + canonical);
                }
                return { kind: 'ready', query, data } as const;
            }
            if (response.status === 422 && error?.code === 'invalid_query') {
                return { kind: 'invalid', query: error.canonical_query, fields: error.invalid_fields } as const;
            }
            if (response.status === 401) return { kind: 'expired', query } as const;
            if (response.status === 403) return { kind: 'forbidden', query } as const;
            if (response.status === 404) return { kind: 'unavailable', query } as const;
        } catch (error) {
            if (request.signal.aborted) throw error;
        }

        return { kind: 'error', query } as const;
    };
}

export type UsersResult = Exclude<Awaited<ReturnType<ReturnType<typeof usersLoader>>>, Response>;
