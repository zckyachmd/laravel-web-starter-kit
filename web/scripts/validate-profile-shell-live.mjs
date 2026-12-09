// Point this check only at disposable Laravel with synthetic accounts. Do not use real session cookies.
import assert from 'node:assert/strict';
import { profileShellPath, readProfileShellContract } from './profile-shell-contract.mjs';

const { PROFILE_SHELL_API_URL, PROFILE_SHELL_API_COOKIE } = process.env;
assert.ok(PROFILE_SHELL_API_URL, 'Set PROFILE_SHELL_API_URL to the disposable Laravel ProfileShell endpoint.');
const url = new URL(PROFILE_SHELL_API_URL);
assert.ok(url.protocol === 'http:' && ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname)
    && !url.username && !url.password && !url.search && !url.hash && url.pathname === profileShellPath,
'Use a loopback HTTP ProfileShell URL without embedded credentials, query, or fragment.');

const contract = await readProfileShellContract();
const expected = Number(process.env.PROFILE_SHELL_API_EXPECTED_STATUS ?? (PROFILE_SHELL_API_COOKIE ? 200 : 401));
assert.ok(contract.statuses.includes(expected), 'Expected status must be documented by account-v1 OpenAPI.');
const response = await fetch(url, {
    headers: { Accept: 'application/json', ...(PROFILE_SHELL_API_COOKIE ? { Cookie: PROFILE_SHELL_API_COOKIE } : {}) },
    redirect: 'error', signal: AbortSignal.timeout(10_000),
});
assert.equal(response.status, expected);
assert.match(response.headers.get('content-type') ?? '', /^application\/json(?:\s*;|$)/i);
const cache = (response.headers.get('cache-control') ?? '').toLowerCase().split(',').map((directive) => directive.trim());
assert.ok(cache.includes('private') && cache.includes('no-store'), 'Expected private, no-store cache directives.');

const payload = await response.json();
if (expected === 200) {
    contract.assertSuccess(payload);
} else {
    // OpenAPI declares these statuses but does not restrict their bodies.
    const code = { 401: 'unauthenticated', 403: 'forbidden', 404: 'not_found' }[expected];
    assert.ok(code && payload?.code === code, 'Expected Laravel’s JSON error code for the status.');
}
console.log(`Live ProfileShell HTTP ${response.status} conforms to account-v1 and private, no-store.`);
