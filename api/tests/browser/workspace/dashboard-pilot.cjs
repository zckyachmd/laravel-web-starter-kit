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
        const url = origin + '/dashboard/pilot';
        await page.goto(url);
        await page.waitForURL(origin + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name="login"]').fill('pilot-detail-reviewer');
        await login.locator('[name="password"]').fill(password);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(url);
        assert.ok(await page.locator('a[aria-current="page"][href="' + url + '"]').count(),
            'dashboard pilot navigation should be marked as current');
        const heading = page.locator('#dashboard-pilot h1');
        await heading.waitFor();
        const text = await heading.textContent();
        assert.ok(text?.trim());
        assert.equal(await page.locator('main h1').count(), 1);
        assert.equal(await page.locator('#dashboard-pilot-fallback').count(), 0);
        assert.equal(await heading.evaluate((node) => document.activeElement === node), false);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));

        const noScript = await browser.newContext({ javaScriptEnabled: false, storageState: await context.storageState() });
        const fallbackPage = await noScript.newPage();
        const response = await fallbackPage.goto(url);
        assert.equal(response.status(), 200);
        const fallbackHeading = fallbackPage.locator('#dashboard-pilot-fallback h1');
        await fallbackHeading.waitFor();
        assert.equal((await fallbackHeading.textContent()).trim(), text.trim());
        assert.equal(await fallbackPage.locator('main h1').count(), 1);
        assert.equal(await fallbackPage.locator('#dashboard-pilot').isVisible(), false);
        const helpUrl = url + '/help';
        await page.locator('footer a[href="' + helpUrl + '"]').click();
        await page.waitForURL(helpUrl);
        const helpHeading = page.locator('#workspace-help-pilot h1');
        await helpHeading.waitFor();
        assert.equal(await page.locator('main h1').count(), 1);
        assert.equal(await page.locator('#workspace-help-fallback').count(), 0);
        assert.equal(await helpHeading.evaluate((node) => document.activeElement === node), false);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        const helpFallback = await fallbackPage.goto(helpUrl);
        assert.equal(helpFallback.status(), 200);
        await fallbackPage.locator('#workspace-help-fallback h1').waitFor();
        assert.equal(await fallbackPage.locator('#workspace-help-pilot').isVisible(), false);
        assert.equal((await fallbackPage.locator('main').innerText()).trim(), (await page.locator('main').innerText()).trim());

        await page.goto(origin + '/dashboard/help');
        assert.equal(await page.locator('#workspace-help-pilot').count(), 0);
        await page.goto(origin + '/dashboard');
        assert.equal(await page.locator('#dashboard-pilot').count(), 0);
        console.log('Workspace pilots: Dashboard and Help navigation, Blade fallback, no autofocus, and 320px reflow passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
