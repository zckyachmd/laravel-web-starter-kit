const { chromium, webkit } = require('playwright');
const assert = require('node:assert/strict');
const { mkdirSync } = require('node:fs');
const { join } = require('node:path');

const screenshotDir = process.env.SELECT_SCREENSHOT_DIR;
if (screenshotDir) mkdirSync(screenshotDir, { recursive: true });
const widths = [1440, 390];
const appearances = [['light', 'comfortable'], ['dark', 'compact']];

async function check(type, options) {
    const browser = await type.launch(options);
    try {
        for (const [width, scheme, density] of widths.flatMap((width) => appearances.map(([scheme, density]) => [width, scheme, density]))) {
            const page = await browser.newPage({ viewport: { width, height: 600 }, colorScheme: scheme, reducedMotion: 'reduce' });
            await page.route('**/__dev/design-system', async (route) => {
                const response = await route.fetch();
                const list = Array.from({ length: 40 }, (_, i) =>
                    `<option value="region-${i}" ${i === 38 ? 'selected' : ''} ${i === 39 ? 'disabled' : ''}>Region ${i + 1}: Otorisasi penyimpanan preferensi notifikasi organisasi untuk seluruh ruang kerja</option>`).join('');
                const html = (await response.text()).replace(/(<select\b[^>]*id="example-category"[^>]*>)[\s\S]*?(<\/select>)/, '$1' + list + '$2');
                await route.fulfill({ response, body: html });
            });
            await page.addInitScript((density) => localStorage.setItem('starter-kit:density', density), density);
            await page.goto('http://127.0.0.1:8175/__dev/design-system');
            const trigger = page.locator('#example-category-combobox');
            await trigger.waitFor();
            await trigger.evaluate((button) => {
                const field = button.closest('[data-ui-select]');
                field.style.overflow = 'hidden';
            });
            await trigger.click();
            const active = await page.evaluate(() => {
                const button = document.querySelector('#example-category-combobox');
                const list = document.querySelector('#example-category-listbox');
                const item = document.getElementById(button.getAttribute('aria-activedescendant'));
                const bounds = list.getBoundingClientRect(), row = item.getBoundingClientRect();
                return {
                    value: document.querySelector('#example-category').value,
                    visible: row.top >= bounds.top - 1 && row.bottom <= bounds.bottom + 1,
                    scrollTop: list.scrollTop,
                    panelHeight: list.parentElement.getBoundingClientRect().height,
                    count: list.querySelectorAll('[role=option]').length,
                };
            });
            console.log(type.name(), width, scheme, density, JSON.stringify(active));
            assert.equal(active.count, 40);
            assert.equal(active.value, 'region-38');
            assert.ok(active.visible, 'Opening the popup must reveal its current active option.');
            assert.ok(active.panelHeight <= 320);
            if (screenshotDir && type.name() === 'chromium') {
                await page.waitForFunction(() => {
                    const list = document.querySelector('#example-category-listbox');
                    return getComputedStyle(list.parentElement).opacity === '1';
                });
                await page.screenshot({
                    path: join(screenshotDir, `select-long-${width}-${scheme}.png`),
                    animations: 'disabled',
                });
                assert.equal(await trigger.getAttribute('aria-expanded'), 'true');
            }
            await trigger.press('Home');
            await trigger.press('End');
            await trigger.press('Enter');
            assert.equal(await page.locator('#example-category').inputValue(), 'region-38');
            await page.locator('#density-combobox').click();
            assert.equal(await trigger.getAttribute('aria-expanded'), 'false');
            assert.equal(await page.locator('#density-combobox').getAttribute('aria-expanded'), 'true');
            await page.close();
        }
    } finally {
        await browser.close();
    }
}
Promise.allSettled([
    check(chromium, { executablePath: process.env.SELECT_CHROMIUM_PATH }),
    check(webkit, {}),
]).then(results => {
    for (const result of results) if (result.status === 'rejected') {
        console.error(result.reason.message);
        process.exitCode = 1;
    }
});
