import { replace, useOutletContext, type LoaderFunctionArgs, type RouteObject } from 'react-router';
import { createUsersApi } from './users-api';
import { UsersPage } from './users-page';
import { UsersDetailPage } from './users-detail-page';
import { readUsersQuery, usersPath, usersSearch } from './users-query';
import { usersCopy } from './users-copy';

export function createUsersRoutes({ locale, timeZone = 'UTC', apiBaseUrl }: {
    locale: 'en' | 'id';
    timeZone?: string;
    apiBaseUrl?: string;
}): RouteObject[] {
    const api = createUsersApi(apiBaseUrl);
    const copy = usersCopy[locale];

    function Directory() {
        const shell = useOutletContext<{ timeZone?: string } | null>();
        return <>
            <header className="app-shell-page-heading">
                <div className="grid gap-field">
                    <h1 className="ui-heading ui-heading--display">{copy.results}</h1>
                    <p className="ui-text ui-text--base ui-text--muted">{copy.description}</p>
                </div>
            </header>
            <UsersPage locale={locale} timeZone={shell?.timeZone ?? timeZone} />
        </>;
    }

    function Detail() {
        const shell = useOutletContext<{ timeZone?: string } | null>();
        return <UsersDetailPage locale={locale} timeZone={shell?.timeZone ?? timeZone} />;
    }

    return [{
        path: usersPath,
        loader: usersLoader(api.list),
        Component: Directory,
        handle: copy.results,
        hydrateFallbackElement: <p className="ui-text ui-text--muted" role="status">{copy.loading}</p>,
    }, {
        path: usersPath + '/:user',
        loader: userDetailLoader(api.detail),
        Component: Detail,
        handle: copy.detail,
        hydrateFallbackElement: <p className="ui-text ui-text--muted" role="status">{copy.detailLoading}</p>,
    }];
}

function usersLoader(listUsers: ReturnType<typeof createUsersApi>['list']) {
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

function userDetailLoader(getUser: ReturnType<typeof createUsersApi>['detail']) {
    return async ({ params, request }: LoaderFunctionArgs) => {
        const user = params.user;
        if (!user) return { kind: 'missing' } as const;

        try {
            const { data, response } = await getUser(user, request.signal);
            if (data && response.headers.get('content-type')?.includes('application/json')) {
                return { kind: 'ready', member: data.data } as const;
            }
            if (response.status === 401) return { kind: 'expired' } as const;
            if (response.status === 403) return { kind: 'forbidden' } as const;
            if (response.status === 404) return { kind: 'missing' } as const;
        } catch (error) {
            if (request.signal.aborted) throw error;
        }

        return { kind: 'error' } as const;
    };
}

export type UserDetailResult = Awaited<ReturnType<ReturnType<typeof userDetailLoader>>>;
