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
                    assert.equal(await eye.getAttribute('aria-pressed'), 'false');
                    const box = await eye.boundingBox();
                    assert.ok(box?.width >= 44 && box.height >= 44);
                    await eye.press('Space');
                    assert.equal(await password.getAttribute('type'), 'text');
                    assert.equal(await eye.getAttribute('aria-pressed'), 'true');
                    assert.equal(await password.inputValue(), 'sample only');
                    assert.equal(await eye.evaluate((el) => document.activeElement === el), true);
                    assert.equal(await eye.locator('[data-ui-password-eye]').getAttribute('hidden'), '');
                    await eye.press('Enter');
                    assert.equal(await password.getAttribute('type'), 'password');
                    assert.equal(await eye.getAttribute('aria-pressed'), 'false');
                    assert.equal(await password.inputValue(), 'sample only');
                } else {
                    assert.equal(await eye.isVisible(), false);
                }
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                console.log(width + 'px, JS ' + javaScriptEnabled + ': native file and masked password passed');
            } finally { await page.close(); }
        }
    } finally { await browser.close(); }
})().catch((error) => { console.error(error); process.exitCode = 1; });
