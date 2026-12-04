const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { join } = require('node:path');
const en = process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system';
const id = process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system';
const out = process.env.DESIGN_SCREENSHOT_DIR;
const capture = async (page, name) => {
    if (out) await page.screenshot({ path: join(out, name + '.png'), animations: 'allow' });
};
const stack = '#toast-examples [data-toast-stack-sample]';
const scale = node => node.evaluate(el => new DOMMatrix(getComputedStyle(el).transform).a);

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const desktop = await browser.newPage({ viewport: { width: 1440, height: 840 } });
        await desktop.goto(en);
        const opener = desktop.locator('#toast-example-stack');
        await opener.click();
        const front = desktop.locator('#toast-preview-stack-3[data-toast-layer="front"]');
        const back = desktop.locator(stack + '[data-toast-layer="peek"][inert]');
        await front.waitFor();
        assert.equal(await back.count(), 2);
        assert.equal(await opener.evaluate(el => el === document.activeElement), true);
        const waitingTimer = desktop.locator('#toast-preview-stack-1 [data-toast-progress-fill]');
        const waiting = await scale(waitingTimer);
        await desktop.waitForTimeout(220);
        assert.ok(Math.abs((await scale(waitingTimer)) - waiting) < 0.01, 'Back-of-stack timer must not count down.');
        await capture(desktop, 'toast-stack-collapsed');
        await front.hover();
        await desktop.locator(stack + '[data-toast-layer="expanded"]').first().waitFor();
        assert.equal(await desktop.locator(stack + '[data-toast-layer="expanded"]:not([inert])').count(), 2);
        await capture(desktop, 'toast-stack-expanded');
        const toggle = front.getByRole('button', { name: 'Notification stack', expanded: true });
        const stackButton = front.getByRole('button', { name: 'Notification stack' });
        assert.equal(await stackButton.getAttribute('aria-expanded'), 'true');
        await toggle.click();
        assert.equal(await stackButton.getAttribute('aria-expanded'), 'false', 'Toggle must collapse the already-expanded stack.');
        assert.equal(await back.count(), 2);
        await desktop.mouse.move(700, 400);
        await opener.focus();
        // Let pointer and focus both leave before verifying keyboard expansion.
        await desktop.waitForTimeout(160);
        await stackButton.focus();
        assert.equal(await stackButton.getAttribute('aria-expanded'), 'true');
        await desktop.keyboard.press('Space');
        assert.equal(await stackButton.getAttribute('aria-expanded'), 'false');
        await opener.focus();

        await desktop.locator('#toast-example-trigger').click();
        await desktop.locator('#toast-preview-bottom-end[data-toast-layer="front"]').waitFor();
        const oldest = desktop.locator('#toast-preview-stack-1');
        assert.equal(await oldest.getAttribute('data-toast-layer'), 'queued');
        assert.equal(await oldest.evaluate(el => el.inert), true);

        await desktop.locator('#toast-example-top-start').click();
        const timed = desktop.locator('#toast-preview-top-start');
        const fill = timed.locator('[data-toast-progress-fill]');
        await timed.waitFor();
        await desktop.mouse.move(700, 400);
        await desktop.waitForFunction(el => new DOMMatrix(getComputedStyle(el).transform).a < 0.96, await fill.elementHandle());
        await timed.hover();
        const stopped = await scale(fill);
        await desktop.waitForTimeout(350);
        assert.ok(Math.abs((await scale(fill)) - stopped) < 0.025, 'Hover pauses the visible timer.');
        await capture(desktop, 'toast-timer-paused');
        await desktop.mouse.move(700, 400);
        await timed.waitFor({ state: 'hidden', timeout: 6500 });
        await desktop.close();

        for (const width of [320, 390]) {
            const mobile = await browser.newPage({ viewport: { width, height: 760 }, colorScheme: 'dark', isMobile: true, hasTouch: true, reducedMotion: 'reduce' });
            await mobile.goto(id);
            await mobile.locator('#toast-example-stack').tap();
            const toast = mobile.locator('#toast-preview-stack-3');
            await toast.waitFor();
            assert.equal(await mobile.locator(stack + '[data-toast-layer="peek"]').count(), 2);
            await toast.locator('[data-toast-stack-toggle]').tap();
            await mobile.locator(stack + '[data-toast-layer="expanded"]').first().waitFor();
            for (const notice of await mobile.locator(stack + ':not([data-toast-layer="queued"])').all()) {
                const parent = await notice.boundingBox();
                assert.ok(parent.x >= -1 && parent.x + parent.width <= width + 1 && parent.y >= -1 && parent.y + parent.height <= 761, JSON.stringify(parent));
            }
            if (width === 390) await capture(mobile, 'toast-stack-mobile-390');
            await mobile.evaluate(() => {
                const target = document.createElement('button');
                target.id = 'toast-audit-outside';
                target.textContent = 'Outside stack';
                target.style.cssText = 'position:fixed;top:0;left:0;width:125px;height:44px';
                document.body.append(target);
            });
            await toast.locator('[data-toast-stack-toggle]').tap();
            await mobile.locator(stack + '[data-toast-layer="expanded"]').first().waitFor({ state: 'hidden' });
            await toast.locator('[data-toast-stack-toggle]').tap();
            await mobile.locator(stack + '[data-toast-layer="expanded"]').first().waitFor();
            await mobile.locator('#toast-audit-outside').tap();
            await mobile.locator(stack + '[data-toast-layer="expanded"]').first().waitFor({ state: 'hidden' });
            assert.equal(await toast.locator('[data-toast-stack-toggle]').getAttribute('aria-expanded'), 'false');
            await mobile.close();
        }
        console.log('Toast stack: layers, queue, pointer/touch expansion, visible timer, pause/expiry and bounds passed');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
