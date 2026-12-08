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
    assert.equal(await dialog.evaluate(el => el.matches(':popover-open') && !el.matches(':modal')), true);
    assert.equal(await trigger(page, id).getAttribute('aria-expanded'), 'true');
    return dialog;
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const desktop = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
        await desktop.goto(root + route + '?from=2026-11-03&to=2026-11-12');
        const timeInput = desktop.locator('.ui-time-input', { has: desktop.locator('#example-time') });
        const timeButton = timeInput.locator('[data-ui-time-trigger]');
        await timeButton.evaluate(button => button.scrollIntoView({ block: 'center' }));
        await timeButton.click();
        const timePanel = timeInput.getByRole('dialog', { name: 'Local time' });
        await desktop.evaluate(() => window.scrollBy(0, 40));
        await desktop.waitForFunction(() => {
            const popup = document.querySelector('#example-time-time-panel');
            const trigger = document.querySelector('[aria-controls="example-time-time-panel"]');
            const panel = popup.getBoundingClientRect();
            const button = trigger.getBoundingClientRect();
            const gap = Math.min(Math.abs(panel.top - button.bottom), Math.abs(button.top - panel.bottom));
            return popup.matches(':popover-open') && gap <= 8;
        });
        await timePanel.locator('[data-ui-time-hour]').selectOption('17', { force: true });
        await timePanel.locator('[data-ui-time-minute]').selectOption('45', { force: true });
        await timePanel.getByRole('button', { name: 'Apply' }).click();
        assert.equal(await desktop.locator('#example-time').inputValue(), '17:45:00');
        await desktop.locator('[data-preview-appearance]').click();
        await desktop.locator('[data-clock-format="12"]').click();
        await desktop.locator('[data-preview-preferences-close]').click();
        assert.match(await timeButton.innerText(), /05:45:00 PM/);
        await timeButton.click();
        const hourPicker = timePanel.locator('[data-ui-time-hour]');
        assert.equal(await timePanel.locator('[data-ui-time-second-field]').isVisible(), true);
        await hourPicker.selectOption('12', { force: true });
        await timePanel.locator('[data-ui-time-period]').selectOption('AM', { force: true });
        await timePanel.getByRole('button', { name: 'Apply' }).click();
        assert.equal(await desktop.locator('#example-time').inputValue(), '00:45:00');
        await timeButton.click();
        await hourPicker.selectOption('12', { force: true });
        await timePanel.locator('[data-ui-time-period]').selectOption('PM', { force: true });
        await timePanel.getByRole('button', { name: 'Apply' }).click();
        assert.equal(await desktop.locator('#example-time').inputValue(), '12:45:00');
        await desktop.locator('[data-preview-appearance]').click();
        await desktop.locator('[data-clock-format="24"]').click();
        await desktop.locator('[data-preview-preferences-close]').click();
        await timeButton.click();
        await timePanel.getByRole('button', { name: 'Clear' }).click();
        assert.equal(await desktop.locator('#example-time').inputValue(), '');
        await timeButton.click();
        assert.equal(await timePanel.locator('[data-ui-time-clear]').isVisible(), false);
        await timePanel.getByRole('button', { name: 'Cancel' }).click();

        const date = await open(desktop, 'example-date');
        assert.equal(await date.getAttribute('data-anchored'), '');
        assert.ok(await date.locator('[data-outside-month]').count() > 0);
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
        await date.getByRole('combobox', { name: /^Month/ }).click();
        await date.getByRole('option', { name: 'December', exact: true }).click();
        assert.equal(await date.locator('[data-ui-date-month-select]').inputValue(), '11');
        await date.getByRole('combobox', { name: /^Year/ }).click();
        await desktop.keyboard.press('Escape');
        assert.equal(await date.isVisible(), true);
        await date.getByRole('combobox', { name: /^Year/ }).click();
        await date.getByRole('option', { name: '2027', exact: true }).click();
        assert.equal(await date.locator('[data-ui-date-year]').inputValue(), '2027');
        await day(date, '2027-12-05').click();
        await apply(date).click();
        assert.equal(await desktop.locator('#example-date').inputValue(), '2027-12-05');
        await open(desktop, 'example-date');
        await date.locator('[data-ui-date-clear]').click();
        await apply(date).click();
        assert.equal(await desktop.locator('#example-date').inputValue(), '');
        await open(desktop, 'example-date');
        assert.equal(await date.locator('[data-ui-date-clear]').isVisible(), false);
        await desktop.keyboard.press('Escape');
        await date.waitFor({ state: 'hidden' });
        await open(desktop, 'example-date');
        await desktop.mouse.click(4, 4);
        await date.waitFor({ state: 'hidden' });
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
        assert.equal(await dateTime.getAttribute('data-anchored'), '');
        assert.equal(await dateTime.locator('[data-ui-date-time]').inputValue(), '09:30');
        const anchor = await trigger(mobile, 'example-date-time').boundingBox();
        const popup = await dateTime.boundingBox();
        const gap = Math.min(Math.abs(popup.y - anchor.y - anchor.height), Math.abs(anchor.y - popup.y - popup.height));
        assert.ok(gap <= 8, 'DateTime should stay anchored on narrow touch viewports: ' + gap);
        if (out) await dateTime.screenshot({ path: join(out, 'datetime-picker-open-mobile-id.png'), animations: 'disabled' });
        await day(dateTime, '2026-11-06').tap();
        assert.equal(await dateTime.locator('[data-ui-time-trigger]').count(), 0);
        await dateTime.locator('[data-ui-time-hour]').selectOption('17', { force: true });
        await dateTime.locator('[data-ui-time-minute]').selectOption('45', { force: true });
        assert.equal(await dateTime.locator('[data-ui-time-second-field]').isVisible(), true);
        await apply(dateTime).tap();
        assert.match(await mobile.locator('#example-date-time').inputValue(), /^2026-11-06T17:45(?::00)?$/);
        assert.equal(await mobile.locator('#example-date-time-timezone').inputValue(), 'Asia/Jakarta');
        await mobile.evaluate(() => document.documentElement.style.fontSize = '200%');
        assert.equal(await mobile.evaluate(() => getComputedStyle(document.documentElement).fontSize), '32px');
        await open(mobile, 'example-date-time');
        assert.equal(await dateTime.evaluate(el => {
            const rect = el.getBoundingClientRect();
            return rect.left >= 0 && rect.right <= innerWidth + 1 && rect.height <= innerHeight + 1
                && el.scrollWidth <= el.clientWidth + 1 && document.documentElement.scrollWidth <= innerWidth + 1;
        }), true);
        const scrollBody = dateTime.locator('[data-ui-date-scroll]');
        const footer = dateTime.locator('[data-ui-date-actions]');
        const footerBefore = await footer.boundingBox();
        assert.equal(await scrollBody.evaluate(el => el.scrollHeight > el.clientHeight), true);
        await scrollBody.evaluate(el => { el.scrollTop = el.scrollHeight; });
        await mobile.waitForFunction(() => document.querySelector('#example-date-time-picker-dialog [data-ui-date-scroll]').scrollTop > 0);
        const footerAfter = await footer.boundingBox();
        assert.ok(Math.abs(footerBefore.y - footerAfter.y) <= 1, 'Footer must stay in place when content scrolls');
        assert.equal(await dateTime.evaluate(dialog => {
            const actions = dialog.querySelector('[data-ui-date-actions]');
            const interior = dialog.getBoundingClientRect();
            const footerRect = actions.getBoundingClientRect();
            const midline = footerRect.top + footerRect.height / 2;
            const sides = [footerRect.left + 2, footerRect.right - 2];
            return dialog.scrollTop === 0
                && Math.abs(footerRect.width - dialog.clientWidth) <= 1
                && Math.abs(footerRect.bottom - interior.bottom + dialog.clientTop) <= 1
                && getComputedStyle(actions).backgroundColor === getComputedStyle(dialog).backgroundColor
                && sides.every(x => actions.contains(document.elementFromPoint(x, midline)));
        }), true, 'The opaque action row must span the entire panel with no scroll overlap');
        if (out) await dateTime.screenshot({ path: join(out, 'datetime-footer-scrolled-mobile-id.png'), animations: 'disabled' });
        await dateTime.locator('[data-ui-date-clear]').tap();
        await apply(dateTime).tap();
        assert.equal(await mobile.locator('#example-date-time').inputValue(), '');
        await open(mobile, 'example-date-time');
        assert.equal(await dateTime.locator('[data-ui-date-clear]').isVisible(), false);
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
