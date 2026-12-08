const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const url = process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system';
const idUrl = process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system';
const id = '#example-searchable-team';

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const desktop = await browser.newPage({ viewport: { width: 1440, height: 900 } });
        await desktop.goto(url);
        const select = desktop.locator(id);
        const combo = desktop.getByRole('combobox', { name: 'Team', exact: true });
        await combo.scrollIntoViewIfNeeded();
        await combo.fill('cafe ops');
        const list = desktop.getByRole('listbox', { name: 'Team', exact: true });
        assert.equal(await list.getByRole('option').count(), 1);
        await combo.press('Enter');
        assert.equal(await select.inputValue(), 'cafe');
        assert.equal(await combo.inputValue(), 'Café Ops');
        await combo.fill('nothing matches');
        assert.equal(await desktop.locator('[data-ui-select-empty]:visible').innerText(), 'No matching options.');
        assert.equal(await list.getByRole('option').count(), 0);
        assert.equal(await combo.getAttribute('aria-activedescendant'), null);
        await combo.press('Escape');
        assert.equal(await combo.inputValue(), 'Café Ops');
        await combo.fill('Field');
        await combo.press('Tab');
        assert.equal(await select.inputValue(), 'cafe');
        assert.equal(await combo.inputValue(), 'Café Ops');
        await combo.fill('Archived');
        assert.equal(await list.getByRole('option', { name: 'Archived Workspaces' }).getAttribute('aria-disabled'), 'true');
        await combo.press('Enter');
        assert.equal(await select.inputValue(), 'cafe');
        await combo.fill('All');
        await combo.press('Enter');
        assert.equal(await select.inputValue(), '');

        const mobile = await browser.newPage({ viewport: { width: 320, height: 780 }, hasTouch: true, isMobile: true });
        await mobile.goto(idUrl);
        const mobileCombo = mobile.getByRole('combobox', { name: 'Tim', exact: true });
        await mobileCombo.scrollIntoViewIfNeeded();
        await mobileCombo.fill('missing');
        assert.equal(await mobile.locator('[data-ui-select-empty]:visible').innerText(), 'Tidak ada pilihan yang cocok.');
        await mobileCombo.fill('Design');
        await mobile.getByRole('option', { name: 'Design Ops' }).tap();
        assert.equal(await mobile.locator(id).inputValue(), 'design');
        assert.equal(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), true);

        const native = await browser.newPage({ javaScriptEnabled: false });
        await native.goto(url);
        await native.locator(id).selectOption('field');
        await Promise.all([native.waitForURL(/team=field/), native.getByRole('button', { name: 'Apply team', exact: true }).click()]);
        console.log('Searchable select: keyboard, filtering, clear choice, no match, disabled option, touch, native submission passed.');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
