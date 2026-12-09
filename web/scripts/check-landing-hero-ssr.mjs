import assert from 'node:assert/strict';
import { mkdtemp, rm, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { JSDOM } from 'jsdom';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { build } from 'vite';

const root = fileURLToPath(new URL('../', import.meta.url));
const output = await mkdtemp(join(root, '.landing-ssr-'));
const { LANDING_SSR_TEST_DOCS: artifacts, LANDING_HYBRID, LANDING_PUBLIC, LANDING_INTERNAL } = process.env;

function withDocument(html, check) {
    // jsdom does not execute scripts or load subresources here.
    const dom = new JSDOM(html);
    try {
        return check(dom.window.document, dom);
    } finally {
        dom.window.close();
    }
}

function markup(node) {
    if (node.nodeType === 3) return node.textContent;
    return [node.localName, [...node.attributes].map(a => [a.name, a.value]).sort(), [...node.childNodes].map(markup)];
}

try {
    const chunks = await build({
        root, configFile: false, publicDir: false, logLevel: 'error',
        build: {
            ssr: fileURLToPath(new URL('../public/home/landing-intro.tsx', import.meta.url)),
            outDir: output, emptyOutDir: true,
        },
    });
    const [result] = Array.isArray(chunks) ? chunks : [chunks];
    const entry = result.output.find(chunk => chunk.type === 'chunk' && chunk.isEntry);
    assert.ok(entry);
    const { LandingHero } = await import(pathToFileURL(join(output, entry.fileName)));
    const render = copy => renderToStaticMarkup(createElement(LandingHero, { copy }));

    for (const copy of [
        { label: 'Home', title: 'Welcome to A & B', description: 'Sign in to continue.',
            signIn: { href: '/login', label: 'Sign in' } },
        { label: 'Beranda', title: 'Selamat datang di A <img src=x onerror=fixture>',
            description: 'Halaman ini terbuka untuk semua orang.', signIn: null },
    ]) {
        withDocument(render(copy), doc => {
            assert.equal(doc.querySelectorAll('h1').length, 1);
            assert.equal(doc.getElementById('landing-title').textContent, copy.title);
            assert.equal(doc.querySelector('p').textContent, copy.description);
            assert.equal(doc.querySelector('a')?.getAttribute('href') ?? null, copy.signIn?.href ?? null);
            assert.equal(doc.querySelector('a')?.textContent ?? null, copy.signIn?.label ?? null);
            assert.equal(doc.querySelector('script, img, [onerror], [data-react-ready]'), null);
        });
    }
    console.log('Build-time standalone React hero: native heading and optional link, escaped branding, no browser JS required.');

    if (artifacts || LANDING_HYBRID || LANDING_PUBLIC || LANDING_INTERNAL) {
        for (const origin of [LANDING_HYBRID, LANDING_PUBLIC, LANDING_INTERNAL]) {
            assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
        }

        for (const [mode, origin] of Object.entries({ hybrid: LANDING_HYBRID, public: LANDING_PUBLIC, internal: LANDING_INTERNAL })) {
            const theme = mode === 'public' ? 'dark' : 'light';
            const read = path => fetch(origin + path, {
                redirect: 'manual',
                headers: { Cookie: 'starter_kit_appearance=' + theme },
            });
            const response = await read('/');
            assert.equal(response.headers.get('x-robots-tag'), 'noindex');
            const api = await read('/api/v1/users');
            assert.equal(api.status, mode === 'public' ? 404 : 401);
            assert.equal(api.headers.get('x-robots-tag'), 'noindex');
            await api.body?.cancel();
            if (mode === 'internal') {
                assert.equal(response.status, 302);
                assert.equal(new URL(response.headers.get('location'), origin).pathname, '/login');
                await response.body?.cancel();
                continue;
            }
            assert.equal(response.status, 200);
            const html = await response.text();
            const bridged = withDocument(html, (doc, dom) => {
                assert.equal(doc.querySelector('meta[name="robots"]')?.content, 'noindex, nofollow');
                assert.ok(doc.title.trim());
                const copy = JSON.parse(doc.getElementById('landing-hero-data').textContent);
                const native = doc.querySelector('.public-hero__body');
                const expectedLink = mode === 'hybrid' ? origin + '/login' : null;
                assert.equal(native.querySelector('a')?.getAttribute('href') ?? null, expectedLink);
                assert.equal(doc.querySelector('.public-topbar nav a')?.getAttribute('href') ?? null, expectedLink);
                assert.equal(doc.querySelector('meta[name="description"]')?.content, native.querySelector('p').textContent);
                assert.equal(doc.documentElement.lang, mode === 'hybrid' ? 'en' : 'id');
                assert.equal(doc.documentElement.dataset.theme, theme);

                const before = [...native.childNodes].map(markup);
                native.innerHTML = render(copy);
                assert.deepEqual([...native.childNodes].map(markup), before, mode + ': initial server hero and React static hero must agree');
                return dom.serialize();
            });
            if (artifacts) await writeFile(join(artifacts, mode + '.html'), bridged, { flag: 'wx' });
        }
        console.log('Live Laravel presenter: hybrid/public static hero matches native markup; internal redirects and private API stays blocked/noindex.');
    }
    console.log('Test artifacts only: production still serves Blade initial HTML. No change to rendering or discovery policy.');
} finally {
    await rm(output, { recursive: true, force: true });
}
