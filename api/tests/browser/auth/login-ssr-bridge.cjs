const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const [, , origin] = process.argv;
assert.match(origin, /^http:\/\/127\.0\.0\.1:\d+$/);
assert.ok(process.env.FIXTURE_PASSWORD);

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const language of ['id', 'en']) {
            const context = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 390, height: 844 } });
            const page = await context.newPage();
            await context.route('**/*', (route) => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
            try {
                const form = page.locator('form[action="/login"]');
                const login = form.locator('[name=login]');
                const password = form.locator('[name=password]');
                const post = async (path) => {
                    const redirect = page.waitForResponse((response) =>
                        response.request().method() === 'GET' && new URL(response.url()).pathname === path);
                    await form.locator('button[type=submit]').click();
                    return redirect;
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
                };
                await assertBound(await page.goto(origin + '/login?lang=' + language));
                assert.equal(await form.locator('button[type=submit]').innerText(), language === 'id' ? 'Masuk' : 'Sign in');
                const csrf = await form.locator('input[name="_token"]').inputValue();
                assert.ok(csrf.length > 0 && csrf !== 'csrf-slot');
                const noToken = await context.request.post(origin + '/login', { form: {}, maxRedirects: 0 });
                assert.equal(noToken.status(), 419);

                await login.fill('login-bridge-fixture');
                await password.fill('incorrect bridge fixture password');
                await assertBound(await post('/login'));
                assert.equal(await login.inputValue(), 'login-bridge-fixture');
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
                await login.fill('login-bridge-fixture');
                await password.fill(process.env.FIXTURE_PASSWORD);
                const dashboard = await post('/dashboard');
                assert.equal(dashboard.status(), 200);
                assert.equal(dashboard.headers()['x-login-ssr-proof'], undefined);
                console.log('Cached Laravel + build-time Login HTML, real JS-off POST/419 and escaped old input:', language);
            } finally {
                await context.close();
            }
        }
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
