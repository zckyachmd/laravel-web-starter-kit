import createClient from 'openapi-fetch';
import type { paths } from '../../shared/api/generated/users-v1';
import type { UsersQuery } from './users-query';

export function createUsersApi(baseUrl = window.location.origin) {
    const client = createClient<paths>({
        baseUrl,
        credentials: 'same-origin',
        cache: 'no-store',
        redirect: 'error',
        headers: { Accept: 'application/json' },
    });

    return {
        list: (query: UsersQuery, signal: AbortSignal) =>
            client.GET('/api/v1/users', { params: { query }, signal }),
        detail: (user: string, signal: AbortSignal) =>
            client.GET('/api/v1/users/{user}', { params: { path: { user } }, signal }),
    };
}
