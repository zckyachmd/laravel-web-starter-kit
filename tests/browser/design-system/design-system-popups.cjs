const assert = require('node:assert/strict');
const { chromium, webkit } = require('playwright');

const engines = { chromium, webkit };
const en = process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system';
const id = process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system';

async function insideViewport(panel) {
    await panel.waitFor();
    await panel.page().waitForFunction(el => {
        const box = el.getBoundingClientRect();
        const vv = window.visualViewport;
        const left = vv?.offsetLeft ?? 0;
        const top = vv?.offsetTop ?? 0;
        const right = left + (vv?.width ?? innerWidth);
        const bottom = top + (vv?.height ?? innerHeight);
        return box.width > 0 && box.height > 0 && box.left >= left - 1 && box.top >= top - 1
            && box.right <= right + 1 && box.bottom <= bottom + 1;
    }, await panel.elementHandle(), { timeout: 2500 });
}

(async () => {
    for (const name of (process.env.DESIGN_POPUP_BROWSERS || 'chromium').split(',')) {
        const browser = await engines[name].launch(name === 'chromium' ? { executablePath: process.env.SELECT_CHROMIUM_PATH } : {});
        try {
            for (const [width, height, dark] of [[1440, 800, false], [390, 600, true], [320, 600, true]]) {
                const page = await browser.newPage({ viewport: { width, height }, colorScheme: dark ? 'dark' : 'light', reducedMotion: 'reduce', hasTouch: dark, isMobile: dark });
                await page.goto(dark ? id : en);
                const select = page.locator('#example-category-combobox');
                const popup = page.locator('#example-category-listbox');
                await select.click();
                await insideViewport(popup);
                await page.keyboard.press('Escape');
                await popup.waitFor({ state: 'hidden' });
                assert.equal(await select.evaluate(e => e === document.activeElement), true);

                const header = page.locator('.ds-column-filter').first();
                const disclosure = header.locator('summary');
                const filter = header.locator('[data-column-filter-panel]');
                await disclosure.click();
                await insideViewport(filter);
                const search = filter.locator('[role=combobox]');
                await search.fill('Training');
                await filter.locator('[role=option]:visible').first().waitFor();
                await page.keyboard.press('Escape');
                await filter.locator('[role=listbox]').waitFor({ state: 'hidden' });
                assert.equal(await filter.isVisible(), true);
                await page.keyboard.press('Escape');
                await filter.waitFor({ state: 'hidden' });
                await disclosure.click();
                await filter.waitFor();
                await page.keyboard.press('Shift+Tab');
                await filter.waitFor({ state: 'hidden' });

                const timeTrigger = page.locator('#example-time-time-trigger');
                const timePanel = page.locator('#example-time-time-panel');
                await timeTrigger.click();
                await insideViewport(timePanel);
                await page.keyboard.press('Escape');
                await timePanel.waitFor({ state: 'hidden' });
                assert.equal(await timeTrigger.evaluate(e => e === document.activeElement), true);

                const tooltip = page.locator('#listing-search-help');
                const tipTrigger = page.locator('[aria-describedby="listing-search-help"]');
                await tipTrigger.scrollIntoViewIfNeeded();
                if (dark) await tipTrigger.tap(); else await tipTrigger.focus();
                await insideViewport(tooltip);
                await page.keyboard.press('Escape');
                await tooltip.waitFor({ state: 'hidden' });

                const widths = [];
                for (const variant of ['modal-sm', 'modal-md', 'modal-lg', 'modal-2lg', 'modal-fullscreen', 'drawer', 'confirm']) {
                    const trigger = page.locator('#overlay-' + variant);
                    await trigger.click();
                    const dialog = page.locator('dialog:modal');
                    await insideViewport(dialog);
                    assert.ok(await dialog.evaluate(el => el.contains(document.activeElement)));
                    widths.push((await dialog.boundingBox()).width);
                    assert.equal(await dialog.getAttribute('closedby'), variant === 'confirm' ? 'closerequest' : null);
                    if (variant === 'confirm') {
                        const box = await dialog.boundingBox();
                        assert.ok(box.x > 4 || box.y > 4, 'The confirm backdrop must be reachable');
                        await page.mouse.click(3, 3);
                        assert.equal(await dialog.isVisible(), true, 'Outside click must not close the protected confirmation');
                        if (dark) {
                            await page.touchscreen.tap(3, 3);
                            assert.equal(await dialog.isVisible(), true, 'Outside tap must not close the protected confirmation');
                        }
                    }
                    await page.keyboard.press('Escape');
                    await dialog.waitFor({ state: 'detached' });
                    assert.ok(await trigger.evaluate(e => e === document.activeElement), variant);
                }
                const confirmTrigger = page.locator('#overlay-confirm');
                for (const action of ['[data-overlay-cancel]', '[data-overlay-close]']) {
                    await confirmTrigger.click();
                    const protectedDialog = page.locator('dialog:modal');
                    await protectedDialog.locator(action).click();
                    await protectedDialog.waitFor({ state: 'detached' });
                    assert.ok(await confirmTrigger.evaluate(el => el === document.activeElement), action);
                }
                assert.ok(widths.slice(0, 5).every((v, i) => !i || v >= widths[i - 1]));
                assert.equal(Math.round(widths[4]), width);
                if (width === 1440) {
                    const panel = page.locator('#example-date-time-picker-dialog');
                    const launch = page.locator('#example-date-time-picker-trigger');
                    const list = page.locator('#example-category-listbox');
                    const selectPopup = list.locator('..');
                    const spinner = page.locator('.ui-spinner:not(.ui-button__spinner)').first();
                    const skeleton = page.locator('.ui-skeleton').first();
                    const animationName = locator => locator.evaluate(el => getComputedStyle(el).animationName);
                    await launch.click();
                    assert.equal(await animationName(panel), 'none');
                    await page.keyboard.press('Escape');
                    await panel.waitFor({ state: 'hidden' });
                    await select.click();
                    await list.waitFor();
                    assert.equal(await animationName(selectPopup), 'none');
                    assert.equal(await animationName(spinner), 'none');
                    assert.equal(await animationName(skeleton), 'none');
                    await page.keyboard.press('Escape');
                    await list.waitFor({ state: 'hidden' });

                    await page.emulateMedia({ reducedMotion: 'no-preference' });
                    await launch.click();
                    assert.equal(await animationName(panel), 'ds-overlay-appear');
                    assert.equal(await panel.evaluate(el => getComputedStyle(el).translate), 'none', 'The DateTime scroll container must not move.');
                    await page.keyboard.press('Escape');
                    await panel.waitFor({ state: 'hidden' });
                    await select.click();
                    await list.waitFor();
                    assert.equal(await animationName(selectPopup), 'ds-anchored-appear');
                    assert.equal(await selectPopup.evaluate(el => ['top','bottom'].includes(el.dataset.placement)), true);
                    assert.equal(await animationName(spinner), 'ui-spin');
                    assert.equal(await animationName(skeleton), 'ui-skeleton-pulse');
                    await page.keyboard.press('Escape');
                    await list.waitFor({ state: 'hidden' });
                }
                await page.close();
                console.log(name + ' ' + width + ': select, nested filter, date/time, tooltip, dialogs, motion and drawer passed');
            }
        } finally {
            await browser.close();
        }
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
