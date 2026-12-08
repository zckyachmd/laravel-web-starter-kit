const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const { AUTH_BROWSER_ORIGIN: origin, AUTH_BROWSER_PASSWORD: password } = process.env;
assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const context = await browser.newContext({ viewport: { width: 320, height: 760 }, colorScheme: 'dark' });
        await context.route('**/*', (request) => new URL(request.request().url()).origin === origin
            ? request.continue() : request.abort());
        const page = await context.newPage();
        page.setDefaultTimeout(6000);
        const url = origin + '/account/profile/pilot';
        await page.goto(url);
        await page.waitForURL(origin + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name="login"]').fill('pilot-detail-reviewer');
        await login.locator('[name="password"]').fill(password);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(url);
        const facts = page.locator('#profile-facts-pilot dl');
        await facts.waitFor();
        assert.match(await facts.innerText(), /pilot-detail-reviewer@example\.test/);
        assert.equal(await page.locator('#profile-facts-fallback').count(), 0);
        assert.equal(await page.evaluate(() => document.activeElement === document.body), true);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        assert.equal(await page.locator('[data-account-profile-actions] a[href$="/account/profile/photo/edit"]').count(), 1);

        const noScript = await browser.newContext({ javaScriptEnabled: false, storageState: await context.storageState() });
        const fallbackPage = await noScript.newPage();
        const response = await fallbackPage.goto(url);
        assert.equal(response.status(), 200);
        assert.match(response.headers()['cache-control'], /\bno-store\b/);
        const fallback = fallbackPage.locator('#profile-facts-fallback dl');
        await fallback.waitFor();
        assert.equal((await fallback.innerText()).trim(), (await facts.innerText()).trim());
        await page.goto(origin + '/account/profile');
        assert.equal(await page.locator('#profile-facts-pilot').count(), 0);
        console.log('Profile pilot: authenticated owner, no-store, Blade fallback, and 320px reflow passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
