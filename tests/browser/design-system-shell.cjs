const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const { join } = require('node:path');

const capture = process.env.DESIGN_SCREENSHOT_DIR;
const base = new URL(process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system').origin;
const path = base + '/__dev/workspace';

async function noDocumentOverflow(page) {
    const { view, documentWidth } = await page.evaluate(() => ({
        view: document.documentElement.clientWidth,
        documentWidth: document.documentElement.scrollWidth,
    }));
    assert.ok(documentWidth <= view + 1, `Document overflows: ${documentWidth} > ${view}`);
}

async function focused(locator) {
    await locator.evaluate((node) => {
        if (node !== document.activeElement) throw new Error('Focus not at expected element.');
    });
}

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const guest = await browser.newPage();
        try {
            const response = await guest.goto(base + '/dashboard');
            assert.equal(response.status(), 401);
            assert.equal(await guest.locator('[data-app-shell-preview]').count(), 0);
        } finally {
            await guest.close();
        }
        for (const [width, device] of [[1440, 'desktop'], [390, 'mobile'], [320, 'mobile-small']]) {
            for (const theme of ['light', 'dark']) {
                const page = await browser.newPage({ viewport: { width, height: width === 1440 ? 958 : 840 }, colorScheme: theme, reducedMotion: 'reduce' });
                try {
                    await page.goto(path);
                    await page.locator('[data-shell-dialog-ready]').waitFor();
                    assert.equal(await page.evaluate(async () => {
                        await document.fonts.ready;
                        return [...document.fonts].some((font) => font.family.includes('Plus Jakarta Sans Local') && font.status === 'loaded');
                    }), true, 'The shell must load its bundled Plus Jakarta Sans');
                    assert.equal(await page.locator('html').getAttribute('data-palette'), 'sand');
                    await noDocumentOverflow(page);
                    const metrics = page.locator('.app-shell-metrics > .ds-card');
                    const firstMetric = await metrics.first().boundingBox();
                    const secondMetric = await metrics.nth(1).boundingBox();
                    assert.ok(Math.abs(firstMetric.y - secondMetric.y) <= 1, 'Expected linked KPI columns');
                    if (device === 'desktop') {
                        assert.ok(firstMetric.height <= 140, 'Desktop KPI is unexpectedly tall');
                        const recent = await page.locator('.app-shell-dashboard-recent').boundingBox();
                        const footer = await page.locator('.app-shell-footer').boundingBox();
                        assert.ok(recent.y < footer.y - 50, 'Recent workspaces should begin above the footer');
                    }

                    if (capture) await page.screenshot({ path: join(capture, `shell-dashboard-${device}-${theme}.png`), animations: 'disabled' });

                    const command = page.locator('#workspace-command');
                    const search = command.locator('[data-shell-search]');
                    const opener = page.locator('[data-shell-open="workspace-command"]');
                    const openerBox = await opener.boundingBox();
                    if (device === 'desktop') {
                        assert.equal(openerBox.height, 40);
                        assert.equal(openerBox.width, 230);
                    } else {
                        assert.ok(openerBox.width >= 44 && openerBox.height >= 44);
                        assert.equal(await opener.locator('kbd').isVisible(), false);
                    }
                    await opener.click();
                    await search.waitFor();
                    await focused(search);
                    assert.equal(await command.evaluate((el) => getComputedStyle(el).animationName), 'none');
                    await search.fill('workspaces');
                    assert.equal(await command.locator('li:visible').count(), 1);
                    await search.press('ArrowDown');
                    await focused(command.getByRole('link', { name: 'Workspaces' }));
                    await page.keyboard.press('ArrowUp');
                    await focused(search);
                    await page.keyboard.press('Escape');
                    await command.waitFor({ state: 'hidden' });
                    await focused(opener);

                    if (device === 'desktop') {
                        await page.keyboard.press(theme === 'light' ? 'Meta+k' : 'Control+k');
                        await search.waitFor();
                        await focused(search);
                        await search.fill('workspaces');
                        await search.press('Enter');
                        await page.waitForURL('**/workspace/listings');
                        await page.goto(path);
                        await opener.waitFor();
                    }

                    if (device === 'desktop') {
                        const collapse = page.locator('[data-shell-collapse]');
                        await collapse.click();
                        assert.equal(await collapse.getAttribute('aria-expanded'), 'false');
                        assert.equal(await page.locator('#workspace-sidebar').getByRole('link', { name: 'Dashboard' }).count(), 1);
                    } else {
                        const drawer = page.locator('#workspace-navigation');
                        const trigger = page.locator('[data-shell-open="workspace-navigation"]');
                        const size = await trigger.boundingBox();
                        assert.ok(size.width >= 44 && size.height >= 44);
                        await trigger.click();
                        await drawer.waitFor();
                        assert.equal(await drawer.getByRole('link', { name: 'Workspaces' }).count(), 1);
                        if (capture && width === 390) await page.screenshot({ path: join(capture, `shell-drawer-${theme}.png`), animations: 'disabled' });
                        await page.keyboard.press('Escape');
                        await drawer.waitFor({ state: 'hidden' });
                        await focused(trigger);
                    }

                    const preferences = page.locator('details[name="workspace-preferences"]');
                    const appearanceMenu = preferences.filter({ has: page.locator('[data-preview-appearance-control]') });
                    const languageMenu = preferences.filter({ has: page.locator('a[hreflang="id"]') });
                    const appearanceTrigger = appearanceMenu.locator('summary');
                    const languageTrigger = languageMenu.locator('summary');
                    const drawer = page.locator('#workspace-navigation');
                    const drawerTrigger = page.locator('[data-shell-open="workspace-navigation"]');
                    if (device !== 'desktop') await drawerTrigger.click();

                    await appearanceTrigger.click();
                    assert.equal(await appearanceMenu.getAttribute('open'), '');
                    await languageTrigger.click();
                    assert.equal(await appearanceMenu.getAttribute('open'), null, 'Language must dismiss Appearance');
                    assert.equal(await languageMenu.getAttribute('open'), '');
                    await appearanceTrigger.focus();
                    await appearanceTrigger.press('Space');
                    assert.equal(await languageMenu.getAttribute('open'), null, 'Keyboard activation must dismiss Language');
                    const appearanceSelect = appearanceMenu.locator('[data-ui-select-trigger]');
                    await appearanceSelect.press('ArrowDown');
                    assert.equal(await appearanceSelect.getAttribute('aria-expanded'), 'true');
                    await appearanceSelect.press('Escape');
                    assert.equal(await appearanceSelect.getAttribute('aria-expanded'), 'false');
                    assert.equal(await appearanceMenu.getAttribute('open'), '', 'First Escape closes only the nested select');
                    await appearanceSelect.click();
                    const choice = page.getByRole('option', { name: theme === 'light' ? 'Dark' : 'Light', exact: true });
                    await choice.click();
                    assert.equal(await page.locator('html').getAttribute('data-theme'), theme === 'light' ? 'dark' : 'light');
                    assert.equal(await appearanceMenu.getAttribute('open'), '');
                    await page.keyboard.press('Escape');
                    assert.equal(await appearanceMenu.getAttribute('open'), null);
                    await focused(appearanceTrigger);
                    if (device !== 'desktop') assert.equal(await drawer.getAttribute('open'), '', 'Escape from preferences must leave the drawer open');
                    await languageTrigger.click();
                    if (device === 'desktop') await page.getByRole('heading', { name: 'Dashboard', exact: true }).click();
                    else await drawer.locator('.app-shell-drawer__heading').click();
                    assert.equal(await languageMenu.getAttribute('open'), null, 'Outside click should dismiss Language');
                    if (device !== 'desktop') await page.keyboard.press('Escape');

                    const control = page.locator('#workspace-appearance');
                    await control.evaluate((element, value) => {
                        element.value = value;
                        element.dispatchEvent(new Event('change', { bubbles: true }));
                    }, theme);
                    await page.goto(path + '/listings');
                    assert.equal(await page.locator('[data-listing-preview] tbody > tr:not([data-table-details-row])').count(), 5);
                    await noDocumentOverflow(page);
                    const filterToggle = page.locator('[data-table-filter-toggle]');
                    const apply = page.getByRole('button', { name: 'Apply filters', exact: true });
                    if (device === 'desktop') {
                        await filterToggle.waitFor({ state: 'hidden' });
                        await apply.waitFor();
                        const advanced = page.locator('.app-shell-range-filter summary');
                        await advanced.click();
                        await page.locator('#listing-from-picker-trigger').click();
                        await page.locator('#listing-from-picker-dialog').waitFor();
                        await page.keyboard.press('Escape');
                        await page.locator('#listing-from-picker-dialog').waitFor({ state: 'hidden' });
                        await page.locator('#listing-sort').selectOption('name');
                        await apply.click();
                        await page.waitForURL((url) => url.searchParams.get('sort') === 'name');
                        await page.locator('#listing-per-page').selectOption('10');
                        await page.waitForURL((url) => url.searchParams.get('sort') === 'name' && url.searchParams.get('per_page') === '10');
                        await page.goto(path + '/listings');
                        if (theme === 'light') {
                            await page.getByRole('link', { name: 'New workspace', exact: true }).click();
                            await page.locator('#edit-name').fill('Parity fixture draft');
                            await page.getByRole('button', { name: 'Save changes' }).click();
                            await page.getByRole('status').getByText('Preview action submitted. No data was changed.').waitFor();
                            assert.equal(await page.locator('#listing tbody th[scope=row]').filter({ hasText: 'Parity fixture draft' }).count(), 0);
                            await page.goto(path + '/listings');
                        }
                    } else {
                        await page.locator('[data-table-filters-collapsed]').waitFor();
                        await apply.waitFor({ state: 'hidden' });
                        const listingTable = page.locator('#listing .ds-table-region');
                        const table = await listingTable.boundingBox();
                        assert.ok(table.y < 400, `Directory table starts at y=${table.y}`);
                        const searchFits = await page.locator('#listing-q').evaluate((field) => {
                            const input = getComputedStyle(field);
                            const placeholder = getComputedStyle(field, '::placeholder');
                            const canvas = document.createElement('canvas').getContext('2d');
                            canvas.font = `${placeholder.fontWeight} ${placeholder.fontSize} ${placeholder.fontFamily}`;
                            const textWidth = Math.max(...[field.placeholder, 'Cari workspace'].map((text) => canvas.measureText(text).width));
                            return textWidth <= field.getBoundingClientRect().width
                                - parseFloat(input.paddingInlineStart) - parseFloat(input.paddingInlineEnd)
                                - parseFloat(input.borderInlineStartWidth) - parseFloat(input.borderInlineEndWidth);
                        });
                        assert.ok(searchFits, 'Mobile search must fit both localized placeholders');
                        assert.ok(await listingTable.evaluate((el) => el.scrollWidth <= el.clientWidth + 1), 'Directory columns require horizontal scrolling');
                        await listingTable.locator('th[scope="col"]').filter({ hasText: 'Status' }).waitFor();
                        await page.getByRole('columnheader', { name: 'Actions' }).waitFor();
                    }
                    if (capture) await page.screenshot({ path: join(capture, `shell-listing-${device}-${theme}.png`), animations: 'disabled' });
                    if (device !== 'desktop') {
                        await filterToggle.focus();
                        await filterToggle.press('Space');
                        assert.equal(await filterToggle.getAttribute('aria-expanded'), 'true');
                        const clear = page.getByRole('link', { name: 'Clear filters' });
                        await apply.waitFor();
                        if (capture) await page.screenshot({ path: join(capture, `shell-listing-filters-open-${device}-${theme}.png`), animations: 'disabled', fullPage: true });
                        await apply.focus();
                        await page.keyboard.press('Escape');
                        await focused(filterToggle);
                        await apply.waitFor({ state: 'hidden' });

                        const listingSearch = page.getByRole('searchbox', { name: 'Search workspaces' });
                        await listingSearch.fill('Design Ops');
                        await listingSearch.press('Enter');
                        await page.waitForURL((url) => url.searchParams.get('q') === 'Design Ops');
                        await page.getByRole('button', { name: /Filters.*Filter active/i }).click();
                        await clear.click();
                        await page.waitForURL((url) => !url.searchParams.has('q'));

                        const firstMenu = page.locator('#listing-menu-1');
                        await firstMenu.click();
                        await page.locator('a.app-shell-listing-mobile-detail:visible').click();
                        await page.locator('#listing-detail-row-1').waitFor();
                        assert.equal(new URL(page.url()).searchParams.get('mode'), 'detail');
                    }
                    if (capture && width === 1440) {
                        const details = page.locator('[data-table-details-toggle]').first();
                        await details.click();
                        await page.locator('[data-table-details-row]:visible').first().waitFor();
                        await page.screenshot({ path: join(capture, `shell-listing-detail-${theme}.png`), animations: 'disabled' });
                    }

                    await page.goto(path + '/listings?q=Design+Ops');
                    assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
                    assert.match(await page.locator('[data-listing-preview]').innerText(), /Design Ops/);
                    await noDocumentOverflow(page);
                    if (capture && width !== 320) await page.screenshot({ path: join(capture, `shell-listing-filtered-${device}-${theme}.png`), animations: 'disabled' });
                } finally {
                    await page.close();
                }
            }
        }

        const fallback = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 840 } });
        await fallback.goto(path);
        const fallbackPreferences = fallback.locator('details[name="workspace-preferences"]');
        const fallbackLanguage = fallbackPreferences.filter({ has: fallback.locator('a[hreflang="id"]') });
        const fallbackAppearance = fallbackPreferences.filter({ has: fallback.locator('[data-preview-appearance-control]') });
        await fallbackAppearance.locator('summary').click();
        await fallbackLanguage.locator('summary').click();
        assert.equal(await fallbackAppearance.getAttribute('open'), null, 'Native grouping must work without JavaScript');
        await fallbackLanguage.locator('a[hreflang="id"]').click();
        await fallback.waitForURL((url) => url.searchParams.get('lang') === 'id');
        assert.equal(await fallback.locator('html').getAttribute('lang'), 'id');
        await fallback.goto(path + '?lang=en');
        await fallback.locator('#workspace-sidebar').getByRole('link', { name: 'Workspaces' }).click();
        await fallback.locator('[data-listing-preview]').waitFor();
        await fallback.locator('[data-table-filter-toggle]').waitFor({ state: 'hidden' });
        await fallback.getByRole('searchbox', { name: 'Search workspaces' }).fill('Design Ops');
        await fallback.locator('#listing-status').selectOption('active');
        await fallback.locator('#listing-visibility').selectOption('internal');
        await fallback.locator('.app-shell-range-filter summary').click();
        await fallback.locator('#listing-from').fill('2026-12-01');
        await fallback.locator('#listing-from-end').fill('2026-12-30');
        await fallback.locator('#listing-sort').selectOption('updated');
        await fallback.locator('#listing-direction').selectOption('desc');
        if (capture) await fallback.screenshot({ path: join(capture, 'shell-listing-mobile-no-js.png'), fullPage: true });
        await fallback.getByRole('button', { name: 'Apply filters', exact: true }).click();
        await fallback.waitForURL((url) => url.searchParams.get('q') === 'Design Ops');
        const params = new URL(fallback.url()).searchParams;
        for (const [name, value] of Object.entries({ status: 'active', visibility: 'internal', from: '2026-12-01', to: '2026-12-30', sort: 'updated', dir: 'desc' })) {
            assert.equal(params.get(name), value);
        }
        await fallback.getByRole('link', { name: 'Clear filters' }).click();
        await fallback.waitForURL((url) => !url.searchParams.has('q') && url.searchParams.get('sort') === 'updated');
        await fallback.close();
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
