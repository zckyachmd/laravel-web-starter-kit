const assert = require('node:assert/strict');
const { chromium, firefox, webkit } = require('playwright');

const entry = process.env.AUTH_BROWSER_ORIGIN;
const enabled = process.env.AUTH_BROWSER_ENABLED_ORIGIN;
const password = process.env.AUTH_BROWSER_PASSWORD;
const alias = 'browser-audit';
const email = 'browser-audit@example.test';

for (const url of [entry, enabled]) {
    assert.match(url ?? '', /^http:\/\/127\.0\.0\.1:\d+$/, 'Auth smoke must use a loopback-only isolated app');
}
assert.ok(password && password.length >= 12);

async function open(browser, origin) {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 } });
    await context.route('**/*', (route) => route.request().url().startsWith(origin + '/') ? route.continue() : route.abort());
    return { context, page: await context.newPage() };
}

async function signInAndOut(browser) {
    const { context, page } = await open(browser, entry);
    try {
        const guest = await context.request.get(entry + '/dashboard', { maxRedirects: 0 });
        assert.equal(guest.status(), 302);
        assert.equal(new URL(guest.headers().location, entry).pathname, '/login');

        await page.goto(entry + '/dashboard');
        await page.waitForURL(entry + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        assert.equal(await login.locator('[name="_token"]').count(), 1);
        assert.equal(await page.getByRole('link', { name: 'Daftar', exact: true }).count(), 0);
        assert.equal((await context.request.get(entry + '/register', { maxRedirects: 0 })).status(), 404);

        await login.locator('[name="login"]').fill(alias);
        await login.locator('[name="password"]').fill('invalid-test-value');
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.getByRole('alert').waitFor();
        assert.equal(new URL(page.url()).pathname, '/login');
        assert.equal(await page.locator('[data-app-shell]').count(), 0);

        await login.locator('[name="login"]').fill(alias);
        await login.locator('[name="password"]').fill(password);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(entry + '/dashboard');
        await page.locator('[data-app-shell]').waitFor();
        await page.locator('[data-shell-dialog-ready]').waitFor();

        await page.locator('.app-shell-account-menu > summary').click();
        await page.locator('[data-shell-open="workspace-sign-out"]').click();
        const confirmation = page.locator('#workspace-sign-out');
        await confirmation.waitFor({ state: 'visible' });
        await confirmation.locator('form[action$="/logout"] button[type="submit"]').click();
        await page.waitForURL(entry + '/');
        const signedOut = await context.request.get(entry + '/dashboard', { maxRedirects: 0 });
        assert.equal(signedOut.status(), 302);
        assert.equal(new URL(signedOut.headers().location, entry).pathname, '/login');
    } finally {
        await context.close();
    }
}

async function requestPasswordReset(browser) {
    const { context, page } = await open(browser, entry);
    try {
        const messages = [];
        for (const address of [email, 'nonexistent-auth-browser@example.test']) {
            await page.goto(entry + '/forgot-password');
            const form = page.locator('form.auth-form[action$="/forgot-password"]');
            await form.locator('[name="email"]').fill(address);
            await form.getByRole('button', { name: 'Minta tautan reset' }).click();
            await page.getByRole('heading', { name: 'Periksa emailmu' }).waitFor();
            messages.push(await page.locator('.auth-intro p').innerText());
        }
        assert.equal(messages[0], messages[1], 'Reset request feedback must be identical for known and unknown addresses');
    } finally {
        await context.close();
    }
}

async function signupAndVerificationGate(browser, engine) {
    const { context, page } = await open(browser, enabled);
    try {
        await page.goto(enabled + '/login');
        assert.equal(await page.getByRole('link', { name: 'Lupa kata sandi?' }).count(), 0);
        assert.equal((await context.request.get(enabled + '/forgot-password', { maxRedirects: 0 })).status(), 404);

        await page.getByRole('link', { name: 'Daftar', exact: true }).click();
        const form = page.locator('form.auth-form[action$="/register"]');
        await form.locator('[name="name"]').fill('Browser Audit');
        await form.locator('[name="username"]').fill('audit-' + engine);
        await form.locator('[name="email"]').fill('audit-' + engine + '@example.test');
        await form.locator('[name="password"]').fill(password);
        await form.locator('[name="password_confirmation"]').fill(password);
        await form.getByRole('button', { name: 'Buat akun', exact: true }).click();
        await page.waitForURL(enabled + '/email/verify');
        await page.getByRole('heading', { name: 'Verifikasi alamat email' }).waitFor();
        assert.equal(await page.locator('form[action$="/email/verification-notification"]').count(), 1);

        const dashboard = await context.request.get(enabled + '/dashboard', { maxRedirects: 0 });
        assert.equal(dashboard.status(), 302);
        assert.equal(new URL(dashboard.headers().location, enabled).pathname, '/email/verify');
    } finally {
        await context.close();
    }
}

(async () => {
    const failures = [];
    for (const [engine, type] of Object.entries({ chromium, firefox, webkit })) {
        try {
            const browser = await type.launch(engine === 'chromium' ? { executablePath: process.env.SELECT_CHROMIUM_PATH || undefined } : {});
            try {
                await signInAndOut(browser);
                console.log(engine + ' ' + browser.version() + ': guest redirect, invalid login, authenticated dashboard, logout and session gate passed.');
                await requestPasswordReset(browser);
                console.log(engine + ': forgot-password form and equivalent feedback passed; no email left the runner.');
                await signupAndVerificationGate(browser, engine);
                console.log(engine + ': flags, registration form and verification gate passed.');
            } finally {
                await browser.close();
            }
        } catch (error) {
            failures.push(new Error(engine + ': ' + error.message, { cause: error }));
        }
    }
    if (failures.length) throw new AggregateError(failures, 'Fortify browser smoke failed');
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
