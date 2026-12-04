const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const { join } = require('node:path');

const capture = process.env.DESIGN_SCREENSHOT_DIR;
const base = new URL(process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system').origin;
const path = base + '/__dev/workspace';

async function noDocumentOverflow(page) {
    const { view, documentWidth } = await page.evaluate(() => ({
        view: document.documentElement.clientWidth,
        documentWidth: document.documentElement.scrollWidth,
    }));
    assert.ok(documentWidth <= view + 1, `Document overflows: ${documentWidth} > ${view}`);
}

async function focused(locator) {
    await locator.evaluate((node) => {
        if (node !== document.activeElement) throw new Error('Focus not at expected element.');
    });
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const [width, device] of [[1440, 'desktop'], [390, 'mobile'], [320, 'mobile-small']]) {
            for (const theme of ['light', 'dark']) {
                const page = await browser.newPage({ viewport: { width, height: 900 }, colorScheme: theme, reducedMotion: 'reduce' });
                try {
                    await page.goto(path);
                    await page.locator('[data-shell-dialog-ready]').waitFor();
                    await page.evaluate(() => document.fonts.ready);
                    assert.equal(await page.locator('html').getAttribute('data-palette'), 'sand');
                    await noDocumentOverflow(page);

                    if (capture && width !== 320) await page.screenshot({ path: join(capture, `shell-dashboard-${device}-${theme}.png`), animations: 'disabled' });

                    const command = page.locator('#workspace-command');
                    const search = command.locator('[data-shell-search]');
                    const opener = page.locator('[data-shell-open="workspace-command"]');
                    await opener.click();
                    await search.waitFor();
                    await focused(search);
                    assert.equal(await command.evaluate((el) => getComputedStyle(el).animationName), 'none');
                    await search.fill('directory');
                    assert.equal(await command.locator('li:visible').count(), 1);
                    await search.press('ArrowDown');
                    await focused(command.getByRole('link', { name: 'Workspace directory' }));
                    await page.keyboard.press('Escape');
                    await command.waitFor({ state: 'hidden' });
                    await focused(opener);

                    if (device === 'desktop') {
                        const collapse = page.locator('[data-shell-collapse]');
                        await collapse.click();
                        assert.equal(await collapse.getAttribute('aria-expanded'), 'false');
                        assert.equal(await page.locator('#workspace-sidebar').getByRole('link', { name: 'Dashboard' }).count(), 1);
                    } else {
                        const drawer = page.locator('#workspace-navigation');
                        const trigger = page.locator('[data-shell-open="workspace-navigation"]');
                        const size = await trigger.boundingBox();
                        assert.ok(size.width >= 44 && size.height >= 44);
                        await trigger.click();
                        await drawer.waitFor();
                        assert.equal(await drawer.getByRole('link', { name: 'Workspace directory' }).count(), 1);
                        if (capture && width === 390) await page.screenshot({ path: join(capture, `shell-drawer-${theme}.png`), animations: 'disabled' });
                        await page.keyboard.press('Escape');
                        await drawer.waitFor({ state: 'hidden' });
                        await focused(trigger);
                    }

                    const control = page.locator('#workspace-appearance');
                    await control.evaluate((element, value) => {
                        element.value = value;
                        element.dispatchEvent(new Event('change', { bubbles: true }));
                    }, theme);
                    await page.goto(path + '/listings?q=Design+Ops');
                    assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
                    assert.match(await page.locator('[data-listing-preview]').innerText(), /Design Ops/);
                    await noDocumentOverflow(page);
                    if (capture && width !== 320) await page.screenshot({ path: join(capture, `shell-listing-${device}-${theme}.png`), animations: 'disabled' });
                } finally {
                    await page.close();
                }
            }
        }

        const fallback = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 800 } });
        await fallback.goto(path);
        await fallback.locator('#workspace-sidebar').getByRole('link', { name: 'Workspace directory' }).click();
        await fallback.locator('[data-listing-preview]').waitFor();
        await fallback.close();
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
