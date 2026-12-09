const assert = require('node:assert/strict');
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
                const body = page.locator('[data-login-ssr-proof-body]');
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
                    assert.equal(response.headers()['x-login-ssr-proof'], 'bound');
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
                assert.equal(dashboard.headers()['x-login-ssr-proof'], undefined);
                console.log('Cached Laravel + build-time Login HTML, features ' + enabled + ': real JS-off/keyboard, errors and POST/419:', language);
            } finally {
                await context.close();
            }
        }
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(String(error).replace(/\/reset-password\/[^\s"'?]+(?:\?[^\s"']+)?/g, '/reset-password/[redacted]'));
    process.exitCode = 1;
});
