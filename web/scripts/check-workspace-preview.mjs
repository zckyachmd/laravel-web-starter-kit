import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { readFile } from 'node:fs/promises';
import { createInterface } from 'node:readline';
import { fileURLToPath } from 'node:url';
import Ajv2020 from 'ajv/dist/2020.js';
import { parse } from 'yaml';

const shellPath = '/api/v1/account/profile-shell';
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

    const shell = await get(shellPath);
    assert.equal(shell.status, 200);
    assert.match(shell.headers.get('cache-control'), /no-store/);
    const payload = await shell.json();
    const contract = parse(await readFile(new URL('../../docs/contracts/account-v1.openapi.yaml', import.meta.url), 'utf8'));
    const schema = contract.paths[shellPath].get.responses['200'].content['application/json'].schema;
    const ajv = new Ajv2020({ strict: false });
    ajv.addSchema(contract, 'account-v1');
    const validate = ajv.compile({
        ...schema,
        properties: { data: { $ref: `account-v1${schema.properties.data.$ref}` } },
    });
    assert.ok(validate(payload), ajv.errorsText(validate.errors));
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
    for (const path of ['/account/profile/react', '/account/preferences/react', '/admin/users', '/api/v1/users',
        '/api/v1/account/profile', '/api/v1/account/preferences']) {
        assert.equal((await get(path)).status, 200);
    }
    const home = await get('/', { redirect: 'manual' });
    assert.equal(home.status, 302);
    assert.equal(home.headers.get('location'), '/admin/users');
    assert.equal((await get('/dashboard/not-a-route')).status, 404);
    console.log('Standalone workspace smoke passed: Dashboard/Help, OpenAPI shell, read-only boundary and existing previews.');
} finally {
    lines.close();
    child.kill();
    await closed;
}
