const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const origin = process.env.AUTH_BROWSER_ORIGIN;
const password = process.env.AUTH_BROWSER_PASSWORD;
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

        const list = origin + '/admin/pilot/users?q=Pilot+Detail+Fixture';
        const isFilteredList = (url) => url.origin === origin && url.pathname === '/admin/pilot/users'
            && url.searchParams.get('q') === 'Pilot Detail Fixture';
        await page.goto(list);
        await page.waitForURL(origin + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name="login"]').fill('pilot-detail-reviewer');
        await login.locator('[name="password"]').fill(password);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(isFilteredList);

        const link = page.getByRole('link', { name: 'Pilot Detail Fixture', exact: true });
        await link.waitFor();
        const detail = new URL(await link.getAttribute('href'), origin);
        assert.equal(detail.searchParams.get('q'), 'Pilot Detail Fixture');
        assert.match(detail.pathname, /^\/admin\/pilot\/users\/[0-9a-f-]{36}$/i);
        const heading = page.getByRole('heading', { name: 'Pilot Detail Fixture', level: 1, exact: true });
        const email = page.getByText('pilot-detail-fixture@example.test', { exact: true });

        await link.focus();
        await link.press('Enter');
        await page.waitForURL(detail.href);
        await heading.waitFor();
        await email.waitFor();
        await page.waitForFunction(() => document.activeElement?.tagName === 'H1');
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));

        await page.reload();
        await heading.waitFor();
        await email.waitFor();
        await page.getByRole('link', { name: 'Kembali ke pengguna', exact: true }).click();
        await page.waitForURL(isFilteredList);
        await link.waitFor();
        assert.equal(await page.getByRole('searchbox', { name: 'Cari pengguna' }).inputValue(), 'Pilot Detail Fixture');

        const noScript = await browser.newContext({ javaScriptEnabled: false, storageState: await context.storageState() });
        const fallbackPage = await noScript.newPage();
        fallbackPage.setDefaultTimeout(6000);
        await fallbackPage.goto(detail.href);
        const fallback = fallbackPage.getByRole('link', { name: 'Detail pengguna', exact: true });
        await fallback.click();
        const bladeDetail = new URL(fallbackPage.url());
        assert.equal(bladeDetail.pathname, detail.pathname.replace('/pilot/', '/'));
        assert.equal(bladeDetail.searchParams.get('q'), 'Pilot Detail Fixture');
        await fallbackPage.getByRole('heading', { name: 'Pilot Detail Fixture', level: 1, exact: true }).waitFor();
        await fallbackPage.getByRole('link', { name: 'Kembali ke pengguna', exact: true }).click();
        assert.equal(new URL(fallbackPage.url()).pathname, '/admin/users');
        assert.equal(await fallbackPage.getByRole('searchbox', { name: 'Cari pengguna' }).inputValue(), 'Pilot Detail Fixture');
        await noScript.close();
        await context.close();
        console.log('Chromium Users detail: Fortify, filtered navigation, refresh, 320px reflow and no-JS Blade fallback passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
