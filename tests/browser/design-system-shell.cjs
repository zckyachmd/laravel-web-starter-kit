const { chromium, firefox, webkit } = require('playwright');
const engine = process.env.DESIGN_SHELL_BROWSER || 'chromium';
const engines = { chromium, firefox, webkit };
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

async function switcherFitsInOneRow(switcher) {
    const row = switcher.locator('summary');
    assert.equal(await row.evaluate(el => getComputedStyle(el).display), 'flex');
    const parts = await row.locator(':scope > *').evaluateAll(elements => elements.map(el => {
        const box = el.getBoundingClientRect();
        return { x: box.x, y: box.y + box.height / 2 };
    }));
    assert.ok(parts[0].x < parts[1].x && parts[1].x < parts[2].x, 'Icon, name, and arrow must be in reading order');
    assert.ok(parts.every(part => Math.abs(part.y - parts[0].y) <= 1), 'Switcher content must be vertically centered');
}

async function focused(locator) {
    const element = await locator.elementHandle();
    await locator.page().waitForFunction((node) => node === document.activeElement, element, { timeout: 3000 });
}

(async () => {
    assert.ok(engines[engine], `Unsupported shell browser: ${engine}`);
    const browser = await engines[engine].launch(engine === 'chromium'
        ? { executablePath: process.env.SELECT_CHROMIUM_PATH || undefined } : {});
    console.log(`Shell suite: ${engine} ${browser.version()}`);
    try {
        const guest = await browser.newPage();
        try {
            const dashboard = base + '/dashboard';
            const login = base + '/login';
            const response = await guest.request.get(dashboard, {
                headers: { Accept: 'text/html' },
                maxRedirects: 0,
            });
            const signIn = await guest.request.get(base + '/sign-in', { maxRedirects: 0 });
            if (signIn.status() === 302) {
                assert.equal(new URL(signIn.headers().location, base).href, login);
                assert.equal(response.status(), 302, 'HTML guests must be redirected when login is available');
                assert.equal(new URL(response.headers().location, base).href, login);
                assert.equal((await guest.goto(dashboard)).status(), 200);
                assert.equal(guest.url(), login);
                assert.equal(await guest.locator('form[action$="/login"] input[name="login"]').count(), 1);
            } else {
                assert.equal(signIn.status(), 503, 'Foundation sign-in is explicitly unavailable');
                assert.equal(response.status(), 401, 'HTML guests without a login route receive 401');
                assert.equal((await guest.goto(dashboard)).status(), 401);
            }
            assert.equal(await guest.locator('[data-app-shell], [data-app-shell-preview]').count(), 0);
            const json = await guest.request.get(dashboard, {
                headers: { Accept: 'application/json' },
                maxRedirects: 0,
            });
            assert.equal(json.status(), 401, 'JSON guests must not be redirected');
            assert.match(json.headers()['content-type'], /^application\/json(?:;|$)/);
        } finally {
            await guest.close();
        }
        for (const [width, device] of [[1440, 'desktop'], [390, 'mobile'], [320, 'mobile-small']]) {
            for (const theme of ['light', 'dark']) {
                const page = await browser.newPage({ viewport: { width, height: width === 1440 ? 958 : 840 }, colorScheme: theme, reducedMotion: 'reduce' });
                const stylesheets = [];
                page.on('request', req => stylesheets.push(req.url()));
                await page.route('https://fonts.googleapis.com/**', route => route.abort());
                const apple = theme === 'light';
                await page.addInitScript(({ apple }) => {
                    const platform = apple ? 'macOS' : 'Windows';
                    Object.defineProperty(navigator, 'userAgentData', { value: { platform } });
                    Object.defineProperty(navigator, 'platform', { value: apple ? 'MacIntel' : 'Win32' });
                }, { apple });
                try {
                    await page.goto(path);
                    await page.locator('[data-shell-dialog-ready]').waitFor();
                    const googleFontRequests = stylesheets.filter(url => new URL(url).hostname === 'fonts.googleapis.com');
                    assert.equal(googleFontRequests.length, 1);
                    assert.equal(new URL(googleFontRequests[0]).searchParams.get('family'), 'Plus Jakarta Sans:wght@200..800');
                    assert.match(await page.locator('[data-app-shell]').evaluate(el => getComputedStyle(el).fontFamily), /Plus Jakarta Sans.+system-ui/);
                    assert.equal(await page.locator('html').getAttribute('data-palette'), 'sand');
                    await noDocumentOverflow(page);
                    const recentTable = page.locator('#workspace-recent');
                    assert.ok(await recentTable.evaluate(el => {
                        const region = el.closest('.ds-table-region') || el.querySelector('.ds-table-region');
                        return region && region.scrollWidth <= region.clientWidth + 1;
                    }), 'Recent workspaces must fit inside its card without horizontal scrolling');
                    if (device === 'desktop') {
                        assert.ok(await recentTable.locator('.ds-table__actions span').evaluate(el => {
                            const host = el.closest('.ds-table-region');
                            return el.getBoundingClientRect().right <= host.getBoundingClientRect().right - 4;
                        }), 'Actions heading must not touch or clip the card edge');
                    }
                    assert.equal(await page.locator('.workspace-period > summary').evaluate(el => getComputedStyle(el).display), 'flex');
                    const metrics = page.locator('.workspace-metrics > .ds-card');
                    if (device !== 'desktop') {
                        const chart = page.locator('.workspace-chart__data');
                        const data = chart.locator('table');
                        assert.equal(await data.evaluate(node => node.getClientRects().length), 0);
                        await chart.locator('summary').click();
                        const table = await data.boundingBox();
                        assert.ok(table.x >= 0 && table.x + table.width <= width + 1);
                        assert.ok(await page.locator('.app-shell-content').evaluate(main => main.scrollWidth <= main.clientWidth + 1));
                        await chart.locator('summary').click();
                    }
                    const firstMetric = await metrics.first().boundingBox();
                    const secondMetric = await metrics.nth(1).boundingBox();
                    assert.ok(Math.abs(firstMetric.y - secondMetric.y) <= 1, 'Expected linked KPI columns');
                    if (device === 'desktop') {
                        assert.ok(firstMetric.height <= 140, 'Desktop KPI is unexpectedly tall');
                        const recent = await page.locator('.workspace-dashboard-recent').boundingBox();
                        const footer = await page.locator('.app-shell-footer').boundingBox();
                        assert.ok(recent.y < footer.y - 50, 'Recent workspaces should begin above the footer');
                    }

                    if (capture) await page.screenshot({ path: join(capture, `shell-dashboard-${device}-${theme}.png`), animations: 'disabled' });

                    const command = page.locator('#workspace-command');
                    const search = command.locator('[data-shell-search]');
                    const opener = page.locator('[data-shell-open="workspace-command"]');
                    const openerBox = await opener.boundingBox();
                    if (device === 'desktop') {
                        assert.ok(Math.abs(openerBox.height - 40) <= 0.25);
                        assert.ok(Math.abs(openerBox.width - 230) <= 0.25);
                    } else {
                        assert.ok(openerBox.width >= 44 && openerBox.height >= 44);
                        assert.equal(await opener.locator('kbd').isVisible(), false);
                    }
                    await opener.click();
                    await search.waitFor();
                    await focused(search);
                    assert.equal(await command.evaluate((el) => getComputedStyle(el).animationName), 'none');
                    assert.equal(await command.locator('.app-shell-command__hints kbd').count(), 4);
                    assert.match(await command.locator('.app-shell-command__hints').innerText(), /Esc/);
                    assert.equal(await command.locator('.app-shell-command__header kbd').count(), 0);
                    const popupBounds = await command.boundingBox();
                    await page.mouse.click(4, popupBounds.y + 12);
                    await command.waitFor({ state: 'hidden' });
                    await focused(opener);
                    await opener.click();
                    await search.waitFor();
                    const keycaps = command.locator('.app-shell-command__hints .ui-kbd');
                    assert.deepEqual(await keycaps.evaluateAll((keys) => [...new Set(keys.map(key => [key.offsetHeight, getComputedStyle(key).borderTopWidth].join('/')))]), ['20/1px']);
                    const enter = keycaps.nth(2).locator('[aria-hidden="true"]');
                    await enter.getByText(apple ? '↵' : 'Enter', { exact: true }).waitFor();
                    if (device === 'desktop') {
                        const modifier = opener.locator('.ui-kbd [data-ui-kbd-native][aria-hidden="true"]');
                        await modifier.getByText(apple ? '⌘' : 'Ctrl', { exact: true }).waitFor();
                    }
                    assert.ok((await command.locator('.app-shell-command__close').boundingBox()).height >= 44);
                    await command.getByRole('button', { name: 'Close', exact: true }).click();
                    await command.waitFor({ state: 'hidden' });
                    await focused(opener);
                    await opener.click();
                    await search.waitFor();
                    assert.equal(await command.locator('li:visible').count(), 5);
                    const secondary = command.locator('[data-shell-command-query-only]').first();
                    const secondaryLabel = (await secondary.locator('[data-shell-command-label]').textContent()).trim();
                    await search.fill(secondaryLabel);
                    await secondary.waitFor();
                    await search.fill('no matching command');
                    await command.locator('[data-shell-empty]').waitFor();
                    assert.equal(await command.locator('[data-shell-command-group]:visible').count(), 0);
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
                        assert.equal(await page.locator('[data-app-shell]').evaluate(el => el.getAnimations().some(a => a.transitionProperty === 'grid-template-columns')), false);
                        assert.equal(await page.locator('#workspace-sidebar').evaluate(el => el.offsetWidth), 76);
                        assert.equal(await page.locator('#workspace-sidebar').getByRole('link', { name: 'Dashboard' }).count(), 1);
                        const waitForGroupSpacing = (collapsed) => page.waitForFunction((isCollapsed) => {
                            const boxes = [...document.querySelectorAll('#workspace-sidebar .app-shell-nav__link')]
                                .map(link => link.getBoundingClientRect());
                            if (boxes.length < 2) return false;
                            const gaps = boxes.slice(1).map((box, i) => box.top - boxes[i].bottom);
                            return isCollapsed ? gaps.every(gap => gap === 2) : gaps.some(gap => gap > 2);
                        }, collapsed);
                        await waitForGroupSpacing(true);
                        await collapse.click();
                        await waitForGroupSpacing(false);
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

                    const accountMenu = page.locator('.app-shell-account-menu');
                    const accountTrigger = accountMenu.locator('summary');
                    assert.equal(await page.locator('.app-shell-context-switcher').count(), 2);
                    if (device === 'desktop') {
                        const switcher = page.locator('#workspace-sidebar .app-shell-context-switcher');
                        await switcherFitsInOneRow(switcher);
                        await switcher.locator('summary').click();
                        assert.equal(await switcher.locator('[aria-current="true"] .ui-icon').count(), 1);
                        assert.equal(await switcher.locator('.app-shell-utility__surface').evaluate(el => el.getAnimations().length), 0);
                        await switcher.getByRole('link', { name: 'Engineering' }).click();
                        await page.waitForURL(url => url.searchParams.get('preview_context') === 'engineering');
                        assert.equal(await switcher.locator('summary').getAttribute('aria-label'), 'Workspace: Engineering');
                    }
                    const notificationMenu = page.locator('.app-shell-notification-menu');
                    await notificationMenu.locator('summary').click();
                    const feed = notificationMenu.locator('.app-shell-notification-menu__items');
                    assert.equal(await feed.locator('li').count(), 8);
                    assert.equal(await feed.getByRole('link').count(), 7);
                    assert.equal(await feed.locator('time[datetime]').count(), 8);
                    assert.equal(await feed.locator('.app-shell-notification__description').count(), 8);
                    assert.equal(await feed.locator('.app-shell-notification__unread').count(), 3);
                    assert.equal(await notificationMenu.getByText('Sample activity').count(), 0);
                    assert.equal(await notificationMenu.getByText('View details').count(), 0);
                    assert.ok(await feed.evaluate(el => el.scrollHeight > el.clientHeight));
                    await feed.getByRole('link').last().focus();
                    assert.ok(await feed.evaluate(el => el.scrollTop > 0), 'Focusing the last notification must scroll the list');
                    assert.equal(await feed.locator('li').nth(6).getByRole('link').count(), 0);
                    const noticePanel = await notificationMenu.locator('.app-shell-utility__surface').boundingBox();
                    assert.ok(noticePanel.x >= 0 && noticePanel.x + noticePanel.width <= width + 1, JSON.stringify(noticePanel));
                    await page.keyboard.press('Escape');
                    await focused(notificationMenu.locator('summary'));
                    if (device === 'desktop') {
                        await notificationMenu.locator('summary').click();
                        const detailLink = feed.getByRole('link', { name: /Engineering access was updated/ });
                        await detailLink.locator('.app-shell-notification__description').click();
                        await page.waitForURL(url => url.searchParams.get('mode') === 'detail' && url.searchParams.get('row') === '2');
                        await page.locator('#listing-detail-row-2').waitFor();
                        await page.goto(path);
                        await accountTrigger.waitFor();
                    }

                    assert.equal(await accountTrigger.locator('.ui-avatar').count(), 1);
                    assert.equal(await accountTrigger.getByText('Alya Maulana').isVisible(), width !== 320);
                    await accountTrigger.click();
                    await accountMenu.getByRole('button', { name: 'Account', exact: true }).waitFor();
                    assert.equal(await accountMenu.getByRole('link', { name: 'Help' }).count(), 1);
                    await accountMenu.getByRole('button', { name: 'Security' }).click();
                    const securityDialog = page.locator('#workspace-preview-security');
                    await securityDialog.waitFor();
                    await securityDialog.getByRole('button', { name: 'Close' }).click();
                    await securityDialog.waitFor({ state: 'hidden' });
                    await focused(accountTrigger);
                    await accountTrigger.click();
                    const signOutAction = accountMenu.getByRole('button', { name: 'Sign out' });
                    assert.equal(await signOutAction.evaluate(el => getComputedStyle(el.parentElement).borderBlockStartWidth), '1px');
                    await signOutAction.click();
                    const signOut = page.locator('#workspace-sign-out');
                    await signOut.waitFor();
                    await focused(signOut.getByRole('button', { name: 'Cancel' }));
                    await signOut.getByRole('button', { name: 'Cancel' }).click();
                    await signOut.waitFor({ state: 'hidden' });
                    assert.equal(await page.locator('.app-shell-preview-sign-out').isVisible(), false);
                    await accountTrigger.click();
                    await accountMenu.getByRole('button', { name: 'Sign out' }).click();
                    await signOut.getByRole('button', { name: 'Sign out' }).click();
                    await signOut.waitFor({ state: 'hidden' });
                    await page.locator('.app-shell-preview-sign-out').waitFor();
                    await focused(accountTrigger);
                    await accountTrigger.click();
                    await page.keyboard.press('Escape');
                    assert.equal(await accountMenu.getAttribute('open'), null);
                    await focused(accountTrigger);
                    await accountTrigger.click();
                    await opener.click();
                    assert.equal(await accountMenu.getAttribute('open'), null);
                    await search.press('Escape');
                    await command.waitFor({ state: 'hidden' });
                    const appearanceTrigger = page.locator('.app-shell-appearance-toggle');
                    const languageMenu = page.locator('details[name="workspace-preferences"]');
                    const languageTrigger = languageMenu.locator('summary');
                    const drawer = page.locator('#workspace-navigation');
                    const drawerTrigger = page.locator('[data-shell-open="workspace-navigation"]');
                    if (device !== 'desktop') await drawerTrigger.click();

                    assert.equal(await page.locator('html').getAttribute('data-theme'), 'system');
                    assert.equal(await appearanceTrigger.getAttribute('aria-pressed'), String(theme === 'dark'));
                    await languageTrigger.click();
                    assert.equal(await languageMenu.getAttribute('open'), '');
                    assert.equal(await languageMenu.locator('a[hreflang="en"][aria-current="true"] .app-shell-locale-flag').count(), 1);
                    const languagePanel = await languageMenu.locator('.app-shell-utility__surface').boundingBox();
                    assert.ok(languagePanel.width <= 184.25 && languagePanel.x >= -0.25 && languagePanel.x + languagePanel.width <= width + 0.25, JSON.stringify(languagePanel));

                    await appearanceTrigger.click();
                    assert.equal(await languageMenu.getAttribute('open'), null);
                    assert.equal(await page.locator('html').getAttribute('data-theme'), theme === 'light' ? 'dark' : 'light');
                    assert.equal(await appearanceTrigger.getAttribute('aria-pressed'), String(theme === 'light'));
                    await appearanceTrigger.press('Space');
                    assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
                    assert.equal(await page.evaluate(() => localStorage.getItem('starter-kit:appearance')), theme);
                    await languageTrigger.click();
                    await page.keyboard.press('Escape');
                    assert.equal(await languageMenu.getAttribute('open'), null);
                    await focused(languageTrigger);
                    if (device !== 'desktop') assert.equal(await drawer.getAttribute('open'), '', 'Escape from Language must leave the drawer open');
                    await languageTrigger.click();
                    if (device === 'desktop') await page.getByRole('heading', { name: 'Dashboard', exact: true }).click();
                    else await drawer.locator('.app-shell-drawer__heading').click();
                    assert.equal(await languageMenu.getAttribute('open'), null, 'Outside click should dismiss Language');
                    if (device !== 'desktop') await page.keyboard.press('Escape');
                    if (device === 'desktop') {
                        await opener.click();
                        await search.fill('switch appearance');
                        await search.press('Enter');
                        await command.waitFor({ state: 'hidden' });
                        await focused(opener);
                        assert.equal(await appearanceTrigger.getAttribute('aria-pressed'), String(theme !== 'dark'));
                        await appearanceTrigger.click();
                        await opener.click();
                        await search.fill('Design Ops');
                        await command.getByRole('link', { name: 'Design Ops' }).click();
                        await page.waitForURL(url => url.searchParams.get('q') === 'Design Ops');
                    }

                    await page.goto(path + '/listings');
                    assert.equal(await page.locator('[data-listing-preview] tbody > tr:not([data-table-details-row])').count(), 5);
                    await noDocumentOverflow(page);
                    const filterToggle = page.locator('[data-table-filter-toggle]');
                    const apply = page.getByRole('button', { name: 'Apply filters', exact: true });
                    if (device === 'desktop') {
                        await filterToggle.waitFor({ state: 'hidden' });
                        await apply.waitFor();
                        const advanced = page.locator('.workspace-range-filter summary');
                        await advanced.click();
                        await page.locator('#listing-from-picker-trigger').click();
                        await page.locator('#listing-from-picker-dialog').waitFor();
                        await page.keyboard.press('Escape');
                        await page.locator('#listing-from-picker-dialog').waitFor({ state: 'hidden' });
                        await focused(page.locator('#listing-from-picker-trigger'));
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
                        const searchWidths = await page.locator('#listing-q').evaluate((field) => {
                            const input = getComputedStyle(field);
                            const placeholder = getComputedStyle(field, '::placeholder');
                            const canvas = document.createElement('canvas').getContext('2d');
                            canvas.font = `${placeholder.fontWeight} ${placeholder.fontSize} ${placeholder.fontFamily}`;
                            const textWidth = Math.max(...[field.placeholder, 'Cari workspace'].map((text) => canvas.measureText(text).width));
                            const available = field.getBoundingClientRect().width
                                - parseFloat(input.paddingInlineStart) - parseFloat(input.paddingInlineEnd)
                                - parseFloat(input.borderInlineStartWidth) - parseFloat(input.borderInlineEndWidth);
                            return { viewport: document.documentElement.clientWidth, textWidth, available };
                        });
                        assert.ok(searchWidths.textWidth <= searchWidths.available, `Mobile search must fit both localized placeholders: ${JSON.stringify(searchWidths)}`);
                        const directoryWidths = await listingTable.evaluate((el) => ({
                            viewport: document.documentElement.clientWidth,
                            visible: el.clientWidth,
                            scroll: el.scrollWidth,
                            minTableWidth: getComputedStyle(el.querySelector('table')).minInlineSize,
                        }));
                        assert.ok(directoryWidths.scroll <= directoryWidths.visible + 1, `Directory columns require horizontal scrolling: ${JSON.stringify(directoryWidths)}`);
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
                        const detailAction = page.locator('a.workspace-listing-mobile-detail:visible');
                        await detailAction.focus();
                        await listingSearch.focus();
                        await detailAction.waitFor({ state: 'hidden' });
                        await firstMenu.click();
                        await detailAction.click();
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

        for (const [width, height] of [[280, 653], [300, 588], [320, 568], [430, 932], [568, 256], [740, 230]]) {
            const narrow = await browser.newPage({ viewport: { width, height }, isMobile: engine !== 'firefox', deviceScaleFactor: 2, hasTouch: true, reducedMotion: 'reduce' });
            try {
                for (const end of ['?lang=id', '/listings?lang=id', '/help?lang=id']) {
                    await narrow.goto(path + end);
                    await narrow.locator('[data-shell-dialog-ready]').waitFor();
                    await narrow.evaluate(() => document.fonts.ready);
                    await noDocumentOverflow(narrow);
                    assert.equal(await narrow.evaluate(() => innerWidth), width, 'Mobile emulation must not widen the layout viewport');
                }
                const drawer = narrow.locator('#workspace-navigation');
                await narrow.locator('[data-shell-open="workspace-navigation"]').tap();
                const switcher = drawer.locator('.app-shell-context-switcher');
                await switcherFitsInOneRow(switcher);
                const toggle = switcher.locator('summary');
                const location = await toggle.boundingBox();
                const menu = drawer.locator('.app-shell-drawer__body');
                const navScrolled = await menu.evaluate(el => {
                    el.scrollTop = el.scrollHeight;
                    return el.scrollTop > 0;
                });
                if (height <= 600) assert.ok(navScrolled, 'Long navigation should still scroll inside the drawer');
                assert.deepEqual(await toggle.boundingBox(), location, 'Menu scroll must not move the switcher');
                await toggle.tap();
                const sheet = await drawer.boundingBox();
                const dropdown = switcher.locator('.app-shell-utility__surface');
                const bounds = await dropdown.boundingBox();
                assert.ok(bounds.x >= sheet.x && bounds.x + bounds.width <= sheet.x + sheet.width + 1);
                assert.ok(bounds.y >= sheet.y && bounds.y + bounds.height <= sheet.y + sheet.height + 1);
                assert.ok(await dropdown.evaluate(el => el.scrollHeight <= el.clientHeight + 1), 'A short workspace list must fit without nested scrolling');
                assert.ok(await drawer.evaluate(el => el.scrollWidth <= el.clientWidth + 1 && el.scrollHeight <= el.clientHeight + 1));
                await switcher.getByRole('link', { name: 'Engineering' }).tap();
                await narrow.waitForURL(url => url.searchParams.get('preview_context') === 'engineering');
                await noDocumentOverflow(narrow);
            } finally {
                await narrow.close();
            }
        }

        const drawerMotion = await browser.newPage({
            viewport: { width: 390, height: 650 },
            isMobile: engine !== 'firefox',
            deviceScaleFactor: 2,
            hasTouch: true,
            reducedMotion: 'no-preference',
        });
        try {
            await drawerMotion.goto(path);
            const topbar = drawerMotion.locator('.app-shell-topbar');
            const logo = topbar.locator('.app-shell-brand__mark');
            const logoBox = await logo.boundingBox();
            assert.equal(logoBox.width, 36);
            assert.equal(logoBox.height, 36);
            const drawer = drawerMotion.locator('#workspace-navigation');
            const opener = drawerMotion.locator('[data-shell-open="workspace-navigation"]');
            // Start before dispatch: some engines finish the tap promise after the first animation frames.
            const tapWhileMeasuring = async (control) => {
                const target = await drawer.elementHandle();
                await control.evaluate((button, node) => {
                    node.measurement = new Promise(resolve => {
                        button.addEventListener('click', async () => {
                            const frames = [];
                            for (let i = 0; i < 24; i += 1) {
                                await new Promise(requestAnimationFrame);
                                const box = node.getBoundingClientRect();
                                frames.push([document.documentElement.scrollWidth, window.scrollX, box.left, getComputedStyle(node).clipPath]);
                            }
                            resolve(frames);
                        }, { once: true, capture: true });
                    });
                }, target);
                await control.tap();
                return drawer.evaluate(node => node.measurement);
            };
            const opening = await tapWhileMeasuring(opener);
            const mark = await drawer.locator('.app-shell-brand__mark').boundingBox();
            assert.ok(Math.abs(mark.width - 36) <= 0.25 && Math.abs(mark.height - 36) <= 0.25);
            const closing = await tapWhileMeasuring(drawer.getByRole('button', { name: 'Close' }));
            for (const frames of [opening, closing]) {
                assert.ok(frames.every(([width, scrollX, left]) => width === 390 && scrollX === 0 && Math.abs(left) <= 0.25));
                assert.ok(new Set(frames.map(frame => frame[3])).size > 1, 'Drawer should reveal without shifting horizontally');
            }
            await focused(opener);
        } finally {
            await drawerMotion.close();
        }

        const reading = await browser.newPage({ viewport: { width: 390, height: 840 }, reducedMotion: 'reduce' });
        try {
            await reading.goto(path);
            const notifications = reading.locator('.app-shell-notification-menu');
            const summary = notifications.locator('summary');
            const all = notifications.getByRole('button', { name: 'Mark all as read' });
            const status = notifications.locator('[role="status"]');
            await summary.click();
            await all.waitFor();
            assert.equal(await notifications.locator('.app-shell-utility__surface').getByRole('button').count(), 1);
            assert.equal(await notifications.locator('.app-shell-notification__unread:visible').count(), 3);
            await all.focus();
            await reading.keyboard.press('Enter');
            assert.equal(await notifications.locator('.app-shell-notification__unread:visible').count(), 0);
            assert.equal(await notifications.locator('.app-shell-notification-menu__indicator').isVisible(), false);
            assert.equal(await summary.getAttribute('aria-label'), 'Notifications');
            assert.equal(await all.isDisabled(), true);
            assert.match(await status.textContent(), /All notifications marked as read/);
            await reading.reload();
            await summary.click();
            await all.waitFor();
            assert.equal(await all.isDisabled(), true);
        } finally {
            await reading.close();
        }

        const motion = await browser.newPage({ viewport: { width: 1440, height: 1000 }, reducedMotion: 'no-preference' });
        try {
            await motion.goto(path);
            const shell = motion.locator('[data-app-shell]');
            const sidebar = motion.locator('#workspace-sidebar');
            const collapse = motion.locator('[data-shell-collapse]');
            await collapse.click();
            await motion.waitForFunction(() => document.querySelector('[data-app-shell]').getAnimations().some(a => a.transitionProperty === 'grid-template-columns' && a.playState === 'running'));
            await motion.waitForFunction(() => { const width = document.querySelector('#workspace-sidebar').offsetWidth; return width > 76 && width < 236; });
            const during = await sidebar.evaluate(el => el.offsetWidth);
            assert.ok(during > 76 && during < 236, 'Rail must interpolate between desktop widths');
            await collapse.evaluate(el => el.click());
            await motion.waitForFunction(() => document.querySelector('#workspace-sidebar').offsetWidth === 236);
            await noDocumentOverflow(motion);
            await collapse.click();
            await motion.waitForFunction(() => document.querySelector('#workspace-sidebar').offsetWidth === 76);
            await noDocumentOverflow(motion);
            await collapse.click();
            await motion.waitForFunction(() => document.querySelector('#workspace-sidebar').offsetWidth === 236);
            await noDocumentOverflow(motion);
            assert.equal(await shell.getAttribute('data-shell-collapsed'), null);
            const switcher = sidebar.locator('.app-shell-context-switcher');
            const switcherButton = switcher.locator('summary');
            const switcherPanel = switcher.locator('.app-shell-utility__surface');
            if (await motion.evaluate(() => CSS.supports('selector(::details-content)') && CSS.supports('transition-behavior', 'allow-discrete'))) {
                await switcherPanel.evaluate(el => {
                    el.addEventListener('transitionrun', event => {
                        if (event.propertyName === 'translate') {
                            el.dataset.testMotion = el.closest('details').open ? 'enter' : 'exit';
                        }
                    });
                });
                await switcherButton.click();
                await motion.waitForFunction(() => document.querySelector('[data-test-motion="enter"]'));
                await motion.waitForFunction(() => getComputedStyle(document.querySelector('[data-test-motion="enter"]')).translate === '0px');
                await switcherButton.click();
                await motion.waitForFunction(() => document.querySelector('[data-test-motion="exit"]'));
                assert.equal(await switcher.getAttribute('open'), null);
            }
            const supported = await motion.evaluate(() => typeof document.startViewTransition === 'function');
            const appearance = motion.locator('.app-shell-appearance-toggle');
            await appearance.click();
            if (supported) {
                await motion.waitForFunction(() => document.getAnimations().some(animation =>
                    animation.effect?.pseudoElement === '::view-transition-new(root)'
                    && animation.effect.getTiming().duration === 280
                    && animation.effect.getKeyframes().some(frame => frame.clipPath?.startsWith('circle('))));
                await motion.waitForFunction(() => !document.documentElement.hasAttribute('data-shell-theme-transition'));
            }
            assert.equal(await motion.locator('html').getAttribute('data-theme'), 'dark');
        } finally {
            await motion.close();
        }

        const fallback = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 840 } });
        await fallback.goto(path);
        const fallbackPreferences = fallback.locator('details[name="workspace-preferences"]');
        const fallbackLanguage = fallbackPreferences.filter({ has: fallback.locator('a[hreflang="id"]') });
        assert.equal(await fallback.locator('.app-shell-appearance-toggle').isVisible(), false);
        assert.equal(await fallback.locator('html').getAttribute('data-theme'), 'system');
        await fallbackLanguage.locator('summary').click();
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
        await fallback.locator('.workspace-range-filter summary').click();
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
