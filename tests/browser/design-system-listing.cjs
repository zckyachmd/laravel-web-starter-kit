const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { mkdirSync } = require('node:fs');
const { join } = require('node:path');

const out = process.env.DESIGN_SCREENSHOT_DIR;
if (out) mkdirSync(out, { recursive: true });
const root = process.env.DESIGN_LISTING_ORIGIN || 'http://127.0.0.1:8175';
const rootId = process.env.DESIGN_LISTING_ID_ORIGIN || 'http://127.0.0.1:8176';
const path = '/__dev/design-system/listings';

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
        await page.goto(root + path);
        await page.locator('#listing-results').waitFor();
        const bulk = page.getByRole('button', { name: 'Archive selected' });
        const firstRowChoice = page.getByRole('checkbox', { name: 'Select Design Ops', exact: true });
        await page.waitForFunction(() => document.querySelector('#listing-bulk-form button').disabled);
        await firstRowChoice.check();
        assert.equal(await bulk.isEnabled(), true);
        await firstRowChoice.uncheck();
        assert.equal(await bulk.isDisabled(), true);
        if (out) await page.screenshot({ path: join(out, 'listing-desktop.png'), animations: 'disabled' });
        if (out) await page.locator('[data-listing-surface]').screenshot({ path: join(out, 'listing-table-toolbar-desktop.png'), animations: 'disabled' });
        const help = page.getByRole('button', { name: 'Search help' });
        const tip = page.getByRole('tooltip');
        await help.focus();
        await tip.waitFor();
        assert.equal(await help.getAttribute('aria-describedby'), await tip.getAttribute('id'));
        await tip.hover();
        await tip.waitFor();
        await page.keyboard.press('Escape');
        await tip.waitFor({ state: 'hidden' });
        assert.equal(await help.evaluate((el) => document.activeElement === el), true);
        assert.equal(await page.getByText('1–5 of 12 rows', { exact: true }).isVisible(), true);
        const size = page.locator('#listing-per-page-combobox');
        await size.press('End');
        await size.press('Enter');
        await Promise.all([page.waitForURL(/per_page=10/), page.getByRole('button', { name: 'Apply page size' }).click()]);
        assert.equal(await page.getByText('1–10 of 12 rows', { exact: true }).isVisible(), true);
        await page.locator('#listing-q').fill('Design Ops');
        await Promise.all([page.waitForURL(/q=Design\+Ops/), page.getByRole('button', { name: 'Apply filters' }).click()]);
        assert.equal(await page.locator('tbody tr').count(), 1);
        assert.equal(await page.locator('tbody th').innerText(), 'Design Ops');
        const filteredSize = page.locator('#listing-per-page-combobox');
        await filteredSize.press('Home');
        await filteredSize.press('Enter');
        await Promise.all([page.waitForURL(/per_page=5/), page.getByRole('button', { name: 'Apply page size' }).click()]);
        assert.equal(new URL(page.url()).searchParams.get('q'), 'Design Ops');
        assert.equal(new URL(page.url()).searchParams.has('page'), false);
        assert.equal(await page.getByText('Row 1 of 1', { exact: true }).isVisible(), true);
        await page.locator('[data-listing-menu] > summary[aria-label="Actions for Design Ops"]').click();

        await page.getByRole('link', { name: 'Details' }).click();
        const drawer = page.locator('dialog[data-variant="drawer"]');
        await drawer.waitFor();
        assert.equal(await drawer.evaluate((el) => el.matches(':modal')), true);
        assert.equal(await page.getByRole('link', { name: 'Close', exact: true }).evaluate((el) => document.activeElement === el), true);
        await page.keyboard.press('Escape');
        await page.waitForURL(/#listing-actions-1$/);
        await page.waitForFunction(() => document.activeElement?.id === 'listing-actions-1');

        await page.getByRole('link', { name: 'Edit', exact: true }).click();
        await page.locator('#edit-name').fill('Design Ops revised');
        await page.getByRole('button', { name: 'Save changes' }).click();
        await page.getByRole('status').getByText('Workspace updated in this preview session.').waitFor();
        await page.getByRole('button', { name: 'Dismiss notification' }).click();
        assert.equal(await page.locator('[data-listing-toast]').isVisible(), false);
        assert.equal(await page.locator('#listing-results').evaluate((el) => document.activeElement === el), true);
        await page.locator('[data-listing-menu] > summary[aria-label="Actions for Design Ops revised"]').click();

        await page.getByRole('link', { name: 'Delete', exact: true }).click();
        const confirmation = page.getByRole('alertdialog');
        await confirmation.waitFor();
        if (out) await page.screenshot({ path: join(out, 'listing-confirm.png'), animations: 'disabled' });
        assert.equal(await confirmation.getByRole('link', { name: 'Cancel' }).evaluate((el) => document.activeElement === el), true);
        await page.keyboard.press('Shift+Tab');
        assert.equal(await confirmation.getByRole('button', { name: 'Delete', exact: true }).evaluate((el) => document.activeElement === el), true);
        await page.keyboard.press('Tab');
        assert.equal(await confirmation.getByRole('link', { name: 'Cancel' }).evaluate((el) => document.activeElement === el), true);
        await confirmation.getByRole('button', { name: 'Delete', exact: true }).click();
        await page.getByRole('heading', { name: 'No matching workspaces' }).waitFor();
        await page.getByRole('status').getByText('Workspace removed from this preview session.').waitFor();
        await page.close();

        const mobile = await browser.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, colorScheme: 'dark' });
        await mobile.goto(rootId + path + '?per_page=10');
        await mobile.locator('#listing-results').waitFor();
        assert.equal(await mobile.locator('html').getAttribute('lang'), 'id');
        assert.equal(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), true);
        const table = mobile.getByRole('region', { name: 'Tabel hasil ruang kerja', exact: true });
        assert.equal(await table.getAttribute('tabindex'), '0');
        if (out) await mobile.screenshot({ path: join(out, 'listing-mobile-id.png'), fullPage: true, animations: 'disabled' });
        if (out) await mobile.locator('[data-listing-surface]').screenshot({ path: join(out, 'listing-table-toolbar-mobile.png'), animations: 'disabled' });
        await mobile.getByText('Tanggal dan urutan', { exact: true }).tap();
        const mobileSort = mobile.locator('#listing-sort-combobox');
        await mobileSort.press('End');
        await mobileSort.press('Enter');
        await Promise.all([mobile.waitForURL(/sort=updated/), mobile.getByRole('button', { name: 'Terapkan filter' }).tap()]);
        assert.equal(await mobile.locator('#listing-sort').inputValue(), 'updated');
        await mobile.locator('[data-listing-menu] > summary[aria-label="Aksi untuk Mobile Navigation and Accessibility Review"]').tap();
        assert.equal(await mobile.getByText('Hanya baca', { exact: true }).isVisible(), true);
        await mobile.close();

        const noJS = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 820 } });
        await noJS.goto(root + path + '?mode=confirm&row=1');
        const inline = noJS.locator('[data-listing-overlay]');
        assert.equal(await inline.isVisible(), true);
        assert.equal(await noJS.locator('dialog').count(), 0);
        await inline.getByRole('button', { name: 'Delete', exact: true }).click();
        await noJS.getByText('Workspace removed from this preview session.').waitFor();
        console.log('Listing: GET toolbar, pagination range/page size, tooltip focus/Escape, edit/confirm, drawer, mobile, no-JS passed');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
