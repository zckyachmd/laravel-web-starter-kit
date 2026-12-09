import assert from 'node:assert/strict';
import { mkdtemp, rm, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { JSDOM } from 'jsdom';
import { build } from 'vite';

// Explicit test build. It is not an input to either application's release build.
const root = fileURLToPath(new URL('../', import.meta.url));
const output = await mkdtemp(join(root, '.login-ssr-'));
try {
    const chunks = await build({
        root, configFile: false, publicDir: false, logLevel: 'error',
        build: {
            ssr: fileURLToPath(new URL('./login-entry-ssr-fixture.tsx', import.meta.url)),
            outDir: output, emptyOutDir: true,
        },
    });
    const [result] = Array.isArray(chunks) ? chunks : [chunks];
    const entry = result.output.find((chunk) => chunk.type === 'chunk' && chunk.isEntry);
    assert.ok(entry);
    const { fixtures, buildLoginFixtures, buildLoginBridgeFixtures } = await import(pathToFileURL(join(output, entry.fileName)));
    for (const [state, html] of Object.entries(buildLoginFixtures())) {
        const { window } = new JSDOM(html);
        try {
            const { document } = window;
            const [form] = document.forms;
            const data = new window.FormData(form);
            const password = form.elements.namedItem('password');
            const identifier = form.elements.namedItem('login');
            assert.equal(document.forms.length, 1);
            assert.equal(form.method, 'post');
            assert.equal(form.getAttribute('action'), '/login');
            assert.equal(form.querySelectorAll('button[type=submit]').length, 1);
            assert.equal(data.get('_token'), fixtures[state].csrf);
            assert.equal(data.get('login'), fixtures[state].identifier);
            assert.equal(data.get('password'), '');
            assert.equal(password.required, true);
            assert.equal(password.autocomplete, 'current-password');
            assert.equal(identifier.required, true);
            assert.equal(identifier.autocomplete, 'username');
            assert.equal(document.querySelector('script, img, [onerror], [onclick]'), null);

            if (state === 'ready') {
                assert.equal(document.querySelector('[role=alert], a'), null);
                assert.equal(form.querySelector('button[type=submit]').textContent, 'Sign in');
            } else {
                assert.equal(identifier.getAttribute('aria-invalid'), 'true');
                assert.ok(identifier.getAttribute('aria-describedby').includes('auth-login-error'));
                assert.equal(document.getElementById('auth-login-error').textContent, fixtures.rejected.error);
                assert.deepEqual(Array.from(document.links, (link) => link.getAttribute('href')),
                    ['/forgot-password', '/login/passkey', '/register']);
                assert.equal(form.querySelector('button[type=submit]').textContent, 'Masuk');
            }
        } finally {
            window.close();
        }
    }
    if (process.env.LOGIN_SSR_TEST_ARTIFACTS) {
        for (const [name, html] of Object.entries(buildLoginBridgeFixtures())) {
            const { window } = new JSDOM(html);
            try {
                const { document } = window;
                // Verify the component output, not an artifact patched to look safe.
                assert.equal(document.querySelector('[aria-controls="auth-password"], #auth-password-visibility'), null);
                const description = document.querySelector('#auth-password').getAttribute('aria-describedby') ?? '';
                assert.ok(!description.split(/\s+/).includes('auth-password-visibility'));
                const root = document.createElement('div');
                root.className = 'contents';
                root.setAttribute('data-login-ssr-proof-body', '');
                root.append(...document.body.childNodes);
                await writeFile(join(process.env.LOGIN_SSR_TEST_ARTIFACTS, name + '.html'), root.outerHTML, { flag: 'wx' });
            } finally {
                window.close();
            }
        }
    }
    console.log('Login build-time SSR: native form, locale, feature links and escaped validation passed.');
    console.log('Fixture only: no Laravel slot binder, hydration, password-reveal behavior or document cutover.');
} finally {
    await rm(output, { recursive: true, force: true });
}
