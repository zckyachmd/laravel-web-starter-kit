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

function luminance(color) {
    const value = color.trim();
    const channels = /^#[0-9a-f]{6}$/i.test(value)
        ? value.slice(1).match(/../g).map((pair) => Number.parseInt(pair, 16))
        : value.match(/^rgb\(\s*(\d+),\s*(\d+),\s*(\d+)\s*\)$/)?.slice(1).map(Number);
    assert.ok(channels?.length === 3, 'Expected a computed sRGB color: ' + value);
    return channels.reduce((sum, channel, i) => {
        const x = channel / 255;
        return sum + [0.2126, 0.7152, 0.0722][i] * (x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4);
    }, 0);
}

function ratio(a, b) {
    const lightness = [luminance(a), luminance(b)].sort((x, y) => y - x);
    return (lightness[0] + 0.05) / (lightness[1] + 0.05);
}

async function paletteEvidence(browser, name) {
    for (const [mode, locale, width] of [['light', 'en', 1440], ['dark', 'id', 390]]) {
        const page = await browser.newPage({ viewport: { width, height: 820 }, colorScheme: mode, reducedMotion: 'reduce' });
        try {
            await page.goto(previews[locale]);
            const html = page.locator('html');
            const prefs = page.locator('[data-preview-appearance]');
            const trigger = page.locator('#example-category-combobox');
            await trigger.waitFor();
            assert.equal(await html.getAttribute('data-palette'), 'neutral');

            const snapshot = async (palette) => {
                await trigger.press('ArrowDown');
                await page.locator('#example-category-listbox').waitFor();
                await page.waitForFunction(() => {
                    const active = document.querySelector('#example-category-listbox .ui-select__option[data-active]');
                    return active && getComputedStyle(active).outlineStyle === 'solid' && parseFloat(getComputedStyle(active).outlineWidth) >= 2;
                });
                const styles = await page.evaluate(({ mode, palette }) => {
                    const root = getComputedStyle(document.documentElement);
                    const get = (selector) => getComputedStyle(document.querySelector(selector));
                    // Convert computed OKLCH to display sRGB before WCAG 2.x contrast math.
                    const canvas = document.createElement('canvas');
                    canvas.width = canvas.height = 1;
                    const context = canvas.getContext('2d', { willReadFrequently: true, colorSpace: 'srgb' });
                    const rgb = (source) => {
                        const color = source.trim();
                        if (!CSS.supports('color', color) || !context) throw new Error('Unresolved color: ' + source);
                        context.clearRect(0, 0, 1, 1);
                        context.fillStyle = color;
                        context.fillRect(0, 0, 1, 1);
                        const [r, g, b, a] = context.getImageData(0, 0, 1, 1).data;
                        if (a !== 255) throw new Error('Expected opaque sampled color: ' + source);
                        return 'rgb(' + r + ', ' + g + ', ' + b + ')';
                    };
                    const warm = palette === 'sand';
                    const swatch = (name) => rgb(root.getPropertyValue('--ref-' + name));
                    const value = (name) => root.getPropertyValue('--ref-' + name).trim();
                    const mix = (a, share, b) => {
                        const probe = document.createElement('i');
                        probe.hidden = true;
                        probe.style.color = 'color-mix(in oklab, ' + value(a) + ' ' + share + '%, ' + value(b) + ')';
                        if (!probe.style.color) throw new Error('Unresolved swatch mix: ' + a + '/' + b);
                        document.body.append(probe);
                        try { return rgb(getComputedStyle(probe).color); }
                        finally { probe.remove(); }
                    };
                    const token = (name) => rgb(root.getPropertyValue('--' + name));
                    return {
                        mode: root.colorScheme,
                        expectedSurfaces: mode === 'light'
                            ? (warm ? [mix('neutral-100', 70, 'amber-50'), mix('white', 70, 'amber-50'), swatch('white')]
                                : [swatch('slate-100'), swatch('slate-50'), swatch('white')])
                            : (warm ? [mix('neutral-950', 80, 'stone-950'), mix('neutral-900', 80, 'stone-900'), mix('neutral-800', 75, 'stone-800')]
                                : [swatch('slate-950'), swatch('slate-900'), swatch('slate-800')]),
                        expectedOutline: swatch((warm ? 'neutral' : 'slate') + (mode === 'light' ? '-500' : '-400')),
                        ring: token('ring'),
                        canvas: rgb(get('[data-design-showcase]').backgroundColor),
                        text: rgb(get('[data-design-showcase]').color),
                        panel: rgb(get('[data-preview-panel]').backgroundColor),
                        overlay: rgb(getComputedStyle(document.querySelector('#example-category-listbox').parentElement).backgroundColor),
                        input: rgb(get('#example-name').backgroundColor),
                        outline: rgb(get('#example-name').borderTopColor),
                        focus: rgb(get('#example-category-listbox .ui-select__option[data-active]').outlineColor),
                        help: rgb(get('#example-category-help').color),
                        action: rgb(get('button[form="example-category-form"][type="submit"]').backgroundColor),
                        actionText: rgb(get('button[form="example-category-form"][type="submit"]').color),
                        status: ['danger', 'success', 'warning', 'info'].map((name) => [
                            token(name), token(name + '-foreground'), token(name + '-subtle'), token(name + '-subtle-foreground'),
                        ]),
                        scroll: document.documentElement.scrollWidth,
                    };
                }, { mode, palette });
                assert.equal(styles.mode, mode);
                assert.equal(new Set([styles.canvas, styles.panel, styles.overlay]).size, 3);
                assert.deepEqual([styles.canvas, styles.panel, styles.overlay], styles.expectedSurfaces);
                assert.equal(styles.outline, styles.expectedOutline);
                if (palette === 'sand') {
                    for (const surface of [styles.canvas, styles.panel]) {
                        const [r, g, b] = surface.match(/\d+/g).map(Number);
                        if (mode === 'light') {
                            assert.ok(r >= g && g > b && r >= 245 && r - b <= 13, 'Warm White needs a near-white tint: ' + surface);
                        } else {
                            assert.ok(Math.max(r, g, b) - Math.min(r, g, b) <= 4, 'Warm White dark must stay near-neutral: ' + surface);
                        }
                    }
                }
                assert.equal(styles.scroll, width);
                const minima = [ratio(styles.text, styles.canvas), ratio(styles.help, styles.panel),
                    Math.min(ratio(styles.outline, styles.input), ratio(styles.outline, styles.canvas)), Math.min(ratio(styles.ring, styles.overlay), ratio(styles.ring, styles.panel))];
                assert.ok(minima[0] >= 4.5 && minima[1] >= 4.5 && minima[2] >= 3 && minima[3] >= 3,
                    mode + '/' + palette + ' contrast ' + JSON.stringify(minima));
                assert.ok(ratio(styles.actionText, styles.action) >= 4.5, 'Primary action text contrast');
                for (const [fill, text, subtle, subtleText] of styles.status) {
                    assert.ok(ratio(fill, text) >= 4.5 && ratio(subtle, subtleText) >= 4.5,
                        mode + '/' + palette + ' status contrast ' + JSON.stringify([fill, text, subtle, subtleText]));
                }
                if (name === 'chromium' && captureDir) {
                    const accent = await html.getAttribute('data-accent');
                    const tag = accent === 'zinc' ? '' : '-' + accent;
                    await page.screenshot({ path: join(captureDir, 'palette-' + (palette === 'sand' ? 'warm-white' : palette) + '-' + mode + tag + '.png'), animations: 'disabled' });
                }
                await trigger.press('Escape');
                console.log(name + ' palette ' + mode + ' ' + palette + ' ' + JSON.stringify({ ...styles, contrast: minima }));
                return styles;
            };
            const neutral = await snapshot('neutral');
            await prefs.click();
            const palette = page.locator('#palette-combobox');
            await palette.press('End');
            await palette.press('Enter');
            await page.waitForFunction(() => document.documentElement.dataset.palette === 'sand');
            await prefs.click();
            const sand = await snapshot('sand');
            for (const role of ['canvas', 'panel']) assert.notEqual(sand[role], neutral[role]);
            if (mode === 'dark') assert.notEqual(sand.overlay, neutral.overlay);
            assert.equal(sand.action, neutral.action, 'Changing surface palette must preserve the accent.');
            assert.deepEqual(sand.status, neutral.status, 'Changing surface palette must preserve status colors.');

            await prefs.click();
            const accent = page.locator('#accent-combobox');
            await accent.press('End');
            await accent.press('Enter');
            await page.waitForFunction(() => document.documentElement.dataset.accent === 'amber');
            assert.equal(await html.getAttribute('data-palette'), 'sand');
            await page.waitForFunction((scheme) => {
                const action = document.querySelector('button[form="example-category-form"][type="submit"]');
                const root = getComputedStyle(document.documentElement);
                const reference = root.getPropertyValue(scheme === 'light' ? '--ref-amber-800' : '--ref-amber-300').trim();
                const primary = root.getPropertyValue('--primary').trim();
                return CSS.supports('color', primary) && primary === reference && CSS.supports('color', getComputedStyle(action).backgroundColor);
            }, mode);
            await prefs.click();
            const amber = await snapshot('sand');
            assert.equal(amber.canvas, sand.canvas, 'Changing accent must not change canvas.');
            assert.deepEqual(amber.status, sand.status, 'Changing accent must not change status colors.');
            assert.notEqual(amber.action, sand.action);
            assert.notEqual(amber.ring, sand.ring);

            await page.reload();
            assert.equal(await html.getAttribute('data-palette'), 'sand');
            await prefs.click();
            await page.waitForFunction(() => document.querySelector('#palette').value === 'sand');
            const appearance = page.locator('#appearance-combobox');
            const opposite = mode === 'light' ? 'dark' : 'light';
            await appearance.click();
            await page.locator(mode === 'light' ? '#appearance-option-3' : '#appearance-option-2').click();
            assert.equal(await html.getAttribute('data-theme'), opposite);
            assert.equal(await html.evaluate((root) => getComputedStyle(root).colorScheme), opposite);
            await appearance.click();
            await page.locator('#appearance-option-1').click();
            assert.equal(await html.getAttribute('data-theme'), 'system');
            assert.equal(await html.evaluate((root) => getComputedStyle(root).colorScheme), mode);
            await page.emulateMedia({ colorScheme: opposite });
            assert.equal(await html.evaluate((root) => getComputedStyle(root).colorScheme), opposite);
            await page.emulateMedia({ colorScheme: mode });

            await page.evaluate(() => localStorage.setItem('starter-kit:palette', 'unregistered'));
            await page.reload();
            assert.equal(await html.getAttribute('data-palette'), 'neutral');
        } finally {
            await page.close();
        }
    }
}

async function checkExternalFont(browser, name) {
    const page = await browser.newPage({ viewport: { width: 390, height: 820 }, reducedMotion: 'reduce' });
    let unblock;
    let observed = false;
    const waitForRelease = new Promise((resolve) => { unblock = resolve; });
    const responses = new Map();
    page.on('response', (response) => {
        if (response.request().resourceType() === 'font') responses.set(response.url(), response);
    });
    try {
        await page.addInitScript(() => {
            window.previewFontShifts = null;
            if (!PerformanceObserver.supportedEntryTypes?.includes('layout-shift')) return;
            window.previewFontShifts = [];
            const observer = new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) {
                    if (!entry.hadRecentInput) window.previewFontShifts.push(entry.value);
                }
            });
            observer.observe({ type: 'layout-shift', buffered: true });
        });
        await page.route('https://fonts.gstatic.com/**', async (route) => {
            observed = true;
            await waitForRelease;
            await route.continue();
        });
        await page.goto(previews.id, { waitUntil: 'domcontentloaded' });
        await page.locator('#workspace-heading').waitFor();
        await page.locator('#example-category-combobox').waitFor();
        await page.evaluate(() => new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve))));
        assert.ok(observed, 'The external variable font must be requested.');
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), 390);
        assert.equal(await page.evaluate(() =>
            Array.from(document.fonts).some((face) => face.family.includes('Plus Jakarta Sans') && face.status === 'loaded')
        ), false, 'The form must be usable before the font arrives.');
        const fallback = await page.locator('#workspace-heading').boundingBox();
        assert.ok(fallback && fallback.width > 0 && fallback.height > 0);
        await page.evaluate(() => { if (window.previewFontShifts) window.previewFontShifts.length = 0; });
        unblock();
        await page.evaluate(() => document.fonts.ready.then(() => true));
        await page.waitForFunction(() =>
            Array.from(document.fonts).some((face) => face.family.includes('Plus Jakarta Sans') && face.status === 'loaded')
        );
        await page.evaluate(() => new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve))));
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), 390);
        assert.ok(responses.size > 0, 'The workspace should fetch a font.');
        let bytes = 0;
        for (const [url, response] of responses) {
            assert.equal(new URL(url).origin, 'https://fonts.gstatic.com');
            bytes += (await response.body()).length;
        }
        assert.ok(bytes > 0);
        const cls = await page.evaluate(() => window.previewFontShifts?.reduce((sum, value) => sum + value, 0) ?? null);
        if (cls !== null) assert.ok(cls <= 0.05, 'Layout shift after the external font swap: ' + cls);
        console.log(name + ' external font ' + JSON.stringify({ bytes, cls, fallbackLayoutPresent: true }));
        if (name === 'chromium' && captureDir) {
            await page.screenshot({ path: join(captureDir, 'palette-font-loaded-id.png'), animations: 'disabled' });
        }
    } finally {
        unblock();
        await page.close();
    }
}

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
                    await page.evaluate(() => document.fonts.ready.then(() => true));
                    const select = page.locator('#example-category');
                    const trigger = page.locator('#example-category-combobox');
                    await trigger.waitFor();
                    assert.equal(await page.locator('html').getAttribute('lang'), locale);
                    assert.equal(await page.locator('html').getAttribute('data-density'), density);
                    assert.equal(await page.locator('html').getAttribute('data-accent'), accent);
                    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width);
                    assert.equal(await page.evaluate(() => getComputedStyle(document.documentElement).colorScheme), theme);

                    const type = await page.evaluate(() => {
                        const style = (selector) => getComputedStyle(document.querySelector(selector));
                        return {
                            family: style('html').fontFamily,
                            body: style('body').fontSize,
                            title: style('#workspace-heading').fontSize,
                            label: style('label[for="example-category"]').fontSize,
                            help: style('#example-category-help').fontSize,
                            value: style('#example-category-combobox').fontSize,
                            fieldGap: style('#example-category-form').rowGap,
                            sectionGap: style('main').rowGap,
                        };
                    });
                    assert.match(type.family, /^[\x22']?Plus Jakarta Sans[\x22']?,\s*system-ui,/);
                    delete type.family;
                    const narrow = width <= 640;
                    assert.deepEqual(type, {
                        body: '15px', title: narrow ? '24px' : '26px', label: '14px', help: '13px',
                        value: narrow ? '16px' : '14px', fieldGap: '6px', sectionGap: narrow ? '24px' : '32px',
                    });
                    const frame = await page.locator('main').evaluate((el) => {
                        const css = getComputedStyle(el);
                        const root = getComputedStyle(document.documentElement);
                        const subtext = getComputedStyle(document.querySelector('#workspace-heading + *'));
                        const label = getComputedStyle(document.querySelector('#preview-preferences-title'));
                        return [css.maxWidth, css.paddingInlineStart, subtext.maxWidth, label.fontSize, label.lineHeight, root.getPropertyValue('--measure-reading').trim()];
                    });
                    assert.deepEqual(frame.slice(0, 2), ['1024px', width < 640 ? '16px' : width < 1024 ? '24px' : '32px']);
                    assert.notEqual(frame[2], 'none', 'Page copy uses the reading measure.');
                    assert.equal(frame[5], '65ch');
                    assert.equal(frame[3], type.label, 'Disclosure text follows the label type role.');
                    assert.ok(Math.abs(parseFloat(frame[4]) - 19.6) < 0.02);
                    const choices = page.locator('#example-category-listbox');
                    const capture = name === 'chromium' && captureDir && (
                        (width === 1440 && locale === 'en') ||
                        (width === 390 && locale === 'id') ||
                        (width === 320 && locale === 'id' && theme === 'dark')
                    );
                    if (capture) await page.screenshot({ path: join(captureDir, locale + '-' + width + '-' + theme + '.png'), fullPage: true, animations: 'disabled' });

                    const prefs = page.locator('#preview-preferences');
                    assert.equal(await prefs.isVisible(), false, 'Preview controls are secondary by default.');
                    if (width >= 1440) {
                        const headerAction = page.locator('[data-preview-appearance]');
                        await headerAction.click();
                        const preferenceHeights = await page.locator('#appearance-combobox, #density-combobox, #palette-combobox, #accent-combobox').evaluateAll(
                            (controls) => controls.map((control) => control.getBoundingClientRect().height),
                        );
                        assert.ok(preferenceHeights.every((height) => height >= 36));
                        assert.equal(new Set(preferenceHeights).size, 1, 'Desktop preference controls use consistent height.');
                        await headerAction.click();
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
                    const radii = await page.evaluate(() => {
                        const corner = (node) => getComputedStyle(node).borderTopLeftRadius;
                        const list = document.querySelector('#example-category-listbox');
                        return {
                            panel: corner(document.querySelector('[data-preview-panel]')),
                            field: corner(document.querySelector('#example-category-combobox')),
                            action: corner(document.querySelector('button[form="example-category-form"][type="submit"]')),
                            dropdown: corner(list.parentElement),
                            option: corner(list.querySelector('[role="option"]')),
                        };
                    });
                    assert.deepEqual(radii, { panel: '20px', field: '12px', action: '12px', dropdown: '16px', option: '12px' });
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

                    // The active option is only a preview until the user confirms it.
                    // Tab must move focus and clear the popup without changing the form value.
                    await trigger.press('Home');
                    await choices.waitFor();
                    const uncommitted = await trigger.getAttribute('aria-activedescendant');
                    assert.ok(uncommitted && uncommitted !== await choices.locator('[aria-selected="true"]').getAttribute('id'));
                    await page.keyboard.press('Tab');
                    await choices.waitFor({ state: 'hidden' });
                    assert.equal(await trigger.evaluate((el) => document.activeElement === el), false);
                    assert.equal(await trigger.getAttribute('aria-expanded'), 'false');
                    assert.equal(await trigger.getAttribute('aria-activedescendant'), null);
                    assert.equal(await choices.locator('[data-active]').count(), 0);
                    assert.equal(await select.inputValue(), 'two');

                    // Dismissing with an outside click follows the same rule.
                    await trigger.press('Home');
                    await choices.waitFor();
                    await page.locator('#workspace-heading').click();
                    await choices.waitFor({ state: 'hidden' });
                    assert.equal(await trigger.getAttribute('aria-activedescendant'), null);
                    assert.equal(await select.inputValue(), 'two');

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

        await paletteEvidence(browser, name);
        await checkExternalFont(browser, name);
        if (name === 'chromium') {
            const blocked = await browser.newPage({ viewport: { width: 390, height: 820 }, reducedMotion: 'reduce' });
            try {
                await blocked.route('https://fonts.gstatic.com/**', (route) => route.abort());
                await blocked.goto(previews.id);
                await blocked.evaluate(() => document.fonts.ready.then(() => true));
                assert.equal(await blocked.evaluate(() =>
                    Array.from(document.fonts).some((face) => face.family.includes('Plus Jakarta Sans') && face.status === 'loaded')
                ), false);
                assert.equal(await blocked.evaluate(() => document.documentElement.scrollWidth), 390);
                const trigger = blocked.locator('#example-category-combobox');
                await trigger.press('End');
                await trigger.press('Enter');
                assert.equal(await blocked.locator('#example-category').inputValue(), 'two');
                console.log('Chromium font blocked: fallback and keyboard passed at 390px.');
            } finally {
                await blocked.close();
            }
        }

        const largeText = await browser.newPage({ viewport: { width: 390, height: 820 }, reducedMotion: 'reduce' });
        try {
            // Serve the test-only scale through a same-origin stylesheet so the
            // application CSP and engine style update timing stay representative.
            await largeText.route('**/__fixture-m02-text-scale.css', (route) => route.fulfill({
                contentType: 'text/css',
                body: 'html { font-size: 200% !important; }',
            }));
            await largeText.route('**/__dev/design-system', async (route) => {
                const response = await route.fetch();
                const body = (await response.text()).replace(
                    '</head>',
                    '<link rel="stylesheet" href="/__fixture-m02-text-scale.css"></head>',
                );
                await route.fulfill({ response, body });
            });
            await largeText.goto(previews.id);
            const trigger = largeText.locator('#example-category-combobox');
            await trigger.waitFor();
            await largeText.waitForFunction(() => getComputedStyle(document.documentElement).fontSize === '32px');
            const reflow = await largeText.evaluate(() => ({
                root: getComputedStyle(document.documentElement).fontSize,
                width: document.documentElement.clientWidth,
                scroll: document.documentElement.scrollWidth,
            }));
            assert.equal(reflow.root, '32px');
            assert.ok(reflow.scroll <= reflow.width + 1, '200% text scaling must not introduce horizontal page overflow: ' + JSON.stringify(reflow));
            await trigger.press('End');
            await trigger.press('Enter');
            assert.equal(await largeText.locator('#example-category').inputValue(), 'two');
            if (name === 'chromium' && captureDir) {
                await largeText.screenshot({ path: join(captureDir, 'palette-text-200-id.png'), animations: 'disabled' });
            }
            console.log(name + ' text scale 200% ' + JSON.stringify(reflow));
        } finally {
            await largeText.close();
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
        const trigger = page.locator('#example-category-combobox');
        await trigger.scrollIntoViewIfNeeded();
        await trigger.press('End');
        await page.locator('#example-category-listbox').waitFor();
        await trigger.press('Enter');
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
