const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const base = process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system';
const sample = '[data-button-variants] .ui-button--primary';
const state = (button) => button.evaluate((el) => {
    const { x, y, width, height } = el.getBoundingClientRect();
    const css = getComputedStyle(el);
    return { box: [x, y, width, height], transform: css.transform, shadow: css.boxShadow,
        outline: css.outlineStyle, borderStyle: css.borderTopStyle, duration: css.transitionDuration,
        active: el.matches(':active'), focus: el.matches(':focus-visible') };
});
const assertStationary = (before, down) => {
    assert.equal(down.active, true);
    assert.deepEqual(down.box, before.box, 'Press must not change button geometry.');
    assert.equal(down.transform, 'none');
};
async function load(browser, options) {
    const page = await browser.newPage(options);
    // Keep geometry assertions independent from the optional font provider.
    await page.route('https://fonts.googleapis.com/**', (route) => route.abort());
    await page.goto(base);
    const button = page.locator(sample).first();
    await button.scrollIntoViewIfNeeded();
    await button.evaluate((el) => {
        el.dataset.reviewClicks = '0';
        el.addEventListener('click', () => { el.dataset.reviewClicks = String(Number(el.dataset.reviewClicks) + 1); });
    });
    return { page, button };
}
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const scheme of ['light', 'dark']) {
            const { page, button } = await load(browser, { viewport: { width: 1440, height: 900 }, colorScheme: scheme });
            try {
                const box = await button.boundingBox();
                // Press near the upper edge: a moving target can break a real click here.
                await page.mouse.move(box.x + box.width / 2, box.y + 0.5);
                const before = await state(button);
                await page.mouse.down();
                const down = await state(button);
                assertStationary(before, down);
                assert.notEqual(down.shadow, before.shadow);
                assert.match(down.duration, /^0s(?:, 0s)*$/);
                await page.mouse.up();
                assert.equal(await button.getAttribute('data-review-clicks'), '1');
                assert.equal((await state(button)).shadow, before.shadow);
                console.log(scheme + ': pointer press/release stationary and one click delivered');
            } finally { await page.close(); }
        }

        for (const forcedColors of ['none', 'active']) {
            const { page, button } = await load(browser, { viewport: { width: 390, height: 820 },
                colorScheme: 'dark', reducedMotion: 'reduce', forcedColors });
            try {
                await button.focus();
                const before = await state(button);
                assert.equal(before.focus, true);
                if (forcedColors === 'active') assert.equal(before.outline, 'solid');
                await page.keyboard.down('Space');
                const down = await state(button);
                assertStationary(before, down);
                assert.equal(down.focus, true);
                if (forcedColors === 'active') {
                    assert.equal(down.outline, 'solid');
                    assert.equal(down.borderStyle, 'dashed');
                    assert.notEqual(down.borderStyle, before.borderStyle);
                } else {
                    assert.notEqual(down.shadow, before.shadow);
                }
                await page.keyboard.up('Space');
                assert.equal(await button.getAttribute('data-review-clicks'), '1');
                console.log(forcedColors + ': reduced-motion keyboard press and visible focus passed');
            } finally { await page.close(); }
        }

        const { page, button } = await load(browser, { viewport: { width: 390, height: 820 },
            isMobile: true, hasTouch: true });
        try {
            const before = await state(button);
            await page.waitForFunction(() => document.documentElement.hasAttribute('data-ui-button-press'));
            const highlight = await button.evaluate((el) => getComputedStyle(el).webkitTapHighlightColor);
            assert.ok(highlight === 'rgba(0, 0, 0, 0)' || highlight === 'transparent');
            await button.evaluate((el) => {
                el.addEventListener('touchstart', () => {
                    const { x, y, width, height } = el.getBoundingClientRect();
                    el.dataset.touchBox = JSON.stringify([x, y, width, height]);
                    const css = getComputedStyle(el);
                    el.dataset.touchCue = JSON.stringify([el.hasAttribute('data-ui-pressed'), css.borderTopLeftRadius, css.boxShadow]);
                }, { once: true, passive: true });
            });
            await button.tap();
            assert.deepEqual(JSON.parse(await button.getAttribute('data-touch-box')), before.box);
            assert.deepEqual((await state(button)).box, before.box);
            assert.equal(await button.getAttribute('data-review-clicks'), '1');
            const [pressed, radius, shadow] = JSON.parse(await button.getAttribute('data-touch-cue'));
            assert.equal(pressed, true);
            assert.ok(parseFloat(radius) > 0);
            assert.notEqual(shadow, before.shadow);
            assert.equal(await button.getAttribute('data-ui-pressed'), null);
            console.log('390px: emulated tap uses rounded cue, stable geometry, one click, then clears');
        } finally { await page.close(); }
    } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });
