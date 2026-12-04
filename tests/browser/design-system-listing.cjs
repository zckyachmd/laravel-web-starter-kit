const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { mkdirSync } = require('node:fs');
const { join } = require('node:path');

const out = process.env.DESIGN_SCREENSHOT_DIR;
if (out) mkdirSync(out, { recursive: true });
const root = process.env.DESIGN_LISTING_ORIGIN || 'http://127.0.0.1:8175';
const rootId = process.env.DESIGN_LISTING_ID_ORIGIN || 'http://127.0.0.1:8176';
const path = '/__dev/design-system';

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
        await page.goto(root + path);
        await page.locator('#listing-results').waitFor();
        const columnWidths = (target) => target.locator('.ds-table thead th').evaluateAll(
            (cells) => cells.map((cell) => Math.round(cell.getBoundingClientRect().width)),
        );
        const initialWidths = await columnWidths(page);
        assert.equal(await page.locator('#example-date').inputValue(), '2026-11-04');
        assert.equal(await page.locator('#example-date-time').inputValue(), '2026-11-04T09:30');
        assert.equal(await page.locator('#listing-from-end').getAttribute('name'), 'to');
        assert.equal(await page.locator('#workspace-heading').isVisible(), true);
        assert.equal(await page.locator('.ds-table-toolbar__footer #listing-bulk-form').count(), 1);
        assert.equal(await page.locator('.ds-pagination #listing-bulk-form').count(), 0);
        assert.equal(await page.locator('.ds-pagination__meta > :first-child [data-table-page-size]').count(), 1);
        assert.equal(await page.locator('.ds-search-label').evaluateAll(rows => rows.every(row => {
            const label = row.querySelector('label').getBoundingClientRect();
            const icon = row.querySelector('svg').getBoundingClientRect();
            return Math.abs(icon.top + icon.height / 2 - (label.top + label.height / 2)) <= 2;
        })), true);
        const iconExamples = page.locator('#button-icon-examples');
        assert.equal(await iconExamples.getByRole('button', { name: 'Add workspace' }).locator('.ui-button__icon').count(), 1);
        assert.equal(await iconExamples.getByRole('button', { name: 'View example' }).locator('.ui-button__icon').count(), 1);
        assert.equal(await page.locator('.ds-toolbar-reset').count(), 0);
        const header = page.locator('.ds-column-filter').first();
        await header.locator('summary').click();
        const columnSearch = header.getByRole('combobox', { name: 'Filter Name' });
        assert.equal(await columnSearch.inputValue(), '');
        assert.equal(await header.locator('summary').evaluate(el => el === document.activeElement), true);
        assert.equal(await header.locator('.ds-column-filter__actions a').count(), 1);
        await columnSearch.fill('Training');
        await header.getByRole('option', { name: 'Training' }).waitFor();
        assert.equal(await header.getByRole('option').count(), 1);
        assert.deepEqual(await columnWidths(page), initialWidths);
        await page.keyboard.press('Escape');
        await page.keyboard.press('Escape');
        await columnSearch.waitFor({ state: 'hidden' });

        const cards = page.locator('[aria-labelledby="card-examples-heading"]');
        const collapsible = cards.locator('details');
        await collapsible.locator('summary').press('Enter');
        assert.equal(await collapsible.getByText('Design Ops').isVisible(), true);
        await collapsible.locator('summary').press('Enter');
        assert.equal(await collapsible.getByText('Design Ops').isVisible(), false);

        const previewUrl = page.url();
        await page.locator('#overlay-modal-fullscreen').click();
        const fullscreen = page.getByRole('dialog', { name: 'Edit workspace name' });
        await fullscreen.waitFor();
        assert.equal(page.url(), previewUrl);
        await fullscreen.getByRole('button', { name: 'Close' }).click();
        await fullscreen.waitFor({ state: 'hidden' });
        assert.equal(page.url(), previewUrl);

        const all = page.getByRole('checkbox', { name: 'Select all available rows on this page' });
        await all.waitFor();
        const bulk = page.getByRole('button', { name: 'Archive selected' });
        assert.equal(await page.getByText('Select manageable rows to archive.', { exact: true }).count(), 0);
        const firstRowChoice = page.getByRole('checkbox', { name: 'Select Design Ops', exact: true });
        await page.waitForFunction(() => document.querySelector('#listing-bulk-form button').disabled);
        await firstRowChoice.check();
        assert.equal(await bulk.isEnabled(), true);
        assert.equal(await all.evaluate(el => el.indeterminate), true);
        await all.press('Space');
        assert.equal(await all.isChecked(), true);
        assert.equal(await page.locator('[data-table-row-choice]:checked').count(), 5);
        if (out) await page.locator('[data-listing-surface]').screenshot({ path: join(out, 'listing-table-selection-desktop.png'), animations: 'disabled' });
        await all.uncheck();
        assert.equal(await page.locator('[data-table-row-choice]:checked').count(), 0);
        await firstRowChoice.uncheck();
        assert.equal(await bulk.isDisabled(), true);
        if (out) await page.screenshot({ path: join(out, 'listing-desktop.png'), animations: 'disabled' });
        if (out) await page.locator('[data-listing-surface]').screenshot({ path: join(out, 'listing-table-toolbar-desktop.png'), animations: 'disabled' });
        const sorted = page.locator('.ds-table th[aria-sort]');
        assert.equal(await sorted.count(), 1);
        const action = page.locator('[data-listing-menu] > summary[aria-label="Actions for Design Ops"]');
        const heightBefore = await page.locator('.ds-table-region').evaluate(el => el.offsetHeight);
        await action.focus();
        await action.press('Enter');
        const panel = page.locator('.ds-action-menu__items:popover-open');
        await panel.waitFor();
        assert.equal(await page.locator('.ds-table-region').evaluate(el => el.offsetHeight), heightBefore);
        if (out) await page.locator('[data-listing-surface]').screenshot({ path: join(out, 'listing-table-actions-desktop.png'), animations: 'disabled' });
        await page.keyboard.press('Tab');
        assert.equal(await panel.getByRole('link', { name: 'Edit' }).evaluate(el => el === document.activeElement), true);
        await page.keyboard.press('Escape');
        await panel.waitFor({ state: 'hidden' });
        assert.equal(await action.evaluate(el => el === document.activeElement), true);
        await header.locator('summary').click();
        const nameSort = header.getByRole('link', { name: 'Descending' });
        await Promise.all([page.waitForURL(/dir=desc/), nameSort.click()]);
        assert.equal(await page.locator('.ds-table th[aria-sort]').getAttribute('aria-sort'), 'descending');
        assert.deepEqual(await columnWidths(page), initialWidths);
        await page.goto(root + path + '?page=2');
        assert.equal(await page.locator('[data-table-row-choice]:checked').count(), 0);
        const pageTwoAll = page.locator('[data-table-select-all]');
        await pageTwoAll.check();
        assert.equal(await page.locator('[data-table-row-choice]:checked').count(), 4);
        assert.equal(await page.getByRole('checkbox', { name: 'Select Mobile Navigation and Accessibility Review' }).isDisabled(), true);
        await page.goto(root + path);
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
        assert.equal(await page.getByRole('button', { name: 'Apply page size' }).isVisible(), false);
        await size.press('End');
        await size.press('Escape');
        assert.equal(new URL(page.url()).searchParams.has('per_page'), false);
        await size.press('End');
        await Promise.all([page.waitForURL(/per_page=10/), size.press('Enter')]);
        assert.equal(await page.getByText('1–10 of 12 rows', { exact: true }).isVisible(), true);
        await page.locator('#listing-q').fill('Design Ops');
        // The dedicated calendar browser suite selects both endpoints through the real UI.
        for (const [id, value] of [['listing-from', '2026-11-01'], ['listing-from-end', '2026-11-12']]) {
            await page.locator('#' + id).evaluate((el, date) => {
                el.value = date;
                el.dispatchEvent(new Event('input', { bubbles: true }));
            }, value);
        }
        const filterStatus = page.locator('#listing-status-combobox');
        await filterStatus.fill('Active');
        await page.getByRole('option', { name: 'Active', exact: true }).click();
        await Promise.all([page.waitForURL(/q=Design\+Ops/), page.locator('#listing-q').press('Enter')]);
        assert.equal(new URL(page.url()).searchParams.get('status'), 'active');
        assert.equal(new URL(page.url()).searchParams.get('from'), '2026-11-01');
        assert.equal(new URL(page.url()).searchParams.get('to'), '2026-11-12');
        const sharedUrl = page.url();
        await page.goto(sharedUrl);
        assert.equal(await page.locator('#listing-q').inputValue(), 'Design Ops');
        assert.equal(await page.locator('#listing-status').inputValue(), 'active');
        const iconSize = (target) => target.locator('.ui-button__icon').evaluate(el => el.getBoundingClientRect().width);
        const clear = page.locator('.ds-toolbar-reset');
        assert.equal(await iconSize(clear), await iconSize(page.getByRole('button', { name: 'Apply filters' })));
        assert.deepEqual(await columnWidths(page), initialWidths);
        await page.getByRole('link', { name: 'Clear filters', exact: true }).click();
        assert.equal(new URL(page.url()).pathname, path);
        assert.equal(new URL(page.url()).hash, '#listing-preview');
        assert.equal(new URL(page.url()).searchParams.has('q'), false);
        assert.equal(new URL(page.url()).searchParams.has('status'), false);
        assert.equal(new URL(page.url()).searchParams.get('per_page'), '10');
        assert.equal(await page.locator('.ds-toolbar-reset').count(), 0);
        await page.goto(sharedUrl);
        assert.equal(await page.locator('tbody tr:not([data-table-details-row])').count(), 1);
        assert.equal(await page.locator('tbody th').innerText(), 'Design Ops');
        const filteredSize = page.locator('#listing-per-page-combobox');
        await filteredSize.press('Home');
        await Promise.all([page.waitForURL(/per_page=5/), filteredSize.press('Enter')]);
        assert.equal(new URL(page.url()).searchParams.get('q'), 'Design Ops');
        assert.equal(new URL(page.url()).searchParams.has('page'), false);
        assert.equal(await page.getByText('Row 1 of 1', { exact: true }).isVisible(), true);
        const details = page.getByRole('button', { name: 'Details for Design Ops', exact: true });
        const detailRow = page.locator('#listing-detail-row-1');
        const detailUrl = page.url();
        await details.press('Space');
        await detailRow.waitFor();
        assert.equal(await details.getAttribute('aria-expanded'), 'true');
        assert.equal(await detailRow.evaluate(el => el.previousElementSibling.id), 'listing-row-1');
        assert.equal(await page.locator('dialog[open]').count(), 0);
        assert.equal(page.url(), detailUrl);
        assert.deepEqual(await columnWidths(page), initialWidths);
        if (out) await page.locator('[data-listing-surface]').screenshot({ path: join(out, 'listing-inline-details.png'), animations: 'disabled' });
        await details.press('Escape');
        assert.equal(await details.getAttribute('aria-expanded'), 'false');
        assert.equal(await detailRow.isVisible(), false);
        assert.equal(await details.evaluate(el => el === document.activeElement), true);
        await page.emulateMedia({ reducedMotion: 'no-preference' });
        await details.evaluate(el => { el.click(); el.click(); el.click(); });
        assert.equal(await details.getAttribute('aria-expanded'), 'true');
        await detailRow.waitFor();
        await details.press('Escape');
        await detailRow.waitFor({ state: 'hidden' });
        assert.equal(await details.getAttribute('aria-expanded'), 'false');
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.locator('[data-listing-menu] > summary[aria-label="Actions for Design Ops"]').click();
        await page.getByRole('link', { name: 'Edit', exact: true }).click();
        await page.locator('#edit-name').fill('Design Ops revised');
        await page.getByRole('button', { name: 'Save changes' }).click();
        await page.getByRole('status').getByText('Preview action submitted. No data was changed.').waitFor();
        await page.getByRole('button', { name: 'Dismiss notification' }).click();
        assert.equal(await page.locator('[data-listing-toast]').isVisible(), false);
        assert.equal(await page.locator('#listing-results').evaluate((el) => document.activeElement === el), true);
        await page.locator('[data-listing-menu] > summary[aria-label="Actions for Design Ops"]').click();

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
        await page.getByRole('status').getByText('Preview action submitted. No data was changed.').waitFor();
        assert.equal(await page.locator('tbody th').innerText(), 'Design Ops');
        await page.goto(root + path + '?q=missing-fixture');
        assert.deepEqual(await columnWidths(page), initialWidths);
        await page.getByRole('heading', { name: 'No matching workspaces' }).waitFor();
        const empty = page.locator('.ds-table-region__empty .ds-state--centered');
        assert.equal(await empty.getByRole('link', { name: 'Clear filters', exact: true }).isVisible(), true);
        if (out) await page.locator('[data-listing-surface]').screenshot({ path: join(out, 'listing-empty-state.png'), animations: 'disabled' });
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
        assert.equal(await mobile.locator('#listing-from-picker-trigger').isVisible(), true);
        assert.equal(await mobile.locator('.ui-date-picker--range input[type=date]').evaluateAll(
            (dates) => dates.every((date) => date.getBoundingClientRect().width <= date.parentElement.getBoundingClientRect().width + 1),
        ), true);
        const mobileSort = mobile.locator('#listing-sort-combobox');
        await mobileSort.fill('Diperbarui');
        await mobile.getByRole('option', { name: 'Diperbarui', exact: true }).tap();
        await Promise.all([mobile.waitForURL(/sort=updated/), mobile.getByRole('button', { name: 'Terapkan filter' }).tap()]);
        assert.equal(await mobile.locator('#listing-sort').inputValue(), 'updated');
        await mobile.locator('[data-listing-menu] > summary[aria-label="Aksi untuk Mobile Navigation and Accessibility Review"]').tap();
        await mobile.getByText('Hanya baca', { exact: true }).waitFor({ timeout: 5000 });
        const beforeMobile = await columnWidths(mobile);
        await mobile.getByRole('button', { name: 'Detail untuk Mobile Navigation and Accessibility Review', exact: true }).tap();
        await mobile.locator('#listing-detail-row-6').waitFor();
        assert.deepEqual(await columnWidths(mobile), beforeMobile);
        assert.equal(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), true);
        await mobile.close();

        const noJS = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 820 } });
        await noJS.goto(root + path);
        await noJS.getByRole('link', { name: 'Details for Design Ops', exact: true }).click();
        await noJS.locator('#listing-detail-row-1').waitFor();
        assert.equal(new URL(noJS.url()).searchParams.get('mode'), 'detail');
        await noJS.getByRole('link', { name: 'Hide details for Design Ops', exact: true }).first().click();
        assert.equal(await noJS.locator('#listing-detail-row-1').isVisible(), false);
        await noJS.goto(root + path + '?mode=confirm&row=1');
        const fallbackAction = noJS.locator('[data-listing-menu] > summary[aria-label="Actions for Design Ops"]');
        await fallbackAction.click();
        assert.equal(await noJS.getByRole('link', { name: 'Edit', exact: true }).isVisible(), true);
        await fallbackAction.click();
        const inline = noJS.locator('[data-listing-overlay]');
        assert.equal(await inline.isVisible(), true);
        assert.equal(await noJS.locator('dialog[open]').count(), 0);
        await inline.getByRole('button', { name: 'Delete', exact: true }).click();
        await noJS.getByText('Preview action submitted. No data was changed.').waitFor();
        await noJS.locator('#listing-per-page').selectOption('10');
        await Promise.all([noJS.waitForURL(/per_page=10/), noJS.getByRole('button', { name: 'Apply page size' }).click()]);
        assert.equal(await noJS.getByText('1–10 of 12 rows', { exact: true }).isVisible(), true);
        const narrow = await browser.newPage({ viewport: { width: 320, height: 800 }, isMobile: true, hasTouch: true });
        await narrow.goto(rootId + path);
        assert.equal(await narrow.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), true);
        await narrow.close();
        const largeText = await browser.newPage({ viewport: { width: 390, height: 820 } });
        await largeText.goto(rootId + path);
        await largeText.evaluate(() => document.documentElement.style.fontSize = '200%');
        const overflow = await largeText.evaluate(() => {
            const width = document.documentElement.clientWidth;
            return {
                width,
                scroll: document.documentElement.scrollWidth,
                offenders: [...document.querySelectorAll('body *')]
                    .filter(el => el.getBoundingClientRect().right > width + 1 && !el.closest('.ds-table-region'))
                    .slice(0, 12)
                    .map(el => [el.tagName, el.id, el.className, el.getBoundingClientRect().right]),
            };
        });
        assert.ok(overflow.scroll <= overflow.width + 1, JSON.stringify(overflow));
        await largeText.close();
        console.log('Listing: GET toolbar, pagination range/page size, tooltip focus/Escape, edit/confirm, inline child row, empty state, mobile, no-JS passed');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
