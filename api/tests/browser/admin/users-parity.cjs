const assert = require('node:assert/strict');
const { writeFile } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require('playwright');

const { APP_URL: origin, USERS_PARITY_BLADE_URL: rollbackOrigin, USERS_PARITY_LOCALE: locale, USERS_PARITY_PASSWORD: password, USERS_PARITY_OUTPUT: output } = process.env;
assert.match(origin ?? '', /^http:\/\/127\.0\.0\.1:\d+$/);
assert.match(rollbackOrigin ?? '', /^http:\/\/127\.0\.0\.1:\d+$/);
assert.ok(['id', 'en'].includes(locale) && password && output);

async function capture() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    const report = [];
    try {
        for (const width of [320, 1440]) {
            for (const colorScheme of ['light', 'dark']) {
                const context = await browser.newContext({
                    viewport: { width, height: 900 }, colorScheme, reducedMotion: 'reduce',
                    locale: locale === 'id' ? 'id-ID' : 'en-US', timezoneId: 'UTC',
                });
                try {
                    await context.route('**/*', (route) => {
                        const url = new URL(route.request().url());
                        const assetOrigin = ['https://fonts.googleapis.com', 'https://fonts.gstatic.com'].includes(url.origin);
                        return url.origin === origin || url.origin === rollbackOrigin || assetOrigin ? route.continue() : route.abort();
                    });
                    const page = await context.newPage();
                    page.setDefaultTimeout(10000);
                    const query = '?q=Morgan+Rivera';
                    const list = '/admin/users';
                    const row = page.getByRole('link', { name: 'Morgan Rivera', exact: true });
                    async function signIn(host) {
                        await context.clearCookies();
                        await page.goto(host + list + query);
                        await page.waitForURL(host + '/login');
                        const login = page.locator('form.auth-form[action$="/login"]');
                        await login.locator('[name="login"]').fill('parity-reviewer');
                        await login.locator('[name="password"]').fill(password);
                        await login.locator('button[type="submit"]').click();
                        await row.waitFor();
                    }

                    await signIn(origin);
                    const detail = new URL(await row.getAttribute('href'), origin).pathname;
                    assert.match(detail, /^\/admin\/users\/[0-9a-f-]{36}$/i);
                    const dashboard = page.getByRole('heading', { level: 1, name: 'Dashboard', exact: true });
                    const help = page.getByRole('heading', { level: 1, name: locale === 'id' ? 'Bantuan' : 'Help', exact: true });
                    const heading = page.getByRole('heading', { level: 1, name: 'Morgan Rivera', exact: true });
                    for (const [name, path, probe] of [
                        ['react-list', list, row],
                        ['react-detail', detail, heading],
                        ['react-dashboard', '/dashboard', dashboard],
                        ['react-help', '/dashboard/help', help],
                        ['blade-list', list, row],
                        ['blade-detail', detail, heading],
                        ['blade-dashboard', '/dashboard', dashboard],
                        ['blade-help', '/dashboard/help', help],
                    ]) {
                        const host = name.startsWith('react') ? origin : rollbackOrigin;
                        if (name === 'blade-list') await signIn(host);
                        const response = await page.goto(host + path + (path.startsWith(list) ? query : ''));
                        assert.equal(response.status(), 200, path);
                        assert.equal(new URL(page.url()).pathname, path);
                        await probe.waitFor();
                        await page.getByRole('navigation', { name: locale === 'id' ? 'Navigasi ruang kerja' : 'Workspace navigation' })
                            .first().waitFor({ state: 'attached' });
                        const sample = await page.evaluate(async () => {
                            await document.fonts.ready;
                            const root = document.documentElement;
                            return {
                                locale: root.lang,
                                appearance: root.dataset.theme,
                                prefersDark: matchMedia('(prefers-color-scheme: dark)').matches,
                                viewport: innerWidth,
                                pageWidth: root.scrollWidth,
                                jakartaFontLoaded: [...document.fonts].some((font) => font.family.includes('Plus Jakarta Sans') && font.status === 'loaded'),
                            };
                        });
                        assert.ok(sample.pageWidth <= width + 1, name + ' has horizontal page overflow');
                        assert.equal(sample.locale, locale);
                        assert.equal(sample.prefersDark, colorScheme === 'dark');
                        assert.ok(['system', colorScheme].includes(sample.appearance), name);
                        const file = `${locale}-${width}-${colorScheme}-${name}.png`;
                        await page.screenshot({ path: join(output, file), fullPage: true, animations: 'disabled' });
                        report.push({ file, ...sample, horizontalOverflow: sample.pageWidth > width + 1 });
                    }
                } finally {
                    await context.close();
                }
            }
        }
    } finally {
        await browser.close();
        await writeFile(join(output, `${locale}-report.json`), JSON.stringify(report, null, 2) + '\n');
    }
}

capture().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
