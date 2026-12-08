const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { join } = require('node:path');
const base = process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system';
const out = process.env.DESIGN_SCREENSHOT_DIR;

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const width of [320, 390, 1440]) {
            const mobile = width < 600;
            const page = await browser.newPage({ viewport: { width, height: 840 }, timezoneId: 'Asia/Jakarta', colorScheme: mobile ? 'dark' : 'light', hasTouch: mobile, isMobile: mobile });
            await page.clock.setFixedTime(new Date('2026-11-13T03:26:00.000Z'));
            await page.goto(base);
            for (const id of ['listing-status', 'listing-view', 'listing-sort', 'listing-direction']) {
                const fallback = page.locator('#' + id);
                const trigger = page.locator('#' + id + '-combobox');
                const listbox = page.locator('#' + id + '-listbox');
                await trigger.waitFor();
                assert.equal(await fallback.getAttribute('aria-hidden'), 'true');
                assert.equal(await fallback.evaluate(el => el.tabIndex), -1);
                assert.equal(await trigger.locator('svg').count(), 1);
                const original = await fallback.inputValue();
                if (mobile) await trigger.tap();
                else {
                    await trigger.scrollIntoViewIfNeeded();
                    await trigger.press('ArrowDown');
                }
                await listbox.waitFor();
                await page.waitForFunction(box => {
                    const rect = box.getBoundingClientRect();
                    const view = window.visualViewport;
                    const x = view?.offsetLeft ?? 0, y = view?.offsetTop ?? 0;
                    const right = x + (view?.width ?? innerWidth), bottom = y + (view?.height ?? innerHeight);
                    return rect.width > 0 && rect.height > 0 && rect.left >= x - 1 && rect.top >= y - 1
                        && rect.right <= right + 1 && rect.bottom <= bottom + 1;
                }, await listbox.locator('..').elementHandle(), { timeout: 2500 }).catch(async error => {
                    const details = await trigger.evaluate(el => ({
                        trigger: el.getBoundingClientRect().toJSON(), y: window.scrollY,
                        expanded: el.getAttribute('aria-expanded'),
                        list: document.getElementById(el.getAttribute('aria-controls'))?.parentElement.getBoundingClientRect().toJSON(),
                        height: window.visualViewport?.height,
                    }));
                    throw new Error(id + ' popup should stay in the viewport: ' + JSON.stringify(details), { cause: error });
                });
                await page.keyboard.press('Escape');
                await listbox.waitFor({ state: 'hidden' });
                assert.equal(await fallback.inputValue(), original, 'Closing does not apply a draft.');
                assert.equal(await trigger.evaluate(el => el === document.activeElement), true);
                if (out && width === 390 && id === 'listing-status') {
                    await trigger.tap();
                    await listbox.waitFor();
                    await page.screenshot({ path: join(out, 'listing-redesigned-select-390.png'), animations: 'disabled' });
                    await page.keyboard.press('Escape');
                }
            }
            const team = page.locator('#example-searchable-team-combobox');
            await team.click();
            await page.locator('#example-searchable-team-listbox').waitFor();
            await page.keyboard.press('Escape');
            await page.locator('#example-searchable-team-listbox').waitFor({ state: 'hidden' });

            for (const [id, nextValue, label] of [
                ['example-date', '2026-11-13', 'Hari ini'],
                ['example-date-time', '2026-11-13T10:26', 'Sekarang'],
            ]) {
                const field = page.locator('#' + id);
                const launcher = page.locator('#' + id + '-picker-trigger');
                const dialog = page.locator('#' + id + '-picker-dialog');
                const clear = dialog.locator('[data-ui-date-clear]');
                const apply = dialog.locator('[data-ui-date-apply]');
                const now = dialog.getByRole('button', { name: label, exact: true });
                await launcher.click();
                assert.ok(await clear.isVisible() && await now.isEnabled());
                await clear.click();
                assert.equal(await clear.isVisible(), false);
                await apply.click();
                assert.equal(await field.inputValue(), '');
                await launcher.click();
                assert.equal(await clear.isVisible(), false);
                assert.ok(await now.isVisible());
                await now.click();
                assert.equal(await field.inputValue(), '');
                assert.equal(await clear.isVisible(), false);
                if (out && width === 320 && id === 'example-date-time') {
                    await page.screenshot({ path: join(out, 'datetime-now-empty-320.png'), animations: 'disabled' });
                }
                await apply.click();
                assert.equal((await field.inputValue()).replace(/(T\d{2}:\d{2}):00$/, '$1'), nextValue);
                await launcher.click();
                assert.ok(await clear.isVisible() && await now.isVisible());
                await page.keyboard.press('Escape');
                await dialog.waitFor({ state: 'hidden' });
            }
            const input = page.locator('#example-time');
            const trigger = page.locator('#example-time-time-trigger');
            const panel = page.locator('#example-time-time-panel');
            const clear = panel.locator('[data-ui-time-clear]');
            const now = panel.getByRole('button', { name: 'Sekarang', exact: true });
            await trigger.click();
            assert.ok(await clear.isVisible() && await now.isVisible());
            const clockPart = panel.locator('[data-ui-time-hour]');
            assert.equal(await clockPart.evaluate(el => el instanceof HTMLSelectElement), true);
            assert.equal(await panel.locator('.ui-select__search-chevron:visible').count(), 3);
            await clear.click();
            assert.equal(await input.inputValue(), '');
            await trigger.click();
            assert.equal(await clear.isVisible(), false);
            assert.ok(await now.isVisible());
            await now.click();
            assert.equal(await input.inputValue(), '');
            assert.equal(await panel.locator('[data-ui-time-hour]').inputValue(), '10');
            assert.equal(await panel.locator('[data-ui-time-minute]').inputValue(), '26');
            assert.equal(await clear.isVisible(), false);
            if (out && width === 390) await page.screenshot({ path: join(out, 'time-now-empty-390.png'), animations: 'disabled' });
            await panel.locator('[data-ui-time-apply]').click();
            assert.equal(await input.inputValue(), '10:26:00');
            await trigger.click();
            assert.ok(await clear.isVisible() && await now.isVisible());
            await page.keyboard.press('Escape');
            await panel.waitFor({ state: 'hidden' });
            await page.close();
            console.log(width + ': redesigned toolbar Select and native fallback, searchable popup, Now drafts and Clear state passed');
        }
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
