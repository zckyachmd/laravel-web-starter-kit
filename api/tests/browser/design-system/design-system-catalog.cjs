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
        const network = [];
        page.on('request', req => network.push(req.url()));
        await page.route('https://fonts.googleapis.com/**', route => route.abort());
        let releaseAvatar;
        let imageRequested;
        const requested = new Promise(resolve => { imageRequested = resolve; });
        const imageGate = new Promise(resolve => { releaseAvatar = resolve; });
        await page.route('**/images/design-system-avatar.svg', async (route) => {
            imageRequested();
            await imageGate;
            await route.continue();
        });
        await page.goto(en);
        assert.equal(await page.locator('h1').innerText(), 'Design system');
        const googleFontRequests = network.filter(url => new URL(url).hostname === 'fonts.googleapis.com');
        assert.equal(googleFontRequests.length, 1);
        assert.equal(new URL(googleFontRequests[0]).searchParams.get('family'), 'Plus Jakarta Sans:wght@200..800');
        assert.match(await page.locator('h1').evaluate(el => getComputedStyle(el).fontFamily), /Plus Jakarta Sans.+system-ui/);
        assert.equal(await page.locator('[data-catalog-entry], #catalog-index').count(), 0);
        const header = page.locator('[data-preview-header]');
        const topbar = header.locator('[data-preview-topbar]');
        const inline = header.locator('[data-preview-inline-sections]');
        const menu = header.locator('[data-preview-sections-trigger]');
        const popup = header.locator('#preview-sections');
        const sectionLinks = await inline.locator('a').evaluateAll(links => links.map(link => link.getAttribute('href')));
        assert.ok(sectionLinks.includes('#dashboard-overview'));
        assert.ok(sectionLinks.includes('#tooltip-example-heading'));

        // The catalog caps its header width even on desktops. Use the menu rather than exposing a clipped strip.
        await page.evaluate(() => document.fonts.ready);
        assert.equal(await inline.isVisible(), false);
        assert.equal(await menu.isVisible(), true);
        await menu.press('Enter');
        await popup.waitFor();
        assert.deepEqual(await popup.getByRole('link').evaluateAll(links => links.map(link => link.getAttribute('href'))), sectionLinks);
        await popup.getByRole('link', { name: 'Dashboard overview', exact: true }).press('Enter');
        await popup.waitFor({ state: 'hidden' });
        await page.waitForURL(/#dashboard-overview$/);
        if (out) await header.screenshot({ path: join(out, 'catalog-topbar-desktop.png'), animations: 'disabled' });

        // If a wider host can fit every link, inline navigation is safe. Shrinking must preserve keyboard access.
        await topbar.evaluate(node => { node.style.maxWidth = 'none'; });
        await inline.waitFor();
        assert.equal(await menu.isVisible(), false);
        assert.ok(await inline.evaluate(node => node.scrollWidth <= node.clientWidth + 1));
        await inline.getByRole('link', { name: 'Tooltip', exact: true }).focus();
        await topbar.evaluate(node => { node.style.removeProperty('max-width'); });
        await menu.waitFor();
        assert.equal(await inline.isVisible(), false);
        assert.equal(await menu.evaluate(node => node === document.activeElement), true);
        await page.evaluate(() => {
            history.replaceState(history.state, '', location.pathname + location.search);
            window.scrollTo({ top: 0, behavior: 'instant' });
        });

        const appearance = header.getByRole('button', { name: 'Appearance', exact: true });
        const language = header.getByRole('button', { name: 'Language', exact: true });
        assert.equal(await appearance.locator('svg').count(), 1);
        assert.equal(await language.locator('svg').count(), 1);
        assert.equal(await page.locator('[data-preview-brand]').count(), 1);
        assert.equal(await page.locator('main h1, main #preview-preferences').count(), 0);
        const scrollBefore = await page.evaluate(() => scrollY);
        const urlBefore = page.url();
        await appearance.press('Enter');
        const preferences = header.locator('#preview-preferences:popover-open');
        await preferences.waitFor();
        assert.equal(page.url(), urlBefore);
        assert.equal(await page.evaluate(() => scrollY), scrollBefore, 'Header action opens a popup without scrolling.');
        await page.locator('#appearance-combobox').press('End');
        await page.locator('#appearance-listbox').waitFor();
        await page.keyboard.press('Escape');
        await page.locator('#appearance-listbox').waitFor({ state: 'hidden' });
        assert.equal(await preferences.isVisible(), true, 'Escape closes only the nested Select first.');
        await page.keyboard.press('Escape');
        await preferences.waitFor({ state: 'hidden' });
        assert.equal(await appearance.evaluate(el => el === document.activeElement), true);
        await language.click();
        const translations = header.locator('#preview-language:popover-open');
        await translations.waitFor();
        assert.equal(await translations.getByRole('link', { name: 'English' }).getAttribute('aria-current'), 'true');
        const indonesian = translations.getByRole('link', { name: 'Bahasa Indonesia' });
        assert.equal(await indonesian.getAttribute('hreflang'), 'id');
        assert.equal(new URL(await indonesian.getAttribute('href'), page.url()).searchParams.get('lang'), 'id');
        assert.equal(page.url(), urlBefore, 'Opening the language selector does not navigate.');
        await language.click();
        await translations.waitFor({ state: 'hidden' });
        assert.equal(await page.locator('[data-primitive-field-states] [data-tooltip-trigger][aria-describedby="tooltip-example"]').count(), 1);
        assert.equal(await page.locator('[aria-labelledby="tooltip-example-heading"] input').count(), 0);
        assert.equal(await page.locator('#example-time-timezone, [name="example_time_zone"]').count(), 0);
        assert.equal(await page.locator('#example-date-time-timezone').count(), 1);
        assert.equal(await page.locator('#example-email').evaluate(el => el.readOnly), true);
        await page.locator('#feedback-examples').scrollIntoViewIfNeeded();
        const sampleImage = page.locator('img[data-ui-avatar-image][src$="design-system-avatar.svg"]');
        const sampleFallback = sampleImage.locator('..').locator('[data-ui-avatar-fallback]');
        const broken = page.locator('img[data-ui-avatar-image][src^="data:"]').locator('..');
        try {
            await requested;
            assert.equal(await sampleFallback.isVisible(), true, 'Initials are visible while the image is loading.');
            assert.equal(await sampleImage.isVisible(), false);
        } finally {
            releaseAvatar();
        }
        await sampleImage.waitFor();
        assert.equal(await sampleFallback.isVisible(), false);
        assert.equal(await broken.locator('[data-ui-avatar-fallback]').isVisible(), true);
        assert.equal(await broken.locator('img').isVisible(), false);
        assert.equal(await page.locator('#icon-catalog-heading + ul > li').count(), 8);
        const gallery = page.locator('#icon-catalog-heading').locator('..').locator('details');
        const additionalIconCount = await gallery.locator('li').count();
        assert.ok((await gallery.locator('summary').innerText()).endsWith('(' + additionalIconCount + ')'));
        await gallery.locator('summary').click();
        assert.ok(await page.getByText('Filter x', { exact: true }).isVisible());

        await page.locator('#overlay-modal-fullscreen').click();
        const overlay = page.locator('dialog:modal');
        await overlay.waitFor();
        await overlay.locator('#overlay-workspace-name').fill('   ');
        await Promise.all([page.waitForURL(/overlay_size=fullscreen/), overlay.getByRole('button', { name: 'Save changes' }).click()]);
        await overlay.waitFor();
        const input = overlay.locator('#overlay-workspace-name');
        assert.equal(await input.getAttribute('aria-invalid'), 'true');
        assert.equal(await overlay.getAttribute('data-size'), 'fullscreen');
        await page.waitForFunction(() => document.activeElement?.id === 'overlay-workspace-name');
        await overlay.locator('#overlay-workspace-name-error').waitFor();
        if (out) await overlay.screenshot({ path: join(out, 'catalog-modal-field-error.png'), animations: 'disabled' });
        await input.fill('Design Demo');
        await Promise.all([page.waitForURL(/#listing-preview$/), overlay.getByRole('button', { name: 'Save changes' }).click()]);
        await page.locator('#listing-preview [data-listing-toast]').waitFor();
        await page.locator('#toast-example-trigger').click();
        await page.locator('#toast-preview-bottom-end').waitFor();
        await page.locator('#toast-preview-bottom-end [data-listing-dismiss]').click();
        assert.equal(await page.locator('#toast-example-trigger').evaluate(el => el === document.activeElement), true);

        const mobile = await browser.newPage({ viewport: { width: 320, height: 800 }, colorScheme: 'dark', isMobile: true, hasTouch: true });
        await mobile.goto(id);
        const mobileHeader = mobile.locator('[data-preview-header]');
        const mobileNav = mobileHeader.locator('#preview-sections');
        const mobileMenu = mobileHeader.locator('[data-preview-sections-trigger]');
        assert.equal(await mobileHeader.locator('[data-preview-inline-sections]').isVisible(), false);
        assert.equal(await mobileMenu.isVisible(), true);
        const brandBox = await mobileHeader.locator('[data-preview-brand]').boundingBox();
        const actionBox = await mobileHeader.locator('[data-preview-header-actions]').boundingBox();
        assert.ok(brandBox.x + brandBox.width <= actionBox.x);
        assert.ok(Math.abs(brandBox.y + brandBox.height / 2 - actionBox.y - actionBox.height / 2) <= 2,
            'Mobile keeps brand and menu actions on the same row.');
        const scrollAtEntry = await mobile.evaluate(() => scrollY);
        await mobileHeader.getByRole('button', { name: 'Tampilan' }).tap();
        const prefs = mobileHeader.locator('#preview-preferences:popover-open');
        await prefs.waitFor();
        const prefsBox = await prefs.boundingBox();
        assert.ok(prefsBox.x >= 0 && prefsBox.x + prefsBox.width <= 321 && prefsBox.y + prefsBox.height <= 801);
        assert.equal(await mobile.evaluate(() => scrollY), scrollAtEntry);
        if (out) await mobile.screenshot({ path: join(out, 'catalog-header-preferences-mobile.png'), animations: 'disabled' });
        await mobile.locator('[data-preview-preferences-close]').tap();
        await prefs.waitFor({ state: 'hidden' });
        await mobileMenu.tap();
        await mobileNav.waitFor();
        assert.deepEqual(await mobileNav.getByRole('link').evaluateAll(links => links.map(link => link.getAttribute('href'))), sectionLinks);
        if (out) await mobile.screenshot({ path: join(out, 'catalog-topbar-menu-mobile.png'), animations: 'disabled' });
        await mobile.keyboard.press('Escape');
        await mobileNav.waitFor({ state: 'hidden' });
        assert.equal(await mobileMenu.evaluate(el => el === document.activeElement), true);
        await mobileMenu.tap();
        await mobileNav.getByRole('link', { name: 'Tooltip', exact: true }).tap();
        await mobile.waitForURL(/#tooltip-example-heading$/);
        await mobileNav.waitFor({ state: 'hidden' });
        // A hash update precedes the smooth document scroll. Wait for the real destination.
        await mobile.waitForFunction(() => {
            const header = document.querySelector('[data-preview-header]').getBoundingClientRect();
            const target = document.querySelector('#tooltip-example-heading').getBoundingClientRect();
            return scrollY > 100 && header.top <= 1 && target.top >= header.bottom - 1 && target.bottom < innerHeight;
        });
        if (out) await mobile.screenshot({ path: join(out, 'catalog-sticky-header-mobile.png'), animations: 'disabled' });
        await mobile.locator('#example-date-time-picker-trigger').tap();
        const actualYear = mobile.locator('#example-date-time-picker-dialog:popover-open [data-ui-date-year]');
        const year = actualYear.locator('..').locator('[data-ui-select-value]');
        const month = mobile.locator('#example-date-time-picker-dialog:popover-open [data-ui-date-month-select]').locator('..').locator('[data-ui-select-value]');
        const checkFit = async () => {
            await year.waitFor();
            assert.match(await year.innerText(), /^[0-9]{4}$/);
            for (const control of [year, month]) {
                const dimensions = await control.evaluate(el => ({ clientWidth: el.clientWidth, scrollWidth: el.scrollWidth }));
                assert.ok(dimensions.clientWidth > 0 && dimensions.scrollWidth <= dimensions.clientWidth + 1, JSON.stringify(dimensions));
            }
        };
        await checkFit();
        if (out) await mobile.locator('#example-date-time-picker-dialog:popover-open').screenshot({ path: join(out, 'catalog-mobile-year.png'), animations: 'disabled' });
        await mobile.keyboard.press('Escape');
        await mobile.evaluate(() => document.documentElement.style.fontSize = '200%');
        await mobile.locator('#example-date-time-picker-trigger').tap();
        await checkFit();
        if (out) await mobile.locator('#example-date-time-picker-dialog:popover-open').screenshot({ path: join(out, 'catalog-mobile-year-200.png'), animations: 'disabled' });
        const largeCalendar = mobile.locator('#example-date-time-picker-dialog:popover-open');
        const targetDay = largeCalendar.locator('[data-ui-date-day="2026-11-07"]');
        await targetDay.evaluate(el => {
            const scroll = el.closest('[data-ui-date-scroll]');
            const window = scroll.getBoundingClientRect();
            const day = el.getBoundingClientRect();
            scroll.scrollTop += day.top + day.height / 2 - window.top - window.height / 2;
        });
        await targetDay.click();
        await largeCalendar.locator('[data-ui-date-apply]').click();
        assert.match(await mobile.locator('#example-date-time').inputValue(), /^2026-11-07T09:30(?::00)?$/);
        assert.equal(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), true);

        const native = await browser.newPage({ javaScriptEnabled: false });
        await native.goto(en + '?sort=name');
        assert.equal(await native.locator('img[data-ui-avatar-image][src^="data:"]').locator('..').locator('[data-ui-avatar-fallback]').isVisible(), true);
        await native.locator('#example-date-time').fill('2026-11-06T17:45');
        await native.locator('#example-date-time-timezone').selectOption('Asia/Makassar');
        await native.locator('#example-time').fill('08:45');
        await Promise.all([native.waitForURL(/date_specimen=1/), native.getByRole('button', { name: 'Show submitted values' }).click()]);
        const payload = JSON.parse(await native.locator('#date-preview-payload code').innerText());
        assert.equal(payload.example_date_time, '2026-11-06T17:45');
        assert.equal(payload.example_date_time_zone, 'Asia/Makassar');
        assert.equal(payload.example_time, '08:45');
        assert.equal(Object.hasOwn(payload, 'example_time_zone'), false);
        assert.equal(new URL(native.url()).searchParams.get('sort'), 'name');
        await native.goto(en + '?overlay=modal&overlay_size=lg');
        await native.locator('#overlay-workspace-name').fill('   ');
        await Promise.all([native.waitForURL(/#overlay-example-title$/), native.locator('[data-listing-overlay]').getByRole('button', { name: 'Save changes' }).click()]);
        await native.locator('#overlay-workspace-name-error').waitFor();
        assert.equal(await native.locator('#overlay-workspace-name').isVisible(), true);
        console.log('Visual preview: section links, curated icons, error recovery, avatars, mobile year fits, GET payload and no-JS passed');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
