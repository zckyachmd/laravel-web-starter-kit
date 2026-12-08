const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { join } = require('node:path');
const en = process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system';
const id = process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system';
const out = process.env.DESIGN_SCREENSHOT_DIR;
const capture = async (page, name) => {
    if (out) await page.screenshot({ path: join(out, name + '.png'), animations: 'disabled' });
};

async function choose(panel, native, option, firstOpen) {
    const field = panel.locator(native).locator('..');
    const control = field.locator('[data-ui-select-trigger]');
    assert.equal(await control.getAttribute('aria-autocomplete'), 'list');
    await control.click();
    await control.fill(option);
    const popup = panel.getByRole('listbox');
    await popup.waitFor();
    if (firstOpen) await firstOpen(popup);
    await popup.getByRole('option', { name: option, exact: true }).click();
    await popup.waitFor({ state: 'hidden' });
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const width of [320, 390, 1440]) {
            const mobile = width < 600;
            const page = await browser.newPage({ viewport: { width, height: 840 }, colorScheme: mobile ? 'dark' : 'light', hasTouch: mobile, isMobile: mobile, reducedMotion: 'reduce' });
            await page.addInitScript(() => localStorage.setItem('starter-kit:clock', '12'));
            await page.goto(mobile ? id : en);
            const localTime = page.locator('#example-time-time-trigger');
            const dateTime = page.locator('#example-date-time-picker-trigger');
            for (const field of [localTime, dateTime]) await field.waitFor();
            assert.match(await localTime.innerText(), /09:30:00 AM/);
            assert.match(await dateTime.innerText(), /09:30:00 AM/);
            const fits = await dateTime.locator('[data-ui-date-value]').evaluate(el => {
                const clock = el.querySelector('[data-ui-date-time-text]');
                const date = el.querySelector('[data-ui-date-date-text]');
                return [el, clock, date].every(e => e.scrollWidth <= e.clientWidth + 1)
                    && Math.abs(clock.getBoundingClientRect().top - date.getBoundingClientRect().top) < 2;
            });
            assert.ok(fits, width + ': formatted DateTime should fit on one row');
            const dialog = page.locator('#example-date-time-picker-dialog');
            await dateTime.click();
            const monthControl = dialog.locator('[data-ui-date-month-select]').locator('..').locator('[data-ui-select-trigger]');
            await monthControl.click();
            const monthList = dialog.getByRole('listbox');
            await monthList.waitFor();
            await page.keyboard.press('Escape');
            await monthList.waitFor({ state: 'hidden' });
            assert.ok(await dialog.isVisible());
            await choose(dialog, '[data-ui-time-hour]', '07', async popup => {
                assert.ok((await popup.boundingBox()).height <= 216);
                if (width === 320) await capture(page, 'polish-datetime-bounded-options-320');
            });
            await choose(dialog, '[data-ui-time-minute]', '04');
            await choose(dialog, '[data-ui-time-second]', '09');
            await choose(dialog, '[data-ui-time-period]', 'PM');
            const order = await dialog.locator('.ui-time-input__parts > div:not([hidden]) select').evaluateAll(fields => fields.map(field => field.id.split('-').at(-1)));
            assert.deepEqual(order, ['hour', 'minute', 'second', 'period']);
            if (width === 390) await capture(page, 'clock-period-separated-390');
            await dialog.locator('[data-ui-date-apply]').click();
            assert.match(await dateTime.innerText(), /07:04:09 PM/);
            assert.equal(await page.locator('#example-date-time').inputValue(), '2026-11-04T19:04:09');
            await localTime.click();
            const time = page.locator('#example-time-time-panel');
            await choose(time, '[data-ui-time-hour]', '12');
            await choose(time, '[data-ui-time-period]', 'AM');
            await choose(time, '[data-ui-time-minute]', '01');
            await choose(time, '[data-ui-time-second]', '07');
            await time.locator('[data-ui-time-apply]').click();
            assert.match(await localTime.innerText(), /12:01:07 AM/);
            assert.equal(await page.locator('#example-time').inputValue(), '00:01:07');
            const minuteDemo = page.locator('#example-minute-time-time-trigger');
            await page.locator('details', { has: minuteDemo }).locator('summary').click();
            await minuteDemo.click();
            const noSeconds = page.locator('#example-minute-time-time-panel');
            assert.deepEqual(await noSeconds.locator('.ui-time-input__parts > div:not([hidden]) select').evaluateAll(fields => fields.map(field => field.id.split('-').at(-1))), ['hour', 'minute', 'period']);
            await choose(noSeconds, '[data-ui-time-hour]', '12');
            await choose(noSeconds, '[data-ui-time-minute]', '03');
            await choose(noSeconds, '[data-ui-time-period]', 'PM');
            if (width === 320) await capture(page, 'clock-period-without-seconds-320');
            await noSeconds.locator('[data-ui-time-apply]').click();
            assert.equal(await page.locator('#example-minute-time').inputValue(), '12:03');
            console.log(width + ': searchable hour/minute/second/AM–PM, separate period, minute-only and native form values passed');
            if (!mobile) {
                for (const [position, opener] of [
                    ['top-start', 'toast-example-top-start'],
                    ['top-end', 'toast-example-top-end'],
                    ['bottom-start', 'toast-example-bottom-start'],
                    ['bottom-end', 'toast-example-trigger'],
                ]) {
                    await page.locator('#' + opener).click();
                    const toast = page.locator('#toast-preview-' + position);
                    await toast.waitFor();
                    const box = await toast.boundingBox();
                    assert.ok(position.startsWith('top') ? box.y < 40 : 840 - box.y - box.height < 40);
                    assert.ok(position.endsWith('start') ? box.x < 40 : width - box.x - box.width < 40);
                }
                await capture(page, 'polish-toast-four-corners-desktop');
                const auto = page.locator('#toast-preview-top-start');
                assert.equal(await auto.locator('[data-ui-toast-close]').count(), 0);
                await auto.waitFor({ state: 'hidden', timeout: 6500 });
                const action = page.locator('#toast-preview-top-end');
                await action.getByRole('button', { name: 'Run sample action' }).click();
                await action.waitFor({ state: 'hidden' });
                assert.match(await page.locator('[data-toast-demo-result]').innerText(), /No data was changed/);
                const bottom = page.locator('#toast-preview-bottom-end');
                await bottom.getByRole('button', { name: 'Dismiss notification' }).click();
                await bottom.waitFor({ state: 'hidden' });
                assert.ok(await page.locator('#toast-example-trigger').evaluate(el => el === document.activeElement));
                console.log('Toast: all four corners, timeout, action event, close and focus restoration passed');
            }
            await page.close();
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
