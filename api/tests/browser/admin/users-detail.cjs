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

        const list = origin + '/admin/users?q=Pilot+Detail+Fixture';
        const isFilteredList = (url) => url.origin === origin && url.pathname === '/admin/users'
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
        const row = await link.locator('xpath=ancestor::tr').boundingBox();
        assert.ok(row && row.height >= 58, 'mobile rows should not collapse around the text');
        const region = page.getByRole('region', { name: 'Pengguna', exact: true });
        assert.ok(await region.evaluate((element) => element.scrollWidth > element.clientWidth),
            'the table scrolls inside its region, not the page');
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        const search = page.getByRole('searchbox', { name: 'Cari pengguna' });
        const filters = page.getByRole('button', { name: /^Filter/ });
        for (const control of [search, filters]) {
            const box = await control.boundingBox();
            assert.ok(box && box.height >= 44, 'mobile search and filter must keep a usable touch target');
        }
        await filters.press('Enter');
        assert.equal(await filters.getAttribute('aria-expanded'), 'true');
        await page.locator('#pilot-users-status').waitFor();
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await filters.press('Enter');
        assert.equal(await filters.getAttribute('aria-expanded'), 'false');
        const detail = new URL(await link.getAttribute('href'), origin);
        assert.equal(detail.searchParams.get('q'), 'Pilot Detail Fixture');
        assert.match(detail.pathname, /^\/admin\/users\/[0-9a-f-]{36}$/i);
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
        assert.equal(await heading.evaluate((element) => document.activeElement === element), false,
            'reload must not focus the heading');
        await page.getByRole('link', { name: 'Kembali ke pengguna', exact: true }).click();
        await page.waitForURL(isFilteredList);
        await link.waitFor();
        assert.equal(await page.getByRole('searchbox', { name: 'Cari pengguna' }).inputValue(), 'Pilot Detail Fixture');

        await link.click();
        await page.waitForURL(detail.href);
        await heading.waitFor();
        assert.equal(await heading.evaluate((element) => document.activeElement === element), false,
            'pointer navigation must not focus the heading');

        await page.goto(detail.href);
        await heading.waitFor();
        await email.waitFor();
        assert.equal(await page.locator('#workspace-app').count(), 1);
        assert.equal((await page.goto(origin + '/admin/pilot/users')).status(), 404);
        await context.close();
        console.log('Chromium Users detail: Fortify, filtered navigation, direct access, refresh and 320px reflow passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
