const assert = require('node:assert/strict');
const { mkdirSync } = require('node:fs');
const { join } = require('node:path');
const { chromium } = require('playwright');

const root = process.env.DESIGN_LISTING_ORIGIN || 'http://127.0.0.1:8175';
const rootId = process.env.DESIGN_LISTING_ID_ORIGIN || 'http://127.0.0.1:8176';
const route = '/__dev/design-system';
const out = process.env.DESIGN_SCREENSHOT_DIR;
if (out) mkdirSync(out, { recursive: true });

const trigger = (page, id) => page.locator('#' + id + '-picker-trigger');
const modal = (page, id) => page.locator('#' + id + '-picker-dialog');
const day = (dialog, key) => dialog.locator('[data-ui-date-day="' + key + '"]');
const apply = (dialog) => dialog.locator('[data-ui-date-apply]');

async function open(page, id) {
    await trigger(page, id).click();
    const dialog = modal(page, id);
    await dialog.waitFor();
    assert.equal(await dialog.evaluate(el => el.matches(':modal')), true);
    return dialog;
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const desktop = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
        await desktop.goto(root + route + '?from=2026-11-03&to=2026-11-12');
        const date = await open(desktop, 'example-date');
        assert.equal(await day(date, '2026-11-04').evaluate(el => el === document.activeElement), true);
        assert.equal(await trigger(desktop, 'example-date').locator('svg').count(), 1);
        assert.equal(await trigger(desktop, 'example-date').locator('button').count(), 0);
        assert.equal(await trigger(desktop, 'example-date').locator('svg').evaluate(el => getComputedStyle(el).pointerEvents), 'none');
        if (out) await date.screenshot({ path: join(out, 'date-picker-open.png'), animations: 'disabled' });
        await desktop.keyboard.press('ArrowRight');
        assert.equal(await day(date, '2026-11-05').evaluate(el => el === document.activeElement), true);
        await desktop.keyboard.press('Enter');
        assert.equal(await desktop.locator('#example-date').inputValue(), '2026-11-04');
        await desktop.keyboard.press('Escape');
        await date.waitFor({ state: 'hidden' });
        assert.equal(await desktop.locator('#example-date').inputValue(), '2026-11-04');
        await trigger(desktop, 'example-date').evaluate(el => {
            if (el !== document.activeElement) throw new Error('Escape must restore launcher focus');
        });
        await open(desktop, 'example-date');
        await date.locator('[data-ui-date-next]').click();
        await day(date, '2026-12-05').click();
        await apply(date).click();
        assert.equal(await desktop.locator('#example-date').inputValue(), '2026-12-05');
        await open(desktop, 'example-date');
        await date.locator('[data-ui-date-clear]').click();
        await apply(date).click();
        assert.equal(await desktop.locator('#example-date').inputValue(), '');
        const from = await open(desktop, 'listing-from');
        await day(from, '2026-11-05').click();
        await apply(from).click();
        const through = await open(desktop, 'listing-from-end');
        await day(through, '2026-11-14').click();
        await apply(through).click();
        await Promise.all([
            desktop.waitForURL(url => url.searchParams.get('from') === '2026-11-05' && url.searchParams.get('to') === '2026-11-14'),
            desktop.locator('button[type="submit"][form="listing-filter"]').click(),
        ]);
        await desktop.close();

        const mobile = await browser.newPage({ viewport: { width: 320, height: 800 }, hasTouch: true, isMobile: true, colorScheme: 'dark' });
        await mobile.goto(rootId + route);
        const dateTime = await open(mobile, 'example-date-time');
        assert.equal(await dateTime.locator('[data-ui-date-time]').inputValue(), '09:30');
        if (out) await dateTime.screenshot({ path: join(out, 'datetime-picker-open-mobile-id.png'), animations: 'disabled' });
        await day(dateTime, '2026-11-06').tap();
        await dateTime.locator('[data-ui-date-time]').fill('17:45');
        await apply(dateTime).tap();
        assert.equal(await mobile.locator('#example-date-time').inputValue(), '2026-11-06T17:45');
        await mobile.evaluate(() => document.documentElement.style.fontSize = '200%');
        assert.equal(await mobile.evaluate(() => getComputedStyle(document.documentElement).fontSize), '32px');
        await open(mobile, 'example-date-time');
        assert.equal(await dateTime.evaluate(el => {
            const rect = el.getBoundingClientRect();
            return rect.left >= 0 && rect.right <= innerWidth + 1 && rect.height <= innerHeight + 1
                && el.scrollWidth <= el.clientWidth + 1 && document.documentElement.scrollWidth <= innerWidth + 1;
        }), true);
        await mobile.close();

        const plain = await browser.newPage({ javaScriptEnabled: false });
        await plain.goto(root + route);
        assert.equal(await trigger(plain, 'example-date').isVisible(), false);
        assert.equal(await plain.locator('#example-date').isVisible(), true);
        assert.equal(await plain.locator('#example-date-time').isVisible(), true);
        await plain.locator('#listing-from').fill('2026-11-08');
        await Promise.all([
            plain.waitForURL(url => url.searchParams.get('from') === '2026-11-08'),
            plain.locator('button[type="submit"][form="listing-filter"]').click(),
        ]);
        console.log('Calendar: real date and clock selection, keyboard/cancel, range GET, 320px/200% and native fallback passed');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
