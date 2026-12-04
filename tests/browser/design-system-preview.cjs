const { chromium, firefox, webkit } = require('playwright');
const assert = require('node:assert/strict');
const { mkdirSync, mkdtempSync, rmSync, writeFileSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');

const captureDir = process.env.DESIGN_SCREENSHOT_DIR;
if (captureDir) mkdirSync(captureDir, { recursive: true });

const previews = {
    en: process.env.DESIGN_PREVIEW_EN || 'http://127.0.0.1:8175/__dev/design-system',
    id: process.env.DESIGN_PREVIEW_ID || 'http://127.0.0.1:8176/__dev/design-system',
};
const widths = [320, 375, 390, 430, 1440];
const settings = [['light', 'comfortable', 'zinc'], ['dark', 'compact', 'violet']];
const engines = { chromium, firefox, webkit };

async function check(name) {
    assert.ok(engines[name], 'Unsupported browser: ' + name);
    const browser = await engines[name].launch(
        name === 'chromium' ? { executablePath: process.env.SELECT_CHROMIUM_PATH } : {},
    );
    try {
        for (const [theme, density, accent] of settings) {
            for (const [locale, url] of Object.entries(previews)) {
                for (const width of widths) {
                    const page = await browser.newPage({
                        viewport: { width, height: width < 768 ? 820 : 1000 },
                        colorScheme: theme,
                        reducedMotion: 'reduce',
                        hasTouch: width < 768,
                    });
                    const errors = [];
                    page.on('pageerror', (error) => errors.push(error.message));
                    await page.addInitScript(({ density, accent }) => {
                        localStorage.setItem('starter-kit:density', density);
                        localStorage.setItem('starter-kit:accent', accent);
                    }, { density, accent });
                    await page.goto(url);
                    const select = page.locator('#example-category');
                    const trigger = page.locator('#example-category-combobox');
                    await trigger.waitFor();
                    assert.equal(await page.locator('html').getAttribute('lang'), locale);
                    assert.equal(await page.locator('html').getAttribute('data-density'), density);
                    assert.equal(await page.locator('html').getAttribute('data-accent'), accent);
                    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width);
                    assert.equal(await page.evaluate(() => getComputedStyle(document.documentElement).colorScheme), theme);

                    const choices = page.locator('#example-category-listbox');
                    const capture = name === 'chromium' && captureDir && (
                        (width === 1440 && locale === 'en') ||
                        (width === 390 && locale === 'id') ||
                        (width === 320 && locale === 'id' && theme === 'dark')
                    );
                    if (capture) await page.screenshot({ path: join(captureDir, locale + '-' + width + '-' + theme + '.png'), fullPage: true, animations: 'disabled' });

                    const prefs = page.locator('#preview-preferences');
                    assert.equal(await prefs.getAttribute('open'), null, 'Preview controls are secondary by default.');
                    if (width >= 1440) {
                        const summary = prefs.locator('summary');
                        await summary.click();
                        const preferenceHeights = await page.locator('#appearance-combobox, #density-combobox, #accent-combobox').evaluateAll(
                            (controls) => controls.map((control) => control.getBoundingClientRect().height),
                        );
                        assert.ok(preferenceHeights.every((height) => height >= 36));
                        assert.equal(new Set(preferenceHeights).size, 1, 'Desktop preference controls should fit on one line.');
                        await summary.click();
                    }
                    const positions = await page.evaluate(() => {
                        const control = document.querySelector('#example-category');
                        const buttons = Array.from(control.form.elements).filter((element) =>
                            element.tagName === 'BUTTON' && ['submit', 'reset'].includes(element.type));
                        return {
                            fields: Array.from(control.form.elements).filter((element) => element.name).map((element) => element.name),
                            buttons: buttons.map((button) => button.type),
                            sameGroup: buttons[0]?.parentElement === buttons[1]?.parentElement,
                            actionHeights: buttons.map((button) => button.getBoundingClientRect().height),
                            triggerType: document.querySelector('#example-category-combobox').type,
                        };
                    });
                    assert.deepEqual(positions.fields, ['category']);
                    assert.deepEqual(positions.buttons, ['reset', 'submit']);
                    assert.ok(positions.sameGroup);
                    assert.equal(positions.triggerType, 'button');
                    assert.ok(positions.actionHeights.every((height) => height >= (width < 768 ? 44 : 36)));

                    await trigger.focus();
                    await trigger.press('ArrowDown');
                    await choices.waitFor();
                    const placeholder = choices.getByRole('option').first();
                    assert.equal(await trigger.getAttribute('data-placeholder'), 'true');
                    assert.equal(await placeholder.getAttribute('aria-selected'), 'false');
                    assert.equal(await placeholder.getAttribute('id'), await trigger.getAttribute('aria-activedescendant'));
                    assert.equal(await choices.locator('[aria-selected="true"]').count(), 0);
                    assert.equal(await placeholder.locator('.ui-select__selected-indicator').evaluate(
                        (indicator) => getComputedStyle(indicator).visibility,
                    ), 'hidden');
                    const popup = await choices.boundingBox();
                    assert.ok(popup.x >= -1 && popup.x + popup.width <= width + 1);
                    if (capture && width === 390) await page.screenshot({ path: join(captureDir, locale + '-' + width + '-' + theme + '-open.png'), animations: 'disabled' });
                    await trigger.press('End');
                    await trigger.press('Enter');
                    assert.equal(await select.inputValue(), 'two');
                    assert.equal(await trigger.getAttribute('data-placeholder'), 'false');
                    await trigger.press('ArrowDown');
                    assert.equal(await choices.locator('[aria-selected="true"]').count(), 1);
                    assert.equal(await choices.locator('[aria-selected="true"] .ui-select__selected-indicator').evaluate(
                        (indicator) => getComputedStyle(indicator).visibility,
                    ), 'visible');
                    await trigger.press('Escape');
                    const reset = page.locator('button[form="example-category-form"][type="reset"]');
                    const submit = page.locator('button[form="example-category-form"][type="submit"]');
                    await reset.click();
                    assert.equal(await select.inputValue(), '');
                    await trigger.focus();
                    await trigger.press('ArrowDown');
                    await trigger.press('End');
                    await trigger.press('Enter');
                    await Promise.all([page.waitForURL('**?category=two'), submit.click()]);
                    assert.equal(await select.inputValue(), 'two');
                    await page.locator('#example-category-result').waitFor();
                    if (capture && width === 1440 && theme === 'light') {
                        await page.screenshot({ path: join(captureDir, 'en-1440-light-applied.png'), animations: 'disabled' });
                    }
                    assert.deepEqual(errors, []);
                    await page.close();
                }
            }
        }

        const optional = await browser.newPage();
        await optional.route('**/__dev/design-system', async (route) => {
            const response = await route.fetch();
            const body = (await response.text()).replace(
                /<select\b(?=[^>]*\bid="example-category")[^>]*>/,
                (tag) => tag.replace(/\srequired(?:="[^"]*")?(?=[\s>])/, ''),
            );
            await route.fulfill({ response, body });
        });
        await optional.goto(previews.en);
        const optionalTrigger = optional.locator('#example-category-combobox');
        await optionalTrigger.press('ArrowDown');
        assert.equal(await optional.locator('#example-category-option-1').getAttribute('aria-selected'), 'true');
        await optional.close();

        const native = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 390, height: 820 } });
        await native.goto(previews.en);
        await native.locator('#example-category').selectOption('two');
        await Promise.all([
            native.waitForURL('**?category=two'),
            native.locator('button[form="example-category-form"][type="submit"]').click(),
        ]);
        await native.close();
        console.log(name + ' ' + browser.version() + ': 20 responsive combinations and native no-JS submission passed.');
    } finally {
        await browser.close();
    }
}

// A temporary local-only Chromium extension uses the real browser zoom API,
// not CSS zoom, viewport spoofing, or CDP pinch scaling.
async function checkBrowserZoom() {
    const dir = mkdtempSync(join(tmpdir(), 'starter-kit-zoom-'));
    let context;
    try {
        const extension = join(dir, 'extension');
        mkdirSync(extension);
        writeFileSync(join(extension, 'manifest.json'), JSON.stringify({
            manifest_version: 3,
            name: 'Starter Kit Local Zoom Test',
            version: '1.0',
            permissions: ['tabs'],
            background: { service_worker: 'worker.js' },
        }));
        writeFileSync(join(extension, 'worker.js'), 'chrome.runtime.onInstalled.addListener(() => {});');
        context = await chromium.launchPersistentContext(join(dir, 'profile'), {
            channel: 'chromium',
            viewport: null,
            args: [
                '--window-size=1280,1000',
                '--disable-extensions-except=' + extension,
                '--load-extension=' + extension,
            ],
        });
        const [worker] = context.serviceWorkers();
        const service = worker || await context.waitForEvent('serviceworker', { timeout: 10000 });
        const page = await context.newPage();
        await page.goto(previews.id);
        await page.locator('#example-category-combobox').waitFor();
        const initial = await page.evaluate(() => ({ width: innerWidth, scale: devicePixelRatio }));
        const zoom = await service.evaluate(async (url) => {
            const target = (await chrome.tabs.query({})).find((candidate) => candidate.url === url);
            if (!target) throw new Error('Local preview tab not found.');
            await chrome.tabs.setZoom(target.id, 4);
            return chrome.tabs.getZoom(target.id);
        }, page.url());
        assert.ok(Math.abs(zoom - 4) < 0.0001, 'Chromium must report 400% browser zoom.');
        await page.waitForFunction((scale) => devicePixelRatio >= scale * 3.9, initial.scale);
        const size = await page.evaluate(() => ({
            inner: innerWidth,
            client: document.documentElement.clientWidth,
            scroll: document.documentElement.scrollWidth,
        }));
        assert.ok(Math.abs(size.inner - initial.width / 4) <= 2);
        assert.ok(size.scroll <= size.client + 1, JSON.stringify(size));
        await page.locator('#example-category-combobox').press('End');
        await page.locator('#example-category-combobox').press('Enter');
        assert.equal(await page.locator('#example-category').inputValue(), 'two');
        console.log('Chromium browser zoom 400%: ' + JSON.stringify(size));
        if (captureDir) await page.screenshot({ path: join(captureDir, 'id-400pct-chromium.png'), animations: 'disabled' });
    } finally {
        await context?.close();
        rmSync(dir, { force: true, recursive: true });
    }
}

(async () => {
    const names = process.env.DESIGN_ZOOM_ONLY === '1' ? [] : (process.env.DESIGN_BROWSERS || 'chromium,firefox,webkit').split(',');
    const failures = [];
    for (const name of names) {
        try {
            await check(name);
        } catch (error) {
            failures.push(name);
            console.error(name, error);
        }
    }
    if (process.env.DESIGN_REAL_ZOOM === '1' || process.env.DESIGN_ZOOM_ONLY === '1') {
        try {
            await checkBrowserZoom();
        } catch (error) {
            failures.push('chromium-real-zoom');
            console.error('chromium-real-zoom', error);
        }
    }
    if (failures.length) process.exitCode = 1;
})();
