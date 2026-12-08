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
const deckSelector = '[data-ui-toast-deck]';

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const desktop = await browser.newPage({ viewport: { width: 1440, height: 840 } });
        await desktop.goto(en);
        const opener = desktop.locator('#toast-example-stack');
        const specimenCount = await desktop.locator(stack).count();
        await opener.click();
        const front = desktop.locator('#toast-preview-stack-3');
        const back = desktop.locator(stack + '[data-toast-layer="peek"][inert]');
        const deck = desktop.locator(deckSelector);
        await front.waitFor();
        assert.equal(await back.count(), 2);
        assert.equal(await front.locator('[data-toast-stack-count], [data-toast-stack-toggle], [data-toast-stack-next]').count(), 0);
        assert.equal(await front.getAttribute('data-toast-duration'), '12000');
        assert.equal(await front.locator('[data-toast-progress]').count(), 1, 'The stack can opt in to the bar.');
        assert.equal(await opener.evaluate(el => el === document.activeElement), true);
        const waitingTimer = desktop.locator('#toast-preview-stack-1 [data-toast-progress-fill]');
        const waiting = await scale(waitingTimer);
        await desktop.waitForTimeout(220);
        assert.ok(Math.abs((await scale(waitingTimer)) - waiting) < 0.01, 'Back-of-stack timer must not count down.');
        const frontBox = await front.boundingBox();
        for (const card of await back.all()) {
            const box = await card.boundingBox();
            assert.ok(box.y < frontBox.y - 2, 'Every bottom deck card must visibly peek above the front.');
        }
        await capture(desktop, 'toast-stack-collapsed');
        await front.hover();
        await deck.waitFor();
        assert.equal(await deck.locator('[data-ui-toast]:not([inert])').count(), specimenCount);
        assert.ok(specimenCount >= 8, 'Showcase should provide enough real samples to demonstrate scrolling.');
        assert.ok(await deck.evaluate(el => el.scrollHeight > el.clientHeight), 'Desktop demo actually overflows without modifying content.');
        await front.evaluate(el => Promise.all(el.parentElement.getAnimations({ subtree: true }).map(animation => animation.finished.catch(() => {}))));
        await capture(desktop, 'toast-stack-expanded');
        await desktop.mouse.move(700, 400);
        await deck.waitFor({ state: 'detached' });
        await front.focus();
        await deck.waitFor();
        assert.equal(await front.evaluate(el => el === document.activeElement), true);
        await desktop.keyboard.press('Escape');
        await deck.waitFor({ state: 'detached' });
        assert.equal(await front.evaluate(el => el === document.activeElement), true);
        await opener.focus();

        await desktop.locator('#toast-example-trigger').click();
        const newFront = desktop.locator('#toast-preview-bottom-end[data-toast-layer="front"]');
        await newFront.waitFor();
        const deferred = desktop.locator('#toast-preview-stack-1');
        assert.equal(await deferred.getAttribute('data-toast-layer'), 'queued');
        assert.equal(await deferred.evaluate(el => el.inert), true);
        await newFront.hover();
        await deck.waitFor();
        assert.equal(await deck.locator('[data-ui-toast]:not([inert])').count(), specimenCount + 1, 'Expanded deck includes the queued card.');
        await desktop.mouse.move(700, 400);

        await desktop.locator('#toast-example-bottom-start').click();
        const defaultTimed = desktop.locator('#toast-preview-bottom-start');
        await defaultTimed.waitFor();
        assert.equal(await defaultTimed.getAttribute('data-toast-duration'), '12000');
        assert.equal(await defaultTimed.locator('[data-toast-progress]').count(), 0, 'Timer bar is opt-in, not required for auto-dismiss.');
        await desktop.mouse.move(700, 400);
        await defaultTimed.waitFor({ state: 'hidden', timeout: 14000 });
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
        const closingStack = await browser.newPage({ viewport: { width: 1440, height: 900 } });
        await closingStack.goto(en);
        await closingStack.locator('#toast-example-stack').click();
        await closingStack.locator('#toast-preview-stack-3').hover();
        const closingDeck = closingStack.locator(deckSelector);
        await closingDeck.waitFor();
        const middle = closingDeck.locator('#toast-preview-stack-2');
        const survivor = closingDeck.locator('#toast-preview-stack-1');
        await closingDeck.evaluate(el => Promise.all(el.getAnimations({ subtree: true }).map(animation => animation.finished.catch(() => {}))));
        const originalY = (await survivor.boundingBox()).y;
        await capture(closingStack, 'toast-stack-before-middle-dismiss');
        await middle.evaluate(el => {
            el.addEventListener('ui:toast-dismiss', () => {
                const survivor = document.getElementById('toast-preview-stack-1');
                window.auditToastReflow = {
                    y: survivor.getBoundingClientRect().y,
                    moves: survivor.getAnimations().some(animation => animation.effect?.getKeyframes().some(frame => frame.translate && frame.translate !== '0px 0px')),
                    focus: survivor.contains(document.activeElement),
                };
            }, { once: true });
        });
        await middle.locator('[data-ui-toast-close]').focus();
        await closingStack.keyboard.press('Enter');
        await middle.waitFor({ state: 'hidden' });
        const motion = await closingStack.evaluate(() => window.auditToastReflow);
        assert.equal(motion.moves, true, 'Surviving card should animate into the removed card’s space.');
        assert.equal(motion.focus, true, 'Focus moves to an adjacent toast, not back to the page opener.');
        assert.ok(Math.abs(motion.y - originalY) < 3, 'Compaction begins at the previous rendered position instead of snapping.');
        await survivor.evaluate(el => Promise.all(el.getAnimations().map(animation => animation.finished.catch(() => {}))));
        assert.ok((await survivor.boundingBox()).y > originalY + 20, 'Older notice settles into the vacated spot.');
        await capture(closingStack, 'toast-stack-after-middle-dismiss');
        await closingStack.close();
        await desktop.close();

        for (const width of [320, 390]) {
            const mobile = await browser.newPage({ viewport: { width, height: 540 }, colorScheme: 'dark', isMobile: true, hasTouch: true, reducedMotion: 'reduce' });
            await mobile.goto(id);
            const mobileSpecimenCount = await mobile.locator(stack).count();
            await mobile.locator('#toast-example-stack').tap();
            const toast = mobile.locator('#toast-preview-stack-3');
            const mobileDeck = mobile.locator(deckSelector);
            await toast.waitFor();
            assert.equal(await mobile.locator(stack + '[data-toast-layer="peek"]').count(), 2);
            await mobile.evaluate(() => {
                const target = document.createElement('button');
                target.id = 'toast-audit-outside';
                target.textContent = 'Outside stack';
                target.style.cssText = 'position:fixed;z-index:80;top:0;left:0;width:125px;height:16px';
                document.body.append(target);
            });
            await toast.locator('.ui-toast__title').tap();
            await mobileDeck.waitFor();
            assert.equal(await mobileDeck.locator('[data-ui-toast]:not([inert])').count(), mobileSpecimenCount);
            const frame = await mobileDeck.boundingBox();
            assert.ok(frame.x >= -1 && frame.x + frame.width <= width + 1 && frame.y >= -1 && frame.y + frame.height <= 541, JSON.stringify(frame));
            const overflow = await mobileDeck.evaluate(el => el.scrollHeight - el.clientHeight);
            assert.ok(overflow > 40, 'Test must exercise a genuinely scrollable stack.');
            await mobileDeck.evaluate(el => { el.scrollTop = -el.scrollHeight; });
            assert.ok(await mobileDeck.evaluate(el => Math.abs(el.scrollTop) > 40), 'Older cards are reachable through the bounded scroller.');
            if (width === 390) await capture(mobile, 'toast-stack-mobile-390');
            await mobile.locator('#toast-audit-outside').tap();
            await mobileDeck.waitFor({ state: 'detached' });
            assert.equal(await mobile.locator(stack + '[data-toast-layer="peek"]').count(), 2);
            const noPerceptibleMotion = await toast.evaluate(el => getComputedStyle(el).transitionDuration
                .split(',').every(duration => Number.parseFloat(duration) * (duration.trim().endsWith('ms') ? 1 : 1000) <= 1));
            assert.equal(noPerceptibleMotion, true, 'Reduced motion may use an imperceptible duration for browser events.');
            await mobile.close();
        }
        console.log('Toast stack: visible peeks without indicators, pointer/touch/keyboard, bounded scrolling, timers and reduced motion passed');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
