const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const url = process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system';

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const [javaScriptEnabled, width] of [[true, 320], [true, 390], [false, 320]]) {
            const page = await browser.newPage({ javaScriptEnabled, viewport: { width, height: 820 } });
            try {
                await page.route('https://fonts.googleapis.com/**', (route) => route.abort());
                await page.goto(url);
                const file = page.locator('#example-file');
                const password = page.locator('#example-password');
                const eye = page.locator('[data-ui-password-toggle]');
                assert.equal(await file.getAttribute('type'), 'file');
                assert.equal(await file.getAttribute('accept'), '.pdf,.png');
                await file.setInputFiles({ name: 'contoh-dokumen-pengaturan-ruang-kerja-yang-panjang.pdf', mimeType: 'application/pdf', buffer: Buffer.from('test fixture only') });
                assert.equal(await file.evaluate((el) => el.files.length), 1);
                assert.equal(await password.getAttribute('type'), 'password');
                assert.equal(await password.getAttribute('autocomplete'), 'new-password');
                await password.fill('sample only');
                if (javaScriptEnabled) {
                    await eye.waitFor({ state: 'visible' });
                    assert.equal(await eye.getAttribute('aria-controls'), 'example-password');
                    assert.equal(await eye.getAttribute('type'), 'button');
                    assert.equal(await eye.getAttribute('tabindex'), null);
                    assert.equal(await password.getAttribute('aria-keyshortcuts'), 'F2');
                    assert.ok((await password.getAttribute('aria-describedby')).includes('example-password-shortcut'));
                    const box = await eye.boundingBox();
                    const inputBox = await password.boundingBox();
                    assert.ok(box?.width >= 44 && box.height >= 44);
                    assert.ok(box.x >= inputBox.x + inputBox.width, 'The icon must not overlap the native input.');
                    const unifiedSurface = async () => {
                        await page.waitForFunction(() => {
                            const group = document.querySelector('[data-ui-password]');
                            const field = group.querySelector('[data-ui-password-control]');
                            const toggle = group.querySelector('[data-ui-password-toggle]');
                            const probe = document.createElement('span');
                            probe.hidden = true;
                            probe.style.color = 'var(--muted)';
                            group.append(probe);
                            const expected = getComputedStyle(probe).color;
                            probe.remove();
                            const transparent = 'rgba(0, 0, 0, 0)';
                            return getComputedStyle(group).backgroundColor === expected
                                && getComputedStyle(field).backgroundColor === transparent
                                && getComputedStyle(toggle).backgroundColor === transparent;
                        });
                    };
                    await password.hover();
                    await unifiedSurface();
                    await eye.hover();
                    await unifiedSurface();

                    // Tab from the preceding file control without any pointer over the password.
                    await page.mouse.move(2, 2);
                    await file.focus();
                    await page.keyboard.press('Tab');
                    assert.equal(await password.evaluate((el) => document.activeElement === el && el.matches(':focus-visible')), true);
                    await unifiedSurface();
                    await password.press('F2');
                    assert.equal(await password.getAttribute('type'), 'text');
                    assert.equal(await eye.getAttribute('aria-pressed'), 'true');
                    assert.equal(await password.inputValue(), 'sample only');
                    assert.equal(await password.evaluate((el) => document.activeElement === el), true);
                    assert.equal(await eye.locator('[data-ui-password-eye]').getAttribute('hidden'), '');
                    await page.keyboard.press('F2');
                    assert.equal(await password.getAttribute('type'), 'password');
                    assert.equal(await eye.getAttribute('aria-pressed'), 'false');
                    assert.equal(await password.inputValue(), 'sample only');
                    await password.evaluate((el) => el.setSelectionRange(2, 5, 'forward'));
                    await page.keyboard.press('Tab');
                    assert.equal(await eye.evaluate((el) => document.activeElement === el && el.matches(':focus-visible')), true);
                    assert.equal(await eye.evaluate((el) => getComputedStyle(el).outlineWidth), '2px');

                    await page.keyboard.press('Enter');
                    assert.equal(await password.getAttribute('type'), 'text');
                    assert.equal(await eye.getAttribute('aria-pressed'), 'true');
                    assert.equal(await password.inputValue(), 'sample only');
                    assert.deepEqual(await password.evaluate((el) => [el.selectionStart, el.selectionEnd]), [2, 5]);
                    assert.equal(await eye.evaluate((el) => document.activeElement === el), true);

                    await page.keyboard.press('Space');
                    assert.equal(await password.getAttribute('type'), 'password');
                    assert.equal(await eye.getAttribute('aria-pressed'), 'false');
                    assert.equal(await password.inputValue(), 'sample only');
                    await page.keyboard.press('Shift+Tab');
                    assert.equal(await password.evaluate((el) => document.activeElement === el), true);
                    await eye.scrollIntoViewIfNeeded();
                    const target = await eye.boundingBox();
                    await page.mouse.move(target.x + target.width / 2, target.y + target.height / 2);
                    const chrome = () => eye.evaluate((el) => {
                        const css = getComputedStyle(el);
                        return [css.borderTopWidth, css.backgroundColor, css.boxShadow];
                    });
                    assert.deepEqual(await chrome(), ['0px', 'rgba(0, 0, 0, 0)', 'none']);
                    await page.mouse.down();
                    assert.deepEqual(await chrome(), ['0px', 'rgba(0, 0, 0, 0)', 'none']);
                    await page.mouse.up();
                    await page.waitForFunction(() => document.querySelector('[data-ui-password-toggle]').getAttribute('aria-pressed') === 'true', null, { timeout: 1500 });
                    await password.evaluate((el) => { el.disabled = true; });
                    await eye.waitFor({ state: 'visible' });
                    assert.equal(await eye.isDisabled(), true);
                    assert.equal(await password.getAttribute('type'), 'password');
                    assert.equal(await eye.getAttribute('aria-pressed'), 'false');
                } else {
                    assert.equal(await eye.isVisible(), false);
                    await file.focus();
                    await page.keyboard.press('Tab');
                    assert.equal(await password.evaluate((el) => document.activeElement === el), true);
                    assert.equal(await password.getAttribute('type'), 'password');
                }
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                console.log(width + 'px, JS ' + javaScriptEnabled + ': native file and masked password passed');
            } finally { await page.close(); }
        }
        const contrast = await browser.newPage({ forcedColors: 'active', viewport: { width: 320, height: 820 } });
        try {
            await contrast.route('https://fonts.googleapis.com/**', (route) => route.abort());
            await contrast.goto(url);
            const password = contrast.locator('#example-password');
            const eye = contrast.locator('[data-ui-password-toggle]');
            await eye.waitFor({ state: 'visible' });
            await password.focus();
            await contrast.keyboard.press('Tab');
            assert.equal(await eye.evaluate((el) => document.activeElement === el && el.matches(':focus-visible') && getComputedStyle(el).outlineStyle !== 'none'), true);
            await contrast.keyboard.press('Space');
            assert.equal(await password.getAttribute('type'), 'text');
            assert.equal(await eye.getAttribute('aria-pressed'), 'true');
        } finally { await contrast.close(); }
    } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });
