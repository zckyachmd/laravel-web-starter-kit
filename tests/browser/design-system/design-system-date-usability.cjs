const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { join } = require('node:path');
const en = process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system';
const id = process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system';
const out = process.env.DESIGN_SCREENSHOT_DIR;
const capture = async (page, name) => {
    if (out) await page.screenshot({ path: join(out, name + '.png'), animations: 'disabled' });
};
async function focusInView(page, locator) {
    await locator.evaluate(el => el.scrollIntoView({ block: 'center' }));
    await locator.click();
}
function visibleInViewport(locator) {
    return locator.evaluate(el => {
        const box = el.getBoundingClientRect();
        const viewport = window.visualViewport;
        return box.width > 0 && box.height > 0 && box.top >= (viewport?.offsetTop ?? 0)
            && box.bottom <= (viewport?.offsetTop ?? 0) + (viewport?.height ?? innerHeight) + 1;
    });
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const [locale, width, height, url] of [['en', 1440, 900, en], ['id', 320, 800, id], ['id', 390, 844, id]]) {
            const page = await browser.newPage({ viewport: { width, height }, colorScheme: locale === 'id' ? 'dark' : 'light', isMobile: locale === 'id', hasTouch: locale === 'id', reducedMotion: 'reduce' });
            await page.goto(url + '#date-input-heading');
            await page.evaluate(() => document.fonts.ready);
            const dateTrigger = page.locator('#example-date-picker-trigger');
            const date = page.locator('#example-date-picker-dialog');
            await focusInView(page, dateTrigger);
            await date.locator('[data-ui-date-day="2026-11-06"]').click();
            await capture(page, 'proof-date-' + width);
            await date.locator('[data-ui-date-apply]').click();
            assert.equal(await page.locator('#example-date').inputValue(), '2026-11-06');

            const onlyTime = page.locator('#example-time-time-trigger');
            const onlyPanel = page.locator('#example-time-time-panel');
            await focusInView(page, onlyTime);
            await onlyPanel.locator('[data-ui-time-hour]').selectOption('08', { force: true });
            await onlyPanel.locator('[data-ui-time-minute]').selectOption('45', { force: true });
            assert.equal(await page.locator('#example-time').inputValue(), '09:30');
            await capture(page, 'proof-time-' + width);
            await onlyPanel.locator('[data-ui-time-apply]').click();
            assert.equal(await page.locator('#example-time').inputValue(), '08:45:00');
            await focusInView(page, onlyTime);
            await onlyPanel.locator('[data-ui-time-minute]').selectOption('00', { force: true });
            await page.keyboard.press('Escape');
            assert.equal(await page.locator('#example-time').inputValue(), '08:45:00');
            assert.equal(await onlyTime.evaluate(el => el === document.activeElement), true);

            const dateTimeTrigger = page.locator('#example-date-time-picker-trigger');
            const dateTime = page.locator('#example-date-time-picker-dialog');
            await focusInView(page, dateTimeTrigger);
            await dateTime.locator('[data-ui-date-day="2026-11-12"]').click();
            await dateTime.locator('[data-ui-time-hour]').selectOption('17', { force: true });
            await dateTime.locator('[data-ui-time-minute]').selectOption('45', { force: true });
            const apply = dateTime.locator('[data-ui-date-apply]');
            assert.ok(await visibleInViewport(apply), width + ': DateTime Apply should be visible inside the picker');
            await capture(page, 'proof-datetime-' + width);
            await apply.click();
            assert.match(await page.locator('#example-date-time').inputValue(), /^2026-11-12T17:45(?::00)?$/);

            const zoneTrigger = page.locator('#example-date-time-timezone-combobox');
            await focusInView(page, zoneTrigger);
            await zoneTrigger.fill('Makassar');
            await page.getByRole('option', { name: 'Asia/Makassar', exact: true }).click();
            assert.match(await page.locator('#example-date-time').inputValue(), /^2026-11-12T17:45(?::00)?$/);
            const show = page.locator('form:has(input[name=date_specimen]) button[type=submit]');
            await Promise.all([page.waitForURL(/date_specimen=1/), show.click()]);
            const result = page.locator('#date-preview-payload code');
            const payload = JSON.parse(await result.innerText());
            assert.equal(payload.example_date, '2026-11-06');
            assert.equal(payload.example_time, '08:45:00');
            assert.match(payload.example_date_time, /^2026-11-12T17:45(?::00)?$/);
            assert.equal(payload.example_date_time_zone, 'Asia/Makassar');
            await result.evaluate(el => el.scrollIntoView({ block: 'center' }));
            await capture(page, 'proof-date-time-values-' + width);
            await page.close();
            console.log(locale + ' ' + width + ': date → time draft/cancel → DateTime Apply visible → zone → native GET payload passed');
        }
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
