const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const { AUTH_BROWSER_ORIGIN: origin, AUTH_BROWSER_PASSWORD: password, DASHBOARD_BROWSER_EN_LOGIN: english,
    DASHBOARD_BROWSER_PRODUCTION, DASHBOARD_BROWSER_LIMITED_ROLE } = process.env;
assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);

const dashboard = origin + '/dashboard';
const help = origin + '/dashboard/help';
const widths = [320, 390, 768, 1440];
// Optional EN fixture shares the supplied password and has saved English and System appearance.
const languages = [{
    locale: 'id', login: 'pilot-detail-reviewer',
    empty: 'Belum ada aktivitas untuk ditampilkan', link: 'Buka panduan ruang kerja',
    help: 'Bantuan', guide: 'Cara menggunakan ruang kerja',
}];

if (english) languages.push({
    locale: 'en', login: english,
    empty: 'No activity to display', link: 'Open workspace guide',
    help: 'Help', guide: 'Find your way around',
});

async function login(context, t) {
    await context.route('**/*', (route) => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
    const page = await context.newPage();
    page.setDefaultTimeout(7000);
    assert.equal((await page.goto(dashboard)).status(), 200);
    await page.waitForURL(origin + '/login');
    const form = page.locator('form.auth-form[action$="/login"]');
    await form.locator('[name="login"]').fill(t.login);
    await form.locator('[name="password"]').fill(password);
    await form.locator('button[type="submit"]').click();
    await page.waitForURL(dashboard);
    return page;
}

async function assertReflow(page, description) {
    const size = await page.evaluate(() => ({
        viewport: innerWidth,
        document: document.documentElement.scrollWidth,
        main: document.querySelector('main').clientWidth,
        content: document.querySelector('main').scrollWidth,
    }));
    assert.ok(size.document <= size.viewport + 1, description + ': page overflow ' + JSON.stringify(size));
    assert.ok(size.content <= size.main + 1, description + ': main overflow ' + JSON.stringify(size));
}

async function assertDashboard(page, t, description) {
    const main = page.locator('#workspace-app main');
    const empty = main.locator('[data-state="empty"]');
    const link = empty.getByRole('link', { name: t.link, exact: true });
    await main.getByRole('heading', { name: 'Dashboard', level: 1, exact: true }).waitFor();
    await empty.getByRole('heading', { name: t.empty, level: 2, exact: true }).waitFor();
    assert.equal(await page.locator('html').getAttribute('lang'), t.locale, description);
    assert.equal(await page.locator('#workspace-app').count(), 1, description);
    assert.equal(await main.getByRole('heading').count(), 2, description + ': unexpected content sections');
    assert.equal(await main.locator('[data-state]').count(), 1, description + ': unexpected state slots');
    assert.equal(await main.getByRole('link').count(), 1, description + ': unexpected shortcuts');
    assert.equal(await main.locator('button, input, select, table, [role="grid"], [role="img"], canvas, [data-slot], [data-chart]').count(), 0,
        description + ': unexpected KPI, chart, widget or action slots');
    assert.equal(await page.locator('a[href*="/__dev/"], [data-listing-preview], [data-preview-notifications], [data-preview-context]').count(), 0,
        description + ': demo markup leaked');
    assert.equal(await link.getAttribute('href'), '/dashboard/help');
    const box = await link.boundingBox();
    assert.ok(box && box.height >= 44 && box.width >= 44, description + ': native Help link target smaller than 44 × 44 CSS px');
    assert.ok(box.x >= 0 && box.x + box.width <= (await page.evaluate(() => innerWidth)) + 1, description + ': native Help link is clipped horizontally');
    await assertReflow(page, description);
    return link;
}

async function assertHelp(page, t, description) {
    const main = page.locator('#workspace-app main');
    await main.getByRole('heading', { name: t.help, level: 1, exact: true }).waitFor();
    await main.getByRole('heading', { name: t.guide, level: 2, exact: true }).waitFor();
    assert.equal(await main.locator('h1').count(), 1, description);
    await assertReflow(page, description);
}

async function exerciseKeyboard(page, t, link) {
    // Tab from a fresh document, not Playwright's element.press(), which implicitly focuses its target.
    const target = await link.elementHandle();
    for (let step = 0; step < 24; step += 1) {
        await page.keyboard.press('Tab');
        const progress = await page.evaluate((anchor) => ({
            inMain: document.querySelector('main').contains(document.activeElement),
            onHelp: document.activeElement === anchor,
        }), target);
        if (progress.inMain) {
            assert.ok(progress.onHelp, 'The first tabbable control in the live content should be the Help link');
            break;
        }
    }
    assert.ok(await link.evaluate((node) => document.activeElement === node && node.matches(':focus-visible')),
        'Natural Tab traversal reaches Help with a visible focus indicator');
    await page.keyboard.press('Tab');
    assert.ok(await page.evaluate(() => !document.querySelector('main').contains(document.activeElement)),
        'One Tab after Help leaves the live content; no phantom controls follow it');
    await page.keyboard.press('Shift+Tab');
    assert.ok(await link.evaluate((node) => document.activeElement === node));
    await page.evaluate(() => { window.dashboardDocument = true; });
    await page.keyboard.press('Enter');
    await page.waitForURL(help);
    await assertHelp(page, t, 'keyboard Help');
    assert.equal(await page.evaluate(() => window.dashboardDocument), true, 'Help stays in the current browser document');
}

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const t of languages) {
            const backgrounds = new Map();
            for (const theme of ['light', 'dark']) {
                const context = await browser.newContext({ viewport: { width: 320, height: 900 }, colorScheme: theme });
                try {
                    const page = await login(context, t);
                    for (const width of widths) {
                        const description = t.locale + ' ' + theme + ' at ' + width + ' CSS px';
                        await page.setViewportSize({ width, height: 900 });
                        if (page.url() !== dashboard) await page.goto(dashboard);
                        await assertDashboard(page, t, description);
                        const palette = await page.evaluate(() => {
                            const style = getComputedStyle(document.documentElement);
                            return { colorScheme: style.colorScheme, background: getComputedStyle(document.body).backgroundColor };
                        });
                        assert.equal(palette.colorScheme, theme, description + ': wrong applied color scheme');
                        assert.notEqual(palette.background, 'rgba(0, 0, 0, 0)', description + ': background palette not applied');
                        backgrounds.set(theme, palette.background);
                        await page.goto(help);
                        await assertHelp(page, t, description + ' Help');
                    }

                    if (theme === 'light') {
                        // Equivalent CSS viewport from 1440 × 900 at 200% zoom; deliberately not browser or pinch zoom.
                        await page.setViewportSize({ width: 720, height: 450 });
                        await page.goto(dashboard);
                        const link = await assertDashboard(page, t, t.locale + ' effective 200% reflow');
                        assert.deepEqual(await page.evaluate(() => [innerWidth, innerHeight]), [720, 450]);
                        await exerciseKeyboard(page, t, link);
                        await page.reload();
                        await assertHelp(page, t, t.locale + ' effective 200% Help reload');
                    } else if (t.locale === 'id') {
                        await page.setViewportSize({ width: 320, height: 760 });
                        await page.goto(dashboard);
                        const link = await assertDashboard(page, t, 'mobile keyboard');
                        await exerciseKeyboard(page, t, link);
                        await page.goBack();
                        await page.waitForURL(dashboard);
                        await link.waitFor();
                        await page.keyboard.press(process.platform === 'darwin' ? 'Meta+k' : 'Control+k');
                        const search = page.locator('#workspace-command input');
                        await search.waitFor();
                        assert.ok(await search.evaluate((node) => document.activeElement === node));
                        await search.fill(t.help);
                        await page.locator('#workspace-command a[href="/dashboard/help"]').click();
                        await page.waitForURL(help);
                        await assertHelp(page, t, 'mobile command-palette Help');
                        assert.equal(await page.evaluate(() => window.dashboardDocument), true);
                        assert.equal((await page.goto(origin + '/dashboard/pilot')).status(), 404);

                        if (DASHBOARD_BROWSER_PRODUCTION === '1') {
                            assert.equal((await context.request.get(origin + '/__dev/workspace')).status(), 404);
                        }
                        if (DASHBOARD_BROWSER_LIMITED_ROLE === '1') {
                            assert.equal((await context.request.get(origin + '/admin/users')).status(), 403);
                        }
                    }
                    console.log('Live Dashboard/Help: ' + t.locale + ' ' + theme + ' at ' + widths.join('/') + ' CSS px.');
                } finally {
                    await context.close();
                }
            }
            assert.notEqual(backgrounds.get('light'), backgrounds.get('dark'), t.locale + ': light and dark computed backgrounds must differ');
        }

        const touch = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, colorScheme: 'dark' });
        try {
            const t = languages[0];
            const page = await login(touch, t);
            const link = await assertDashboard(page, t, '390px touch');
            assert.ok(await page.evaluate(() => navigator.maxTouchPoints > 0));
            await link.tap();
            await page.waitForURL(help);
            await assertHelp(page, t, '390px touch Help');
        } finally {
            await touch.close();
        }
        console.log('Live Dashboard/Help: native Link keyboard order, touch tap, same-document transitions, and effective 200% reflow passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
