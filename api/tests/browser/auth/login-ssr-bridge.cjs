const assert = require('node:assert/strict');
const { readFile, rename, writeFile } = require('node:fs/promises');
const { join } = require('node:path');
const { createHash } = require('node:crypto');
const { chromium } = require('playwright');

const [, , origin, enabled] = process.argv;
assert.ok(['true', 'false'].includes(enabled));
assert.match(origin, /^http:\/\/127\.0\.0\.1:\d+$/);
assert.ok(process.env.FIXTURE_PASSWORD);

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const language of ['id', 'en']) {
            const context = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 390, height: 844 } });
            const page = await context.newPage();
            page.setDefaultTimeout(12_000);
            await context.route('**/*', (route) => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
            try {
                const body = page.locator('[data-login-ssr-body]');
                const form = body.locator('form[action="/login"]');
                const expectedLinks = enabled === 'true' ? ['/forgot-password', '/login/passkey', '/register'] : [];
                const username = 'login-bridge-' + language;
                const login = form.locator('[name=login]');
                const password = form.locator('[name=password]');
                const post = async (path) => {
                    const posted = page.waitForResponse((response) => response.request().method() === 'POST'
                        && new URL(response.url()).pathname === '/login');
                    const following = page.waitForResponse((response) =>
                        response.request().method() === 'GET' && new URL(response.url()).pathname === path);
                    following.catch(() => {});
                    await form.locator('button[type=submit]').click();
                    const result = await posted;
                    assert.equal(result.status(), 302, `Native rejection POST (features=${enabled}, ${language})`);
                    const redirect = new URL(await result.headerValue('location'), origin);
                    assert.equal(redirect.pathname, path);
                    return following;
                };
                const assertBound = async (response) => {
                    assert.equal(response.status(), 200);
                    assert.equal(await body.count(), 1);
                    assert.match(response.headers()['cache-control'], /no-store/);
                    await form.waitFor();
                    assert.equal(await form.count(), 1);
                    assert.equal(await page.locator('html').getAttribute('lang'), language);
                    assert.equal(await form.locator('button[aria-controls="auth-password"]').count(), 0);
                    assert.equal(await password.inputValue(), '');
                    assert.deepEqual(await body.locator('a').evaluateAll((links) => links.map((link) => link.getAttribute('href'))), expectedLinks);
                };
                await assertBound(await page.goto(origin + '/login?lang=' + language));
                assert.equal(await form.locator('button[type=submit]').innerText(), language === 'id' ? 'Masuk' : 'Sign in');
                assert.equal(await body.getByRole('status').count(), 0);
                assert.equal(await body.getByRole('alert').count(), 0);
                assert.equal(await login.getAttribute('aria-invalid'), null);
                if (enabled === 'true') {
                    const labels = language === 'id'
                        ? ['Lupa kata sandi?', 'Masuk dengan passkey', 'Daftar']
                        : ['Forgot your password?', 'Sign in with a passkey', 'Create an account'];
                    assert.deepEqual((await body.locator('a').allTextContents()).map((label) => label.trim()), labels);
                    assert.equal(await body.locator('.auth-footer span').innerText(), language === 'id' ? 'Belum punya akun?' : 'New here?');
                }
                const csrf = await form.locator('input[name="_token"]').inputValue();
                assert.ok(csrf.length > 0 && csrf !== 'csrf-slot');
                const noToken = await context.request.post(origin + '/login', { form: {}, maxRedirects: 0 });
                assert.equal(noToken.status(), 419);

                // Independent GET probes must not alter Laravel's previous URL in the native form session.
                const linksContext = await browser.newContext({ javaScriptEnabled: false });
                try {
                    for (const path of ['/forgot-password', '/login/passkey', '/register']) {
                        assert.equal((await linksContext.request.get(origin + path)).status(), enabled === 'true' ? 200 : 404);
                    }
                } finally {
                    await linksContext.close();
                }
                await login.fill(username);
                await login.focus();
                await page.keyboard.press('Tab');
                if (enabled === 'true') {
                    assert.equal(await page.evaluate(() => document.activeElement.getAttribute('href')), '/forgot-password');
                    await page.keyboard.press('Tab');
                }
                assert.equal(await page.evaluate(() => document.activeElement.getAttribute('name')), 'password');
                await password.fill('incorrect bridge fixture password');
                await assertBound(await post('/login'));
                assert.equal(await login.inputValue(), username);
                assert.equal(await login.getAttribute('aria-invalid'), 'true');

                const pastInput = 'synthetic\'"><img id=proof-ssr-injected src=x>';
                await login.fill(pastInput);
                await password.fill('incorrect bridge fixture password');
                await assertBound(await post('/login'));
                assert.equal(await login.inputValue(), pastInput);
                assert.equal(await page.locator('#proof-ssr-injected').count(), 0);
                assert.equal(await login.getAttribute('aria-invalid'), 'true');
                assert.equal(await form.locator('#auth-login-error').innerText(), language === 'id'
                    ? 'Belum bisa masuk. Periksa email atau nama pengguna dan kata sandi, lalu coba lagi.'
                    : 'We couldn’t sign you in. Check your email or username and password, then try again.');
                let validPassword = process.env.FIXTURE_PASSWORD;
                if (enabled === 'true') {
                    const token = process.env['BRIDGE_RESET_' + language];
                    assert.ok(token);
                    const email = username + '@example.test';
                    const reset = await page.goto(origin + '/reset-password/' + encodeURIComponent(token) + '?email=' + encodeURIComponent(email));
                    assert.equal(reset.status(), 200);
                    const resetForm = page.locator('form[action$="/reset-password"]');
                    validPassword = 'revised-' + validPassword;
                    await resetForm.locator('[name=password]').fill(validPassword);
                    await resetForm.locator('[name=password_confirmation]').fill(validPassword);
                    const redirected = page.waitForResponse((response) =>
                        response.request().method() === 'GET' && new URL(response.url()).pathname === '/login');
                    await resetForm.locator('button[type=submit]').click();
                    await assertBound(await redirected);
                    assert.equal(await body.getByRole('status').count(), 1);
                    assert.match(await body.getByRole('status').innerText(), language === 'id' ? /telah diatur ulang/ : /has been reset/);
                    assert.equal(await body.getByRole('alert').count(), 0);
                }

                await login.fill(username);
                await password.fill(validPassword);
                const landing = page.waitForResponse((response) =>
                    response.request().method() === 'GET' && new URL(response.url()).pathname === '/dashboard');
                await password.press('Enter');
                const dashboard = await landing;
                assert.equal(dashboard.status(), 200);
                assert.ok(!(await dashboard.text()).includes('data-login-ssr-body'));
                console.log('Cached Laravel + build-time Login HTML, features ' + enabled + ': real JS-off/keyboard, errors and POST/419:', language);
            } finally {
                await context.close();
            }
        }
        if (enabled === 'true') {
            await checkFallbacks(browser);
            await checkEnhancement(browser);
        }
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(String(error).replace(/\/reset-password\/[^\s"'?]+(?:\?[^\s"']+)?/g, '/reset-password/[redacted]'));
    process.exitCode = 1;
});

async function checkFallbacks(browser) {
    const artifact = join(process.env.LARAVEL_STORAGE_PATH, 'app/private/login-ssr-pilot.json');
    const context = await browser.newContext({ javaScriptEnabled: false });
    const { request } = context;
    const issued = await readFile(artifact, 'utf8');
    const assertFallback = async (response) => {
        assert.equal(response.status(), 200);
        const html = await response.text();
        assert.ok(!html.includes('data-login-ssr-body'));
        assert.match(html, /name="_token" value="[^"]+"/);
    };
    const fallbackLogin = async () => assertFallback(await request.get(origin + '/login'));
    try {
        await assertFallback(await request.get(origin + '/register'));
        const opening = await request.get(origin + '/login');
        assert.match(await opening.text(), /data-login-ssr-body/);
        // Native required-field validation is not a supported binder state.
        const csrf = (await opening.text()).match(/name="_token" value="([^"]+)"/)?.[1];
        assert.ok(csrf && csrf !== 'csrf-slot');
        const invalid = await request.post(origin + '/login', { form: { _token: csrf, login: 'fixture' } });
        await assertFallback(invalid);
        assert.match(await invalid.text(), /id="auth-password-error"/);
        await rename(artifact, artifact + '.saved');
        await fallbackLogin();
        await rename(artifact + '.saved', artifact);
        await writeFile(artifact, 'malformed json');
        await fallbackLogin();
        const stale = JSON.parse(issued);
        stale.manifest = 'stale-build';
        await writeFile(artifact, JSON.stringify(stale));
        await fallbackLogin();
        const damaged = JSON.parse(issued);
        damaged.templates.en.html = damaged.templates.en.html.replace('csrf-slot', 'bad');
        await writeFile(artifact, JSON.stringify(damaged)); // Wrong template digest.
        await fallbackLogin();
        damaged.templates.en.sha256 = createHash('sha256').update(damaged.templates.en.html).digest('hex');
        await writeFile(artifact, JSON.stringify(damaged)); // Structurally invalid despite a matching digest.
        await fallbackLogin();
        assert.equal((await request.get(origin + '/storage/login-ssr-pilot.json')).status(), 404);
        console.log('Login SSR: non-Login route, unhandled password error, missing/malformed/stale/invalid artifact and public exposure guards passed.');
    } finally {
        await writeFile(artifact, issued);
        await context.close();
    }
}

async function checkEnhancement(browser) {
    for (const blocked of [false, true]) {
        const context = await browser.newContext({ viewport: { width: 390, height: 844 } });
        try {
            const page = await context.newPage();
            await context.route('**/*', (route) => {
                const url = new URL(route.request().url());
                const entry = /^\/build\/assets\/entry-.*\.js$/.test(url.pathname);
                return url.origin !== origin || (entry && blocked) ? route.abort() : route.continue();
            });
            const response = await page.goto(origin + '/login?lang=id');
            assert.match(await response.text(), /data-login-ssr-body/);
            assert.ok(!(await response.text()).includes('csrf-slot'));
            assert.ok(!(await response.text()).includes('submit-slot'));
            if (blocked) {
                assert.equal(await page.locator('[data-login-ssr-body] form:visible').count(), 1);
                assert.equal(await page.locator('button[aria-controls="auth-password"]').count(), 0);
            } else {
                await page.locator('[data-auth-entry="login"] form:visible').waitFor();
                assert.equal(await page.locator('[data-login-ssr-body]').count(), 0);
                await page.locator('#auth-password').focus();
                await page.keyboard.press('F2');
                assert.equal(await page.locator('#auth-password').getAttribute('type'), 'text');
            }
        } finally {
            await context.close();
        }
    }
    console.log('Login SSR: existing React enhancement and native no-bundle fallback passed.');
}
