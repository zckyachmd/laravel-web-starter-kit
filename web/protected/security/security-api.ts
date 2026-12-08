import createClient from 'openapi-fetch';
import type { paths } from '../../shared/api/generated/account-v1';

export function securityClient() {
    return createClient<paths>({
        baseUrl: window.location.origin,
        credentials: 'same-origin',
        cache: 'no-store',
        redirect: 'error',
        headers: { Accept: 'application/json' },
    });
}

export function securityWriteHeaders() {
    const token = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1];
    if (!token) throw new Error('Missing CSRF token');
    return { 'X-XSRF-TOKEN': decodeURIComponent(token) };
}
