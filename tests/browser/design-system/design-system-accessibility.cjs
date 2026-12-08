const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const cases = [
    ['en', 320, 'light', 'Workspace type', 'Public-facing application', 'Email address'],
    ['id', 320, 'dark', 'Jenis ruang kerja', 'Aplikasi untuk pengguna publik', 'Alamat email'],
    ['id', 390, 'light', 'Jenis ruang kerja', 'Aplikasi untuk pengguna publik', 'Alamat email'],
    ['en', 390, 'dark', 'Workspace type', 'Public-facing application', 'Email address'],
];

async function referenceText(locator, attribute) {
    return locator.evaluate((element, name) => (element.getAttribute(name) ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .map((id) => {
            const node = document.getElementById(id);
            if (!node || !node.getClientRects().length) throw new Error('Broken visible reference: ' + id);
            return node.textContent.trim();
        }), attribute);
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const [locale, width, scheme, label, publicLabel, emailLabel] of cases) {
            const page = await browser.newPage({
                viewport: { width, height: 820 }, isMobile: true, hasTouch: true,
                colorScheme: scheme, reducedMotion: 'reduce',
            });
            try {
                const url = locale === 'id'
                    ? process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system'
                    : process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system';
                await page.addInitScript(() => {
                    localStorage.setItem('starter-kit:palette', 'sand');
                    localStorage.setItem('starter-kit:density', 'compact');
                });
                await page.goto(url);
                const select = page.locator('#example-category');
                const trigger = page.locator('#example-category-combobox');
                const list = page.locator('#example-category-listbox');
                const apply = page.locator('button[form="example-category-form"][type="submit"]');
                const reset = page.locator('button[form="example-category-form"][type="reset"]');
                await trigger.waitFor();
                assert.equal(await page.locator('html').getAttribute('lang'), locale);
                assert.equal(await page.locator('html').getAttribute('data-palette'), 'sand');
                assert.equal(await page.evaluate(() => navigator.maxTouchPoints > 0), true);
                for (const element of [trigger, apply, reset]) {
                    const box = await element.boundingBox();
                    assert.ok(box?.width >= 44 && box.height >= 44, JSON.stringify(box));
                }

                const workspaceAX = await trigger.ariaSnapshot();
                assert.match(workspaceAX, /combobox/);
                assert.ok(workspaceAX.includes(label), workspaceAX);
                assert.equal(await trigger.getAttribute('aria-required'), 'true');
                assert.equal(await trigger.getAttribute('aria-expanded'), 'false');
                assert.equal((await referenceText(trigger, 'aria-describedby')).length, 1);

                const email = page.locator('#example-email');
                assert.equal(await email.getAttribute('aria-invalid'), 'true');
                assert.ok((await email.ariaSnapshot()).includes(emailLabel));
                assert.equal((await referenceText(email, 'aria-describedby')).length, 1);

                // Touch input is emulated. Validate actual hit targets and DOM/AX transitions.
                await apply.tap();
                await page.waitForFunction(() => document.querySelector('#example-category-combobox').getAttribute('aria-invalid') === 'true');
                assert.equal(await trigger.evaluate((el) => document.activeElement === el), true);
                assert.equal((await referenceText(trigger, 'aria-describedby')).length, 2);
                const associatedAlert = await trigger.evaluate((el) => [...el.getAttribute('aria-describedby').split(' ')]
                    .some((id) => document.getElementById(id)?.getAttribute('role') === 'alert'));
                assert.ok(associatedAlert, 'Required-field feedback is exposed to the accessibility tree.');

                await trigger.tap();
                const target = list.getByRole('option', { name: publicLabel });
                await target.waitFor();
                const listAX = await list.ariaSnapshot();
                assert.match(listAX, /listbox/);
                assert.ok(listAX.includes(label) && listAX.includes(publicLabel), listAX);
                assert.equal(await list.getByRole('option', { disabled: true }).count(), 1);
                await target.tap();
                assert.equal(await select.inputValue(), 'two');
                assert.equal(await trigger.getAttribute('aria-expanded'), 'false');
                assert.notEqual(await trigger.getAttribute('aria-invalid'), 'true');
                assert.equal((await referenceText(trigger, 'aria-describedby')).length, 1);
                assert.ok((await trigger.ariaSnapshot()).includes(publicLabel));
                await reset.tap();
                assert.equal(await select.inputValue(), '');
                await trigger.tap();
                await target.tap();
                await Promise.all([page.waitForURL('**?category=two'), apply.tap()]);
                await page.locator('#example-category-result').waitFor();
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                console.log(locale, width, scheme, 'touch emulation and accessibility tree passed');
            } finally {
                await page.close();
            }
        }
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
