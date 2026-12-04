const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { join } = require('node:path');
const en = process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system';
const id = process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system';
const out = process.env.DESIGN_SCREENSHOT_DIR;

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, permissions: ['clipboard-read', 'clipboard-write'] });
        await page.goto(en);
        assert.equal(await page.locator('h1').innerText(), 'Design system');
        assert.equal(await page.locator('[data-catalog-entry]').count(), 33);
        assert.equal(await page.locator('#catalog-index a').count(), 33);
        assert.equal(await page.locator('#example-email').evaluate(el => el.readOnly), true);
        await page.locator('#feedback-examples').scrollIntoViewIfNeeded();
        await page.locator('[data-ui-avatar-fallback]:visible').waitFor();
        assert.equal(await page.locator('img[data-ui-avatar-image]:visible').count(), 1);
        await page.locator('#catalog-index summary').first().click();
        await page.locator('#catalog-index a[href="#catalog-ui-button"]').click();
        const entry = page.locator('#catalog-ui-button');
        const snippet = entry.locator('[data-catalog-snippet]');
        await snippet.waitFor();
        assert.match(await snippet.innerText(), /<x-ui\.button/);
        await entry.getByRole('button', { name: 'Copy Blade' }).click();
        await page.waitForFunction(() => document.querySelector('#catalog-ui-button [role=status]').textContent === 'Blade copied.');
        assert.equal(await page.evaluate(() => navigator.clipboard.readText()), await snippet.innerText());
        if (out) await entry.screenshot({ path: join(out, 'catalog-button-contract.png'), animations: 'disabled' });

        await page.locator('#overlay-modal-fullscreen').click();
        const overlay = page.locator('dialog:modal');
        await overlay.waitFor();
        await overlay.locator('#overlay-workspace-name').fill('   ');
        await Promise.all([page.waitForURL(/overlay_size=fullscreen/), overlay.getByRole('button', { name: 'Save changes' }).click()]);
        await overlay.waitFor();
        const input = overlay.locator('#overlay-workspace-name');
        assert.equal(await input.getAttribute('aria-invalid'), 'true');
        assert.equal(await overlay.getAttribute('data-size'), 'fullscreen');
        assert.equal(await input.evaluate(el => el === document.activeElement), true);
        await overlay.locator('#overlay-workspace-name-error').waitFor();
        if (out) await overlay.screenshot({ path: join(out, 'catalog-modal-field-error.png'), animations: 'disabled' });
        await input.fill('Design Demo');
        await Promise.all([page.waitForURL(/#listing-preview$/), overlay.getByRole('button', { name: 'Save changes' }).click()]);
        await page.locator('#listing-preview [data-listing-toast]').waitFor();
        await page.locator('#toast-example-trigger').click();
        await page.locator('#toast-examples [data-listing-toast]').waitFor();
        await page.locator('#toast-examples [data-listing-dismiss]').click();
        assert.equal(await page.locator('#toast-example-trigger').evaluate(el => el === document.activeElement), true);

        const mobile = await browser.newPage({ viewport: { width: 320, height: 800 }, colorScheme: 'dark', isMobile: true, hasTouch: true });
        await mobile.goto(id);
        await mobile.locator('#example-date-time-picker-trigger').tap();
        const year = mobile.locator('dialog[open] [data-ui-date-year]');
        await year.waitFor();
        const fitting = (field = year) => field.evaluate(el => {
            const style = getComputedStyle(el);
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            ctx.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
            const option = el.selectedOptions[0].textContent.trim();
            const available = el.clientWidth - Number.parseFloat(style.paddingLeft) - Number.parseFloat(style.paddingRight);
            return { option, needed: ctx.measureText(option).width, available };
        });
        const month = mobile.locator('dialog[open] [data-ui-date-month-select]');
        const assertMonthFits = async () => {
            const fit = await fitting(month);
            assert.ok(fit.available >= fit.needed, JSON.stringify(fit));
        };
        let fit = await fitting();
        await assertMonthFits();
        assert.ok(/^[0-9]{4}$/.test(fit.option) && fit.available >= fit.needed, JSON.stringify(fit));
        if (out) await mobile.locator('dialog[open]').screenshot({ path: join(out, 'catalog-mobile-year.png'), animations: 'disabled' });
        await mobile.keyboard.press('Escape');
        await mobile.evaluate(() => document.documentElement.style.fontSize = '200%');
        await mobile.locator('#example-date-time-picker-trigger').tap();
        await year.waitFor();
        fit = await fitting();
        await assertMonthFits();
        assert.ok(fit.available >= fit.needed, JSON.stringify(fit));
        if (out) await mobile.locator('dialog[open]').screenshot({ path: join(out, 'catalog-mobile-year-200.png'), animations: 'disabled' });
        await mobile.keyboard.press('Escape');
        await mobile.locator('#catalog-index summary').first().tap();
        await mobile.locator('#catalog-index a[href="#catalog-ui-date-picker"]').tap();
        await mobile.locator('#catalog-ui-date-picker [data-catalog-snippet]').waitFor();
        assert.equal(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), true);

        const native = await browser.newPage({ javaScriptEnabled: false });
        await native.goto(en + '?sort=name');
        await native.locator('#example-date-time').fill('2026-11-06T17:45');
        await native.locator('#example-date-time-timezone').selectOption('Asia/Makassar');
        await native.locator('#example-time').fill('08:45');
        await Promise.all([native.waitForURL(/date_specimen=1/), native.getByRole('button', { name: 'Show submitted values' }).click()]);
        const payload = JSON.parse(await native.locator('#date-preview-payload code').innerText());
        assert.equal(payload.example_date_time, '2026-11-06T17:45');
        assert.equal(payload.example_date_time_zone, 'Asia/Makassar');
        assert.equal(payload.example_time, '08:45');
        assert.equal(new URL(native.url()).searchParams.get('sort'), 'name');
        await native.goto(en + '?overlay=modal&overlay_size=lg');
        await native.locator('#overlay-workspace-name').fill('   ');
        await Promise.all([native.waitForURL(/#overlay-example-title$/), native.locator('[data-listing-overlay]').getByRole('button', { name: 'Save changes' }).click()]);
        await native.locator('#overlay-workspace-name-error').waitFor();
        assert.equal(await native.locator('#overlay-workspace-name').isVisible(), true);
        console.log('Catalog: 33 indexed specs, Blade clipboard, error recovery, avatars, mobile year fits, GET payload and no-JS passed');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
