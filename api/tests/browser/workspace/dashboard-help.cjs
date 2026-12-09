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
        const dashboard = origin + '/dashboard';
        const help = origin + '/dashboard/help';
        await page.goto(dashboard);
        await page.waitForURL(origin + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name="login"]').fill('pilot-detail-reviewer');
        await login.locator('[name="password"]').fill(password);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(dashboard);
        await page.getByRole('heading', { level: 1, name: 'Dashboard' }).waitFor();
        await page.getByRole('heading', { level: 2, name: 'Belum ada aktivitas untuk ditampilkan' }).waitFor();
        assert.equal(await page.locator('#workspace-app').count(), 1);
        assert.equal(await page.locator('main h1').count(), 1);
        await page.waitForFunction(() => Boolean(document.querySelector('a[aria-current="page"][href="/dashboard"]')));

        await page.evaluate(() => { window.dashboardDocument = true; });
        const emptyAction = page.locator('main [data-state="empty"]').getByRole('link', { name: 'Buka panduan ruang kerja' });
        assert.equal(await emptyAction.getAttribute('href'), '/dashboard/help');
        await emptyAction.press('Enter');
        await page.waitForURL(help);
        await page.getByRole('heading', { level: 2, name: 'Cara menggunakan ruang kerja' }).waitFor();
        assert.equal(await page.evaluate(() => window.dashboardDocument), true);
        await page.goBack();
        await page.waitForURL(dashboard);
        await emptyAction.waitFor();
        await page.keyboard.press(process.platform === 'darwin' ? 'Meta+k' : 'Control+k');
        const search = page.locator('#workspace-command input');
        await search.waitFor();
        assert.equal(await search.evaluate((node) => document.activeElement === node), true);
        await search.fill('Bantuan');
        await page.locator('#workspace-command a[href="/dashboard/help"]').click();
        await page.waitForURL(help);
        await page.getByRole('heading', { level: 1, name: 'Bantuan' }).waitFor();
        assert.equal(await page.evaluate(() => window.dashboardDocument), true);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));

        await page.reload();
        await page.getByRole('heading', { level: 2, name: 'Cara menggunakan ruang kerja' }).waitFor();
        assert.equal(await page.locator('main h1').count(), 1);
        assert.equal((await page.goto(origin + '/dashboard/pilot')).status(), 404);
        await context.close();
        console.log('Workspace Dashboard and Help: canonical routes, command palette, same-document navigation, refresh and 320px reflow passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
