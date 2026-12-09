import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { createInterface } from 'node:readline';
import { fileURLToPath } from 'node:url';
import { readFile } from 'node:fs/promises';
import Ajv2020 from 'ajv/dist/2020.js';
import addFormats from 'ajv-formats';
import { parse } from 'yaml';
import { profileShellPath as shellPath, readProfileShellContract } from './profile-shell-contract.mjs';

const child = spawn(process.execPath, [fileURLToPath(new URL('../preview.mjs', import.meta.url))], {
    env: { ...process.env, WEB_PREVIEW_PORT: '0' },
    stdio: ['ignore', 'pipe', 'inherit'],
});
const lines = createInterface({ input: child.stdout });
const closed = once(child, 'exit');
try {
    const [line] = await Promise.race([
        once(lines, 'line', { signal: AbortSignal.timeout(10_000) }),
        closed.then(([code]) => { throw new Error(`Standalone preview exited before startup (${code}); build web/ first.`); }),
    ]);
    const url = line.match(/^React preview: (http:\/\/127\.0\.0\.1:\d+)\/admin\/users$/)?.[1];
    assert.ok(url, 'Expected the standalone preview to report its loopback origin');
    const get = (path, options) => fetch(url + path, options);

    for (const path of ['/dashboard', '/dashboard/help']) {
        const response = await get(path);
        assert.equal(response.status, 200);
        assert.match(response.headers.get('content-type'), /text\/html/);
        const markup = await response.text();
        assert.match(markup, /name="robots" content="noindex"/);
        assert.ok(markup.includes(`data-shell-url="${shellPath}"`));
        assert.match(markup, /data-brand="Workspace preview"/);
        const asset = markup.match(/src="(\/assets\/[^"]+\.js)"/)?.[1];
        assert.ok(asset && (await get(asset)).ok);
    }

    for (const screen of ['login', 'register']) {
        const path = `/__preview/auth/${screen}`;
        const document = await get(path);
        assert.equal(document.status, 200);
        assert.equal(document.headers.get('set-cookie'), null);
        assert.equal(document.headers.get('cache-control'), 'no-store');
        assert.match(document.headers.get('content-security-policy'), /form-action 'none'/);
        const markup = await document.text();
        assert.match(markup, /name="robots" content="noindex"/);
        assert.match(markup, /id="auth-preview"/);
        assert.doesNotMatch(markup, /<form\b/);
        const asset = markup.match(/src="(\/assets\/[^"]+\.js)"/)?.[1];
        assert.ok(asset && (await get(asset)).ok);
        assert.equal((await get(path, { method: 'POST' })).status, 405);
        assert.equal((await get(`/${screen}`)).status, 404);
    }

    const shell = await get(shellPath);
    assert.equal(shell.status, 200);
    assert.match(shell.headers.get('cache-control'), /no-store/);
    const payload = await shell.json();
    (await readProfileShellContract()).assertSuccess(payload);
    const targets = payload.data.navigation.flatMap(({ links }) => links.map(({ url }) => url));
    assert.deepEqual(targets, ['/dashboard', '/dashboard/help']);
    assert.deepEqual(payload.data.commands.map(({ url }) => url), targets);
    assert.equal(payload.data.account.logout, null);
    assert.equal((await get(payload.data.appearance.url, { method: 'PATCH' })).status, 405);

    for (const path of ['/account/profile', '/account/profile/edit', '/account/profile/photo/edit', '/account/preferences']) {
        const response = await get(path);
        assert.equal(response.status, 200);
        assert.match(await response.text(), /data-shell-url=""/);
    }
    for (const [feature, title] of [['profile', 'Account profile'], ['preferences', 'Account preferences']]) {
        const comparison = await get(`/account/${feature}/react`);
        assert.equal(comparison.status, 200);
        const markup = await comparison.text();
        assert.ok(markup.includes(`id="workspace-app" data-${feature}-pilot`));
        assert.ok(markup.includes(`<title>${title}</title>`));
        const asset = markup.match(/src="(\/assets\/[^"]+\.js)"/)?.[1];
        assert.ok(asset && (await get(asset)).ok);
    }

    for (const path of ['/admin/users', '/api/v1/users',
        '/api/v1/account/profile', '/api/v1/account/preferences']) {
        assert.equal((await get(path)).status, 200);
    }
    const overviewPath = '/account/security';
    const sessionsPath = overviewPath + '/sessions';
    for (const [path, marker] of [[overviewPath, 'data-security-overview'], [sessionsPath, 'data-security-sessions-preview']]) {
        const response = await get(path);
        assert.equal(response.status, 200);
        assert.match(response.headers.get('cache-control'), /no-store/);
        const markup = await response.text();
        assert.match(markup, /name="robots" content="noindex"/);
        assert.ok(markup.includes(marker));
        assert.doesNotMatch(markup, /preview-only-firefox/);
        const asset = markup.match(/src="(\/assets\/[^"]+\.js)"/)?.[1];
        assert.ok(asset && (await get(asset)).ok);
    }
    const account = parse(await readFile(new URL('../../docs/contracts/account-v1.openapi.yaml', import.meta.url), 'utf8'));
    const ajv = new Ajv2020({ strict: false });
    addFormats(ajv);
    for (const [path, query] of [[overviewPath, ''], [sessionsPath, ''], [sessionsPath, '?page=2'], [sessionsPath, '?page=3']]) {
        const api = '/api/v1' + path;
        const wire = account.paths[api].get.responses['200'];
        const definition = wire.$ref ? account.components.responses[wire.$ref.split('/').at(-1)] : wire;
        const verify = ajv.compile(definition.content['application/json'].schema);
        const response = await get(api + query);
        assert.equal(response.status, 200);
        assert.match(response.headers.get('cache-control'), /no-store/);
        const payload = await response.json();
        assert.ok(verify(payload), ajv.errorsText(verify.errors));
        if (path === sessionsPath) {
            const index = query === '?page=3' ? 2 : query === '?page=2' ? 1 : 0;
            assert.equal(payload.data.sessions.length, index === 2 ? 0 : 1);
            assert.equal(payload.data.previous_page, index || null);
            assert.equal(payload.data.next_page, index === 0 ? 2 : null);
            assert.ok(payload.data.sessions.every(({ reference }) => reference.startsWith('preview-only-')));
        } else assert.equal(payload.data.device_sessions_available, true);
    }
    for (const path of [sessionsPath, '/api/v1' + sessionsPath]) {
        assert.equal((await get(path + '/confirm?scope=others')).status, 404);
        assert.equal((await get(path, { method: 'DELETE' })).status, 405);
    }
    const home = await get('/', { redirect: 'manual' });
    assert.equal(home.status, 302);
    assert.equal(home.headers.get('location'), '/admin/users');
    assert.equal((await get('/dashboard/not-a-route')).status, 404);
    console.log('Standalone workspace smoke passed: Dashboard/Help, Security/Device Sessions, OpenAPI reads and read-only boundary.');
    }
    console.log('Standalone workspace smoke passed: Dashboard/Help, OpenAPI shell, read-only auth routes and existing previews.');
} finally {
    lines.close();
    child.kill();
    await closed;
}
