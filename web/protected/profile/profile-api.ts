import createClient from 'openapi-fetch';
import type { paths } from '../../shared/api/generated/account-v1';

export type OwnProfile = paths['/api/v1/account/profile']['get']['responses'][200]['content']['application/json']['data'];

export function getOwnProfile(signal?: AbortSignal) {
    return createClient<paths>({
        baseUrl: window.location.origin,
        credentials: 'same-origin',
        cache: 'no-store',
        redirect: 'error',
        headers: { Accept: 'application/json' },
    }).GET('/api/v1/account/profile', { signal });
}
