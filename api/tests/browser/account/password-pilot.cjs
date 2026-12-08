const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const { AUTH_BROWSER_ORIGIN: origin, AUTH_BROWSER_PASSWORD: password } = process.env;
assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const context = await browser.newContext({ viewport: { width: 320, height: 760 }, colorScheme: 'dark' });
        await context.route('**/*', (route) => new URL(route.request().url()).origin === origin
            ? route.continue() : route.abort());
        const page = await context.newPage();
        page.setDefaultTimeout(6000);
        const url = origin + '/account/password/pilot';
        await page.goto(url);
        await page.waitForURL(origin + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name="login"]').fill('pilot-detail-reviewer');
        await login.locator('[name="password"]').fill(password);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(url);
        const actions = page.locator('[data-account-password-pilot="actions"]');
        await actions.locator('button').waitFor();
        assert.equal(await page.locator('[data-password-pilot-fallback]').count(), 0);
        assert.equal(await page.evaluate(() => document.activeElement === document.body), true);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        const form = page.locator('form[action$="/user/password"]');
        const passwordInputs = form.locator('input[type="password"]');
        assert.equal(await passwordInputs.count(), 3);
        assert.equal(await form.locator('input[name="current_password"]').getAttribute('autocomplete'), 'current-password');
        assert.match(await actions.locator('a').getAttribute('href'), /\/account\/security$/);
        const cancelBox = await actions.locator('a').boundingBox();
        const save = actions.locator('button[type="submit"]');
        const saveBox = await save.boundingBox();
        assert.equal((await save.innerText()).trim(), 'Simpan');
        assert.ok(cancelBox && saveBox && Math.abs(cancelBox.y - saveBox.y) < 1);
        assert.ok(cancelBox.x + cancelBox.width <= saveBox.x && saveBox.height >= 44);

        const noScript = await browser.newContext({ javaScriptEnabled: false, storageState: await context.storageState() });
        const fallbackPage = await noScript.newPage();
        const response = await fallbackPage.goto(url);
        assert.equal(response.status(), 200);
        assert.match(response.headers()['cache-control'], /\bno-store\b/);
        const fallbackActions = fallbackPage.locator('[data-password-pilot-fallback="actions"]');
        assert.equal((await fallbackActions.innerText()).trim(), (await actions.innerText()).trim());
        assert.equal(await fallbackPage.locator('form[action$="/user/password"] input[type="password"]').count(), 3);

        const invalid = 'this is intentionally not the current fixture password';
        const proposed = 'this proposed password must not be saved';
        await passwordInputs.nth(0).fill(invalid);
        await passwordInputs.nth(1).fill(proposed);
        await passwordInputs.nth(2).fill(proposed);
        const request = page.waitForRequest((candidate) => candidate.url() === origin + '/user/password' && candidate.method() === 'POST');
        await actions.locator('button[type="submit"]').click();
        const submitted = new URLSearchParams((await request).postData());
        assert.equal(submitted.get('_method'), 'PUT');
        assert.ok(submitted.get('_token'));
        assert.equal(submitted.has('current_password'), true);
        await page.waitForURL(url);
        await form.locator('small#auth-current_password-error').waitFor();
        assert.deepEqual(await passwordInputs.evaluateAll((inputs) => inputs.map((input) => input.value)), ['', '', '']);
        console.log('Password pilot: React controls, native Fortify submit/validation, no-JS form, and 320px reflow passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
