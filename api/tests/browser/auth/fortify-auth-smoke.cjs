const assert = require('node:assert/strict');
const { createHmac } = require('node:crypto');
const { mkdir } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium, firefox, webkit } = require('playwright');

const entry = process.env.AUTH_BROWSER_ORIGIN;
const enabled = process.env.AUTH_BROWSER_ENABLED_ORIGIN;
const password = process.env.AUTH_BROWSER_PASSWORD;
const mailbox = process.env.AUTH_BROWSER_MAIL_ORIGIN;
const browserAlias = (engine) => 'browser-audit-' + engine;
const browserEmail = (engine) => browserAlias(engine) + '@example.test';

for (const url of [entry, enabled, mailbox]) {
    assert.match(url ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/, 'Auth smoke must use a loopback-only isolated app');
}
assert.ok(password && password.length >= 12);

async function open(browser, origin) {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 } });
    await context.route('**/*', (route) => route.request().url().startsWith(origin + '/') ? route.continue() : route.abort());
    return { context, page: await context.newPage() };
}

async function captureProfile(page, engine, name, options = {}) {
    const directory = process.env.ACCOUNT_SCREENSHOT_DIR;
    if (engine !== 'chromium' || !directory || process.env.CI === 'true') return;
    await mkdir(directory, { recursive: true });
    await page.evaluate(() => document.fonts.ready);
    await page.screenshot({ path: join(directory, name + '.png'), fullPage: true, animations: 'disabled', ...options });
}

async function measureProfileEdit(profile) {
    return profile.evaluate((form) => {
        const rect = (element) => {
            const { left, top, right, width, height } = element.getBoundingClientRect();
            return { left, top, right, width, height };
        };
        const footer = form.querySelector('[data-profile-actions]');
        const headings = [...form.closest('[data-account-profile]').querySelector('[data-profile-heading]').children];
        const inputs = ['name', 'username', 'email', 'current_password'].map((name) => {
            const input = form.querySelector('[name="' + name + '"]');
            return rect(input.closest('.ui-password-input') ?? input);
        });
        return {
            headings: headings.map(rect),
            panel: rect(form.closest('.account-profile-edit-card')),
            inputs,
            footer: rect(footer),
            actions: Array.from(footer.children, rect),
        };
    });
}

async function authTopbarPreferences(browser, origin) {
    const { context, page } = await open(browser, origin);
    try {
        await page.setViewportSize({ width: 320, height: 720 });
        await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce' });
        await page.goto(origin + '/login');
        const menu = page.locator('[data-auth-language]');
        const trigger = menu.locator('summary');
        const theme = page.locator('[data-ui-appearance]');
        await trigger.click();
        await menu.getByRole('link', { name: 'English' }).click();
        await page.waitForURL(origin + '/login?lang=en');
        await page.getByRole('heading', { name: 'Sign in', exact: true }).waitFor();
        assert.equal(await page.locator('html').getAttribute('lang'), 'en');

        await trigger.click();
        await menu.getByRole('link', { name: 'English' }).focus();
        await page.keyboard.press('Escape');
        assert.equal(await menu.evaluate((element) => element.open), false);
        assert.equal(await trigger.evaluate((element) => document.activeElement === element), true);

        await theme.click();
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
        await page.locator('.auth-footer a[href$="/register"]').click();
        await page.getByRole('heading', { name: 'Create an account', exact: true }).waitFor();
        assert.equal(await page.locator('html').getAttribute('lang'), 'en');
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));

        await trigger.click();
        await menu.getByRole('link', { name: 'Bahasa Indonesia' }).click();
        await page.getByRole('heading', { name: 'Buat akun', exact: true }).waitFor();
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
        await page.goto(origin + '/');
        assert.equal(await page.locator('[data-ui-appearance]').count(), 0);
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
    } finally {
        await context.close();
    }
}

async function accountAvatar(page, engine) {
    if (engine !== 'chromium') return;

    await page.setViewportSize({ width: 320, height: 760 });
    await page.emulateMedia({ colorScheme: 'dark', reducedMotion: 'reduce' });
    await page.goto(entry + '/account/profile');
    const actions = page.locator('[data-account-profile-actions] a');
    assert.equal(await actions.count(), 2);
    assert.ok(await actions.evaluateAll((links) => links.every((link) => link.getBoundingClientRect().height >= 44)));
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    await page.getByRole('link', { name: 'Kelola foto', exact: true }).click();
    const dialog = page.getByRole('dialog', { name: 'Kelola foto', exact: true });
    await dialog.waitFor();
    assert.equal(await dialog.getAttribute('closedby'), 'closerequest');
    await page.waitForFunction(() => document.activeElement?.matches('dialog[open] [data-overlay-close]'));
    await page.keyboard.press('Tab');
    assert.equal(await dialog.locator('#account-avatar-photo').evaluate((input) => document.activeElement === input), true);
    await page.keyboard.press('Shift+Tab');
    assert.equal(await dialog.locator('[data-overlay-close]').evaluate((button) => document.activeElement === button), true);
    await page.mouse.click(3, 3);
    assert.equal(await dialog.isVisible(), true);
    assert.ok(await dialog.evaluate((element) => element.scrollWidth <= element.clientWidth + 1));
    await page.setViewportSize({ width: 390, height: 928 });
    await captureProfile(page, engine, 'account-avatar-manage-mobile-dark');

    const sample = await page.evaluate(() => {
        const canvas = document.createElement('canvas');
        canvas.width = 96;
        canvas.height = 96;
        const pen = canvas.getContext('2d');
        pen.fillStyle = '#263844';
        pen.fillRect(0, 0, 96, 96);
        pen.fillStyle = '#ecd2a2';
        pen.beginPath();
        pen.arc(52, 43, 26, 0, Math.PI * 2);
        pen.fill();
        pen.fillStyle = '#747f67';
        pen.beginPath();
        pen.ellipse(39, 81, 48, 20, -.28, 0, Math.PI * 2);
        pen.fill();
        return canvas.toDataURL('image/png').split(',')[1];
    });
    await dialog.locator('#account-avatar-photo').setInputFiles({ name: 'fixture.png', mimeType: 'image/png', buffer: Buffer.from(sample, 'base64') });
    await dialog.getByRole('button', { name: 'Simpan foto', exact: true }).click();
    await page.getByText('Foto profil diperbarui.', { exact: true }).waitFor();
    const image = page.locator('[data-account-profile-photo] [data-ui-avatar-image]');
    const source = await image.getAttribute('src');
    await page.reload();
    const result = await page.request.get(source);
    assert.equal(result.status(), 200);
    assert.match(result.headers()['cache-control'], /no-store/);
    await page.waitForFunction(() => document.querySelector('[data-account-profile-photo] img')?.naturalWidth === 96);
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    await captureProfile(page, engine, 'account-avatar-saved-mobile-dark');
    await page.setViewportSize({ width: 1440, height: 958 });
    await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce' });
    await page.getByRole('link', { name: 'Kelola foto', exact: true }).click();
    await dialog.waitFor();
    await captureProfile(page, engine, 'account-avatar-manage-desktop-light');
    await dialog.getByRole('link', { name: 'Hapus foto', exact: true }).click();
    const confirm = page.getByRole('alertdialog', { name: 'Hapus foto profil?', exact: true });
    await confirm.waitFor();
    await page.waitForFunction(() => document.activeElement?.matches('dialog[open] [data-overlay-cancel]'));
    await captureProfile(page, engine, 'account-avatar-remove-confirm-desktop');
    await confirm.getByRole('button', { name: 'Hapus foto', exact: true }).click();
    await page.getByText('Foto profil dihapus.', { exact: true }).waitFor();
    assert.equal(await image.count(), 0);
    assert.equal((await page.request.get(source)).status(), 404);
    await page.setViewportSize({ width: 390, height: 928 });
}

async function accountPreferences(browser, page, engine) {
    await page.evaluate(() => localStorage.setItem('starter-kit:appearance', 'light'));
    await page.emulateMedia({ colorScheme: 'dark', reducedMotion: 'reduce' });
    await page.setViewportSize({ width: 390, height: 928 });
    await page.goto(entry + '/account/preferences');
    const form = page.locator('[data-account-preferences-form]');
    await form.waitFor();
    if (engine === 'chromium') {
        await page.setViewportSize({ width: 1440, height: 958 });
        await captureProfile(page, engine, 'account-preferences-desktop-inherited');
        await page.setViewportSize({ width: 390, height: 928 });
    }
    const selectLocale = form.locator('[data-ui-select]').filter({ has: page.locator('#preferences-locale') });
    const selectZone = form.locator('[data-ui-select]').filter({ has: page.locator('#preferences-timezone') });
    const zoneInput = selectZone.getByRole('combobox');
    await zoneInput.focus();
    await page.keyboard.press('ArrowDown');
    await zoneInput.fill('Asia/Jakarta');
    await page.locator('#preferences-timezone-listbox').getByRole('option', { name: 'Asia/Jakarta', exact: true }).waitFor({ timeout: 5000 });
    await page.keyboard.press('Enter');
    assert.equal(await form.locator('#preferences-timezone').inputValue(), 'Asia/Jakarta');
    await selectLocale.getByRole('combobox').click();
    await page.locator('#preferences-locale-listbox').getByRole('option', { name: 'English', exact: true }).click({ timeout: 5000 });
    await form.locator('[data-theme-choice="dark"]').click();
    await form.getByRole('button', { name: 'Simpan preferensi', exact: true }).click();
    await page.getByText('Preferences saved.', { exact: true }).waitFor();
    assert.equal(await page.locator('html').getAttribute('lang'), 'en');
    assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
    await captureProfile(page, engine, 'account-preferences-mobile-dark');
    await page.setViewportSize({ width: 320, height: 760 });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    await page.setViewportSize({ width: 1440, height: 958 });

    const device = page.locator('[data-account-device]');
    if (engine === 'chromium') {
        const layout = await device.evaluate((element) => {
            const bounds = element.getBoundingClientRect();
            const tile = document.querySelector('.account-theme-choice');
            const thumbnail = tile.querySelector('.account-theme-thumbnail');
            return {
                viewportHeight: innerHeight,
                deviceTop: bounds.top,
                deviceBottom: bounds.bottom,
                themeTileHeight: tile.getBoundingClientRect().height,
                thumbnailInset: thumbnail.getBoundingClientRect().top - tile.getBoundingClientRect().top,
            };
        });
        console.log('Account preferences desktop layout: ' + JSON.stringify(layout));
    }
    await captureProfile(page, engine, 'account-preferences-desktop-dark');
    await device.getByRole('combobox').click();
    await page.locator('#preferences-density-listbox').getByRole('option', { name: 'Compact', exact: true }).click();
    const sidebar = device.getByRole('button', { name: 'Sidebar', exact: true });
    await sidebar.click();
    // A fresh tab shares the browser preference but cannot read the outgoing DOM.
    const fresh = await page.context().newPage();
    try {
        await fresh.setViewportSize(page.viewportSize());
        const shellModule = /\/assets\/admin-[^/]+\.js$/;
        let allowModule;
        const blocked = new Promise((resolve) => { allowModule = resolve; });
        await fresh.route(shellModule, async (route) => {
            await blocked;
            await route.continue();
        });
        const breadcrumb = fresh.locator('p.app-shell-topbar__crumb');
        let breadcrumbBefore;
        try {
            await Promise.all([
                fresh.waitForRequest(shellModule),
                fresh.goto(page.url(), { waitUntil: 'commit' }),
            ]);
            await fresh.waitForFunction(() => {
                const rail = document.getElementById('workspace-sidebar');
                return rail && getComputedStyle(rail).position === 'sticky';
            });
            assert.equal(await fresh.locator('#workspace-sidebar').evaluate((rail) => rail.offsetWidth), 76);
            breadcrumbBefore = (await breadcrumb.boundingBox()).x;
            assert.equal(await fresh.locator('[data-app-shell]').getAttribute('data-shell-ready'), null);
        } finally {
            allowModule();
        }
        await fresh.locator('[data-app-shell][data-shell-ready]').waitFor();
        assert.ok(Math.abs((await breadcrumb.boundingBox()).x - breadcrumbBefore) < 1, 'Breadcrumb must not jump when the toolbar initializes');
    } finally {
        await fresh.close();
    }
    assert.equal(await page.locator('html').getAttribute('data-density'), 'compact');
    assert.equal(await sidebar.getAttribute('aria-pressed'), 'true');

    const second = await open(browser, entry);
    try {
        await second.page.goto(entry + '/login?lang=id');
        const login = second.page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name="login"]').fill(browserAlias(engine));
        await login.locator('[name="password"]').fill(password);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await second.page.waitForURL(entry + '/dashboard');
        assert.equal(await second.page.locator('html').getAttribute('data-theme'), 'dark');
        assert.equal(await second.page.locator('html').getAttribute('lang'), 'en');
        const raw = await second.context.request.get(entry + '/account/preferences?lang=id');
        assert.match(await raw.text(), /<html lang="en" data-theme="dark"/);
        assert.notEqual(await second.page.locator('html').getAttribute('data-density'), 'compact');
        assert.equal(await second.page.locator('html').getAttribute('data-shell-collapsed'), null);
    } finally {
        await second.context.close();
    }

    const quickSaved = page.waitForResponse((response) => response.url().endsWith('/account/preferences/appearance') && response.status() === 204);
    await page.locator('.app-shell-topbar [data-shell-appearance]').click();
    await quickSaved;
    await page.reload();
    assert.equal(await page.locator('html').getAttribute('data-theme'), 'light');
    assert.equal(await form.locator('#preferences-timezone').inputValue(), 'Asia/Jakarta');

    await captureProfile(page, engine, 'account-preferences-desktop-light');

    await form.getByRole('button', { name: 'Use app defaults', exact: true }).click();
    await page.getByText('Bawaan aplikasi dipulihkan.', { exact: true }).waitFor();
    assert.equal(await page.locator('html').getAttribute('data-theme'), 'system');
    assert.equal(await page.locator('html').getAttribute('lang'), 'id');
    assert.equal(await page.locator('html').getAttribute('data-density'), 'compact');
    assert.equal(await sidebar.getAttribute('aria-pressed'), 'true');
    await sidebar.click();
    await device.getByRole('combobox').click();
    await page.locator('#preferences-density-listbox').getByRole('option', { name: 'Nyaman', exact: true }).click();
}

async function signInAndOut(browser, engine) {
    const { context, page } = await open(browser, entry);
    try {
        const guest = await context.request.get(entry + '/dashboard', { maxRedirects: 0 });
        assert.equal(guest.status(), 302);
        assert.equal(new URL(guest.headers().location, entry).pathname, '/login');

        await page.goto(entry + '/dashboard');
        await page.waitForURL(entry + '/login');
        await page.locator("#auth-title[data-auth-intro-ready]").first().waitFor({ state: 'visible', timeout: 10000 });
        const login = page.locator('form.auth-form[action$="/login"]');
        assert.equal(await login.locator('[name="_token"]').count(), 1);
        try {
            await login.locator('[data-auth-text-field="login"]:not([hidden]) input').waitFor({ timeout: 10000 });
        } catch (error) {
            const state = await login.evaluate((form) => {
                const native = form.querySelector('[data-auth-field-fallback] input[name=login]');
                const mount = form.querySelector('[data-auth-text-field=login]');
                return {
                    native: !!native,
                    mount: !!mount,
                    hidden: mount?.hidden,
                    nativeFocus: native === document.activeElement,
                    valueModified: native ? native.value !== native.defaultValue : false,
                    required: native?.required,
                    type: native?.type,
                    autocompleteAttribute: native?.getAttribute('autocomplete'),
                    hasForm: !!native?.form,
                };
            });
            throw new Error('Identity pilot did not mount: ' + JSON.stringify(state), { cause: error });
        }
        assert.equal(await page.getByRole('link', { name: 'Daftar', exact: true }).count(), 0);
        assert.equal((await context.request.get(entry + '/register', { maxRedirects: 0 })).status(), 404);

        await login.locator('[name="login"]').fill(browserAlias(engine));
        await login.locator('[name="password"]').fill('invalid-test-value');
        await login.locator('[data-auth-submit]:not([hidden]) button[type="submit"]').waitFor({ timeout: 10000 });
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        const invalidLogin = login.locator('#auth-login');
        const loginError = login.locator('#auth-login-error');
        await loginError.waitFor();
        assert.equal(await invalidLogin.getAttribute('aria-invalid'), 'true');
        assert.ok((await invalidLogin.getAttribute('aria-describedby')).split(/\s+/).includes('auth-login-error'));
        assert.equal(new URL(page.url()).pathname, '/login');
        assert.equal(await page.locator('[data-app-shell]').count(), 0);

        await login.locator('[name="login"]').fill(browserAlias(engine));
        await login.locator('[name="password"]').fill(password);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(entry + '/dashboard');
        await page.locator('[data-app-shell]').waitFor();
        await page.locator('[data-shell-dialog-ready]').waitFor();

        await page.locator('.app-shell-account-menu > summary').click();
        await page.getByRole('link', { name: 'Profil', exact: true }).click();
        await page.waitForURL(entry + '/account/profile');
        assert.equal(await page.locator('[data-account-profile-edit]').count(), 0);
        await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce' });
        await page.setViewportSize({ width: 1440, height: 958 });
        await page.getByRole('link', { name: 'Edit profil', exact: true }).click();
        await page.waitForURL(entry + '/account/profile/edit');
        assert.equal(await page.getByRole('link', { name: 'Kembali ke profil', exact: true }).getAttribute('href'), entry + '/account/profile');
        const profile = page.locator('[data-account-profile-edit]');
        assert.equal(await profile.locator('[name="_token"]').count(), 1);
        assert.equal(await profile.locator('[name="_method"]').getAttribute('value'), 'PUT');
        assert.equal(await profile.locator('[name="current_password"]').inputValue(), '');
        const geometry = await page.locator('[data-profile-heading]').evaluate((element) => {
            const [back, title, subtitle] = Array.from(element.children, (child) => child.getBoundingClientRect());
            const column = element.closest('[data-account-profile]').getBoundingClientRect();
            const area = element.closest('main').getBoundingClientRect();
            const titleSize = parseFloat(getComputedStyle(element.querySelector('h1')).fontSize);
            return {
                titleSize,
                viewportWidth: window.innerWidth,
                viewportHeight: window.innerHeight,
                desktopTypography: matchMedia('(width >= 40rem)').matches,
                width: column.width,
                centerGap: Math.abs((column.left + column.right - area.left - area.right) / 2),
                aligned: Math.abs(back.left - title.left) < 1 && Math.abs(title.left - subtitle.left) < 1,
                stacked: back.bottom <= title.top && title.bottom <= subtitle.top,
            };
        });
        const desktopForm = await measureProfileEdit(profile);
        if (engine === 'chromium') {
            const typography = await page.evaluate(() => ({
                family: getComputedStyle(document.body).fontFamily,
                rootFontSize: getComputedStyle(document.documentElement).fontSize,
                profileStylesheet: Array.from(document.styleSheets).some((sheet) => /\/profile(?:-[^/]+)?\.css(?:$|\?)/.test(sheet.href ?? '')),
                plusJakartaLoaded: Array.from(document.fonts).some((face) => face.family.includes('Plus Jakarta Sans') && face.status === 'loaded'),
            }));
            console.log('Account profile desktop layout: ' + JSON.stringify({ ...geometry, ...typography, form: desktopForm }));
        }
        await captureProfile(page, engine, 'account-profile-edit-desktop');
        assert.equal(geometry.viewportWidth, 1440);
        assert.equal(geometry.viewportHeight, 958);
        assert.equal(geometry.desktopTypography, true);
        assert.ok(geometry.aligned && geometry.stacked, 'Profile heading and back link must share the leading edge on separate rows');
        assert.ok(geometry.centerGap <= 2 && geometry.width >= 930 && geometry.width <= 934, 'Profile column must center at the approved desktop measure: ' + JSON.stringify(geometry));
        assert.ok(geometry.titleSize >= 31 && geometry.titleSize <= 34, 'Profile title should stay within the approved type scale: ' + geometry.titleSize);
        const [cancel, save] = desktopForm.actions;
        assert.ok(desktopForm.inputs.every((input) => Math.abs(input.left - 663) <= 3 && Math.abs(input.right - 1270) <= 3 && Math.abs(input.height - 44) <= 1), 'Desktop inputs must share the approved edge, measure and height');
        assert.ok(Math.abs(desktopForm.footer.left - desktopForm.panel.left - 1) <= 1 && Math.abs(desktopForm.panel.right - desktopForm.footer.right - 1) <= 1, 'The footer divider must reach both panel edges');
        assert.ok(Math.abs(cancel.width - 106) <= 1 && Math.abs(save.width - 130) <= 1 && Math.abs(save.left - cancel.right - 12) <= 1 && Math.abs(save.right - desktopForm.inputs[0].right) <= 1, 'Desktop buttons must align to the input edge at approved widths and gap');


        await page.setViewportSize({ width: 390, height: 928 });
        await page.emulateMedia({ colorScheme: 'dark', reducedMotion: 'reduce' });
        await page.reload();
        const mobileForm = await measureProfileEdit(profile);
        if (engine === 'chromium') {
            console.log('Account profile mobile layout: ' + JSON.stringify(mobileForm));
        }
        await captureProfile(page, engine, 'account-profile-edit-mobile');
        assert.ok(Math.abs(mobileForm.panel.left - 23) <= 2 && Math.abs(mobileForm.panel.width - 344) <= 4, 'Mobile panel must match the approved inset');
        assert.ok(mobileForm.inputs.every((input) => Math.abs(input.left - 38) <= 2 && Math.abs(input.width - 314) <= 4 && Math.abs(input.height - 44) <= 1), 'Mobile inputs must retain the approved inset, width and height');
        await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce' });
        await page.setViewportSize({ width: 320, height: 720 });
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        const buttonsAligned = await profile.locator('[data-profile-actions]').evaluate((element) => {
            const [cancelLink, saveButton] = element.children;
            const [cancel, save] = [cancelLink, saveButton].map((child) => child.getBoundingClientRect());
            const labelRange = document.createRange();
            labelRange.selectNodeContents(cancelLink);
            const label = labelRange.getBoundingClientRect();
            const lines = [...labelRange.getClientRects()].filter((rect) => rect.width > 0).length;
            return Math.abs(cancel.top - save.top) < 1 && cancel.right <= save.left && save.width > cancel.width
                && lines === 1 && label.left >= cancel.left && label.right <= cancel.right;
        });
        assert.ok(buttonsAligned, 'Cancel must fit on one line next to a wider Save profile button at 320px');
        await profile.locator('[name="name"]').fill('Browser Profile ' + engine);
        await profile.locator('[name="current_password"]').fill('incorrect profile password');
        await profile.getByRole('button', { name: 'Simpan profil', exact: true }).click();
        await profile.getByRole('alert').locator('a[href="#profile-current_password"]').waitFor();
        await profile.locator('#profile-current_password-error').waitFor();
        assert.equal(await profile.locator('[name="current_password"]').getAttribute('aria-invalid'), 'true');
        assert.equal(await profile.locator('[name="current_password"]').inputValue(), '');
        assert.equal(await profile.locator('[name="name"]').inputValue(), 'Browser Profile ' + engine);
        await profile.locator('[name="current_password"]').fill(password);
        await profile.getByRole('button', { name: 'Simpan profil', exact: true }).click();
        await page.waitForURL(entry + '/account/profile');
        await page.getByText('Profil diperbarui.', { exact: true }).waitFor();
        await captureProfile(page, engine, 'account-profile-summary-mobile');
        assert.equal(await page.locator('[data-account-profile-edit]').count(), 0);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));

        await accountPreferences(browser, page, engine);
        await accountAvatar(page, engine);
        await page.locator('.app-shell-account-menu > summary').click();
        await page.locator('[data-shell-open="workspace-sign-out"]').click();
        const confirmation = page.locator('#workspace-sign-out');
        await confirmation.waitFor({ state: 'visible' });
        await confirmation.locator('form[action$="/logout"] button[type="submit"]').click();
        await page.waitForURL(entry + '/');
        const signedOut = await context.request.get(entry + '/dashboard', { maxRedirects: 0 });
        assert.equal(signedOut.status(), 302);
        assert.equal(new URL(signedOut.headers().location, entry).pathname, '/login');
    } finally {
        await context.close();
    }
}

async function getCapturedLink(recipient, subject, origin, pathPattern) {
    for (let attempt = 0; attempt < 20; attempt++) {
        const list = await fetch(mailbox + '/api/v1/messages', { signal: AbortSignal.timeout(2000) });
        assert.equal(list.status, 200);
        const { messages } = await list.json();
        const summary = messages.find((mail) => mail.Subject === subject && mail.To.some((to) => to.Address === recipient));
        if (!summary) {
            await new Promise((resolve) => setTimeout(resolve, 250));
            continue;
        }
        const details = await fetch(mailbox + '/api/v1/message/' + encodeURIComponent(summary.ID), { signal: AbortSignal.timeout(2000) });
        assert.equal(details.status, 200);
        const mail = await details.json();
        assert.ok(mail.Text && mail.HTML, 'SMTP message must contain both text and HTML');
        const urls = mail.Text.match(/https?:\/\/[^\s<>()]+/g) ?? [];
        const link = urls.map((candidate) => URL.parse(candidate)).find((url) => url?.origin === origin && pathPattern.test(url.pathname));
        assert.ok(link, 'Expected a local application link in the plain-text message');
        assert.ok(mail.HTML.replace(/&amp;/g, '&').includes(link.href), 'HTML and plain-text links must match');
        // The only links tested are synthetic loopback links, but still mask them if Playwright reports a timeout.
        if (process.env.GITHUB_ACTIONS === 'true') {
            console.log('::add-mask::' + link.href);
            const resetToken = /^\/reset-password\/([^/]+)$/.exec(link.pathname)?.[1];
            const signature = link.searchParams.get('signature');
            if (resetToken) console.log('::add-mask::' + resetToken);
            if (signature) console.log('::add-mask::' + signature);
        }

        return link.href;
    }
    throw new Error('Expected test message did not reach the loopback SMTP sink');
}

async function requestPasswordReset(browser, engine) {
    const { context, page } = await open(browser, entry);
    try {
        const messages = [];
        for (const address of [browserEmail(engine), 'nonexistent-auth-browser@example.test']) {
            await page.goto(entry + '/forgot-password');
            await page.locator("#auth-title[data-auth-intro-ready]").first().waitFor({ state: 'visible', timeout: 10000 });
            const form = page.locator('form.auth-form[action$="/forgot-password"]');
            await form.locator('[data-password-recovery-controls]:not([hidden]) input[name="email"], [data-auth-text-field="email"]:not([hidden]) input').waitFor({ timeout: 10000 });
            await form.locator('[data-password-recovery-controls]:not([hidden]) button[type="submit"], [data-auth-submit]:not([hidden]) button[type="submit"]').waitFor({ timeout: 10000 });
            await form.locator('[name="email"]').fill(address);
            const [submitted] = await Promise.all([
                page.waitForResponse((response) => response.url() === entry + '/forgot-password' && response.request().method() === 'POST'),
                form.getByRole('button', { name: 'Minta tautan reset' }).click(),
            ]);
            assert.equal(submitted.status(), 302, 'Reset request POST must redirect back to localized feedback');
            await page.waitForLoadState('domcontentloaded');
            const feedback = page.getByRole('heading', { name: 'Periksa emailmu' });
            try {
                await feedback.waitFor({ timeout: 5000 });
            } catch {
                const heading = await page.locator('h1').first().textContent({ timeout: 1500 }).catch(() => '(none)');
                const alert = await page.getByRole('alert').first().textContent({ timeout: 1500 }).catch(() => '(none)');
                throw new Error('Reset request feedback did not render: ' + heading.trim() + ' / ' + alert.trim());
            }
            messages.push(await page.locator('.auth-intro p').innerText());
        }
        assert.equal(messages[0], messages[1], 'Reset request feedback must be identical for known and unknown addresses');

        const resetUrl = await getCapturedLink(browserEmail(engine), 'Atur ulang kata sandi Anda', entry, /^\/reset-password\/[^/]+$/);
        await page.goto(resetUrl);
        await page.locator("#auth-title[data-auth-intro-ready]").first().waitFor({ state: 'visible', timeout: 10000 });
        const form = page.locator('form.auth-form[action$="/reset-password"]');
        await form.locator('[data-password-recovery-controls]:not([hidden]) input[name="email"], [data-auth-text-field="email"]:not([hidden]) input').waitFor({ timeout: 10000 });
        await form.locator('[data-password-recovery-controls]:not([hidden]) button[type="submit"], [data-auth-submit]:not([hidden]) button[type="submit"]').waitFor({ timeout: 10000 });
        assert.equal(await form.locator('[name="email"]').inputValue(), browserEmail(engine));
        const updatedPassword = 'revised-' + password;
        await form.locator('[name="password"]').fill(updatedPassword);
        await form.locator('[name="password_confirmation"]').fill(updatedPassword);
        await form.getByRole('button', { name: 'Simpan kata sandi', exact: true }).click();
        await page.waitForURL(entry + '/login');
        await page.getByText('Kata sandi Anda telah diatur ulang.', { exact: true }).waitFor();

        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name="login"]').fill(browserAlias(engine));
        await login.locator('[name="password"]').fill(updatedPassword);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(entry + '/dashboard');
    } finally {
        await context.close();
    }
}

function authenticatorCode(secret) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bytes = [];
    let buffer = 0;
    let bits = 0;
    for (const char of secret.toUpperCase().replace(/=+$/, '')) {
        const index = alphabet.indexOf(char);
        assert.ok(index >= 0, 'Synthetic authenticator uses Base32');
        buffer = (buffer << 5) | index;
        bits += 5;
        if (bits >= 8) {
            bits -= 8;
            bytes.push((buffer >> bits) & 0xff);
            buffer &= (1 << bits) - 1;
        }
    }
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
    const digest = createHmac('sha1', Buffer.from(bytes)).update(counter).digest();
    const offset = digest.at(-1) & 15;
    return String((digest.readUInt32BE(offset) & 0x7fffffff) % 1000000).padStart(6, '0');
}

async function accountProtectedDialog(page, dialog, { minWidth, maxWidth, touch = false } = {}) {
    await dialog.waitFor();
    assert.equal(await dialog.getAttribute('closedby'), 'closerequest');
    const box = await dialog.boundingBox();
    const viewport = page.viewportSize();
    assert.ok(box && box.x >= 8 && box.x + box.width <= viewport.width - 8, 'Keep comfortable viewport gutters');
    assert.ok(box && box.y >= 8 && box.y + box.height <= viewport.height - 8, 'Dialog and its footer fit the viewport');
    if (minWidth) assert.ok(box.width >= minWidth, 'Dialog width: ' + box.width + 'px; minimum: ' + minWidth + 'px');
    if (maxWidth) assert.ok(box.width <= maxWidth, 'Short confirmations stay compact');
    assert.ok(await dialog.evaluate((el) => el.scrollWidth <= el.clientWidth + 1), 'No horizontal scroll in the dialog');
    const location = page.url();
    await page.mouse.click(3, 3);
    assert.equal(await dialog.evaluate((el) => el.open), true, 'Outside click must not close account security dialogs');
    assert.equal(page.url(), location);
    if (touch) {
        const input = await page.context().newCDPSession(page);
        try {
            await input.send('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [{ x: 3, y: 3 }] });
            await input.send('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
            assert.equal(await dialog.evaluate((el) => el.open), true, 'Outside tap must not close the authenticator wizard');
            assert.equal(page.url(), location);
        } finally {
            await input.detach();
        }
    }
}

async function accountSecurity(page, engine) {
    if (engine !== 'chromium') return;

    await page.setViewportSize({ width: 1440, height: 958 });
    await page.goto(enabled + '/account');
    await page.waitForURL(enabled + '/account/profile');
    await captureProfile(page, engine, 'account-profile-summary-desktop');

    await page.locator('[data-account-tabs]').getByRole('link', { name: 'Keamanan', exact: true }).click();
    await page.waitForURL(enabled + '/account/security');
    await page.locator('[data-account-totp]').waitFor();
    await captureProfile(page, engine, 'account-security-before-setup-desktop');
    await page.setViewportSize({ width: 390, height: 928 });
    await captureProfile(page, engine, 'account-security-before-setup-mobile');

    await page.getByRole('button', { name: 'Siapkan autentikator', exact: true }).click();
    await page.waitForURL(enabled + '/account/security/authenticator/setup');
    const dialog = page.getByRole('dialog');
    const currentStep = dialog.locator('.account-authenticator-steps [aria-current="step"]');
    assert.equal((await currentStep.innerText()).trim(), 'Pindai');
    assert.equal(await dialog.locator('.account-authenticator-steps li').count(), 3);
    assert.equal(await dialog.locator('.account-authenticator-steps').evaluate((el) =>
        [...el.children].every((item) => getComputedStyle(item, '::before').height === '4px')), true);
    const sensitive = dialog.locator('.account-authenticator-scan__code');
    await sensitive.waitFor();
    await accountProtectedDialog(page, dialog, { minWidth: 360, touch: true });
    const qr = await sensitive.boundingBox();
    assert.ok(qr && qr.width >= 180 && qr.width <= 250, 'QR stays prominent but fits inside the mobile modal');
    const zoom = dialog.locator('[data-authenticator-zoom]');
    await zoom.press('Enter');
    assert.equal(await zoom.getAttribute('aria-pressed'), 'true');
    await page.waitForFunction((width) => document.getElementById('account-authenticator-qr').offsetWidth > width + 40, qr.width);
    await zoom.press('Space');
    await page.waitForFunction((width) => document.getElementById('account-authenticator-qr').offsetWidth === width, qr.width);
    const apps = dialog.locator('details').filter({ hasText: 'Google Authenticator' });
    await apps.locator('summary').click();
    assert.equal(await apps.locator('a[rel="noopener noreferrer"]').count(), 3);
    await apps.locator('summary').click();
    const manual = dialog.locator('figcaption code');
    const secretKey = await manual.textContent();
    await page.context().grantPermissions(['clipboard-read', 'clipboard-write']);
    await dialog.locator('figcaption [data-recovery-copy]').press('Enter');
    await dialog.locator('[data-recovery-copied]:not([hidden])').waitFor();
    assert.ok(await page.evaluate(() => navigator.clipboard.readText()) === secretKey, 'QR caption copies the setup key');
    await dialog.locator('[data-recovery-copied] [data-ui-toast-close]').click();
    await captureProfile(page, engine, 'account-authenticator-qr-mobile-redacted', { mask: [sensitive, manual] });
    await dialog.getByRole('link', { name: 'Lanjut ke kode', exact: true }).click();
    await dialog.locator('[name="code"]').waitFor();
    assert.match(await currentStep.innerText(), /Verifikasi/);
    await captureProfile(page, engine, 'account-authenticator-verify-mobile');
    if (Date.now() % 30000 > 27500) await new Promise((resolve) => setTimeout(resolve, 2700));
    await dialog.locator('[name="code"]').fill(authenticatorCode(secretKey));
    await dialog.getByRole('button', { name: 'Verifikasi kode', exact: true }).click();
    const activate = dialog.getByRole('button', { name: 'Aktifkan 2FA', exact: true });
    await activate.waitFor();
    assert.match(await currentStep.innerText(), /Simpan/);
    assert.equal(await dialog.locator('[data-step-complete]').count(), 2);
    assert.equal(await activate.isEnabled(), false);
    const stagedCodes = dialog.locator('[data-recovery-values]');
    await stagedCodes.waitFor();
    await captureProfile(page, engine, 'account-authenticator-ack-mobile-redacted', { mask: [stagedCodes] });
    const recoveryActions = dialog.locator('.account-recovery-actions');
    const narrowViewport = page.viewportSize();
    await page.setViewportSize({ width: 320, height: narrowViewport.height });
    await recoveryActions.getByRole('button', { name: 'Salin kode', exact: true }).waitFor();
    const row = await recoveryActions.evaluate((el) => {
        const [copy, download] = [...el.querySelectorAll('button')].map((button) => button.getBoundingClientRect());
        return { width: el.offsetWidth, copy: copy.width, download: download.width, aligned: copy.top === download.top, gap: download.left - copy.right };
    });
    assert.ok(row.aligned && Math.abs(row.copy - row.download) < 1);
    assert.ok(Math.abs(row.width - row.copy - row.download - row.gap) < 1);
    await page.setViewportSize(narrowViewport);
    await dialog.getByRole('button', { name: 'Salin kode', exact: true }).click();
    const copyToast = dialog.locator('[data-recovery-copied][data-ui-toast-enhanced]:not([hidden])');
    await copyToast.waitFor();
    assert.equal(await copyToast.getAttribute('data-toast-density'), 'compact');
    assert.equal(await activate.isEnabled(), false, 'Copying does not acknowledge secure storage');
    const downloadSaved = page.waitForEvent('download');
    await dialog.getByRole('button', { name: 'Unduh kode', exact: true }).click();
    assert.equal((await downloadSaved).suggestedFilename(), 'recovery-codes.txt');
    await dialog.locator('[data-recovery-download-started]:not([hidden])').waitFor();
    assert.equal(await dialog.locator('[data-recovery-download-started]').getAttribute('data-toast-position'), 'bottom-right');
    assert.equal(await activate.isEnabled(), false, 'Downloading does not acknowledge secure storage');
    await dialog.locator('[name="stored"]').check();
    assert.equal(await activate.isEnabled(), true);
    await activate.click();
    await page.waitForURL(enabled + '/account/security');
    await page.getByRole('link', { name: 'Lihat kode', exact: true }).waitFor();
    await captureProfile(page, engine, 'account-security-active-mobile');
    await page.setViewportSize({ width: 1440, height: 958 });
    await captureProfile(page, engine, 'account-security-active-desktop');

    await page.getByRole('link', { name: 'Lihat kode', exact: true }).click();
    const recovery = page.getByRole('dialog');
    await accountProtectedDialog(page, recovery, { minWidth: 590 });
    await recovery.getByRole('button', { name: 'Tampilkan kode', exact: true }).waitFor();
    assert.equal(await recovery.locator('[data-recovery-values]').count(), 0);
    await captureProfile(page, engine, 'account-recovery-hidden-desktop');

    await recovery.getByRole('button', { name: 'Tampilkan kode', exact: true }).click();
    const values = recovery.locator('[data-recovery-values]');
    await values.waitFor();
    const old = await values.locator('code').allTextContents();
    assert.equal(old.length, 8);
    await page.setViewportSize({ width: 320, height: 760 });
    assert.ok(await recovery.evaluate((element) => element.scrollWidth <= element.clientWidth + 1));
    await captureProfile(page, engine, 'account-recovery-revealed-320-redacted', { mask: [values] });

    await page.context().grantPermissions(['clipboard-read', 'clipboard-write']);
    await recovery.getByRole('button', { name: 'Salin kode', exact: true }).click();
    await recovery.getByText('Kode pemulihan disalin.', { exact: true }).waitFor();
    const clipboard = await page.evaluate(() => navigator.clipboard.readText());
    assert.ok(clipboard === old.join('\n'), 'Clipboard must contain the revealed codes, not the hidden placeholder');
    const won = page.waitForEvent('download');
    await recovery.getByRole('button', { name: 'Unduh kode', exact: true }).click();
    assert.equal((await won).suggestedFilename(), 'recovery-codes.txt');
    await recovery.getByRole('link', { name: 'Ganti semua kode', exact: true }).click();
    const confirmReplacement = page.getByRole('alertdialog');
    await accountProtectedDialog(page, confirmReplacement, { minWidth: 292, maxWidth: 304 });
    assert.equal(await confirmReplacement.locator('[data-recovery-values]').count(), 0);
    await captureProfile(page, engine, 'account-recovery-confirm-320');
    await confirmReplacement.getByRole('button', { name: 'Ganti semua kode', exact: true }).click();
    await recovery.locator('[role="status"]').getByText('Kode baru dibuat. Kode lama tidak lagi berlaku.').waitFor();
    const current = await values.locator('code').allTextContents();
    assert.equal(current.length, 8);
    assert.ok(current.every((code) => !old.includes(code)), 'Replacing recovery codes must invalidate the previous set');
    await captureProfile(page, engine, 'account-recovery-replaced-320-redacted', { mask: [values] });
    await page.goto(enabled + '/account/security');
    assert.equal(await page.locator('[data-recovery-values]').count(), 0);
    await page.setViewportSize({ width: 390, height: 928 });
    const webauthn = await page.context().newCDPSession(page);
    await webauthn.send('WebAuthn.enable');
    const { authenticatorId } = await webauthn.send('WebAuthn.addVirtualAuthenticator', {
        options: {
            protocol: 'ctap2',
            transport: 'internal',
            hasResidentKey: true,
            hasUserVerification: true,
            isUserVerified: true,
            automaticPresenceSimulation: true,
        },
    });
    try {
        await page.locator('a[href$="/account/security/passkeys/new"]').click();
        const wizard = page.getByRole('dialog');
        await wizard.locator('[data-account-passkey-wizard]').waitFor();
        await page.setViewportSize({ width: 1440, height: 958 });
        await accountProtectedDialog(page, wizard, { minWidth: 590 });
        await page.setViewportSize({ width: 390, height: 928 });
        await accountProtectedDialog(page, wizard, { minWidth: 360 });
        await Promise.all([
            page.waitForURL(enabled + '/account/security'),
            page.keyboard.press('Escape'),
        ]);
        await page.locator('a[href$="/account/security/passkeys/new"]').click();
        await wizard.locator('[data-account-passkey-wizard]').waitFor();
        await page.waitForFunction(() => document.activeElement?.matches('dialog[open] [data-overlay-close]'));
        assert.equal(await wizard.locator('[data-passkey-submit]').evaluate((button) => button.form?.id), 'account-passkey-registration');
        await captureProfile(page, engine, 'account-passkey-guide-mobile');
        await wizard.locator('input[name="name"]').fill('Laptop browser test');
        await wizard.locator('[data-passkey-submit]').click();
        await page.waitForURL(enabled + '/account/security#passkeys-title');
        await page.locator('[data-ui-toast-enhanced]').getByText('Passkey ditambahkan.', { exact: true }).waitFor();
        const entry = page.locator('[data-account-passkey]').filter({ hasText: 'Laptop browser test' });
        await entry.getByText('Belum pernah dipakai', { exact: true }).waitFor();
        assert.equal(await entry.locator('details').getAttribute('open'), null);
        await entry.locator('summary').press('Enter');
        await entry.getByRole('textbox', { name: 'Nama passkey' }).waitFor();
        assert.equal(await entry.locator('time[datetime]').count(), 1);
        await captureProfile(page, engine, 'account-passkey-success-mobile');

        const logout = page.locator('form[action$="/logout"]').first();
        const csrf = await logout.locator('[name="_token"]').inputValue();
        assert.ok((await page.request.post(enabled + '/logout', { headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf } })).ok());
        await page.goto(enabled + '/login/passkey?lang=id');
        await page.locator("#auth-title[data-auth-intro-ready]").first().waitFor({ state: 'visible', timeout: 10000 });
        await page.locator('[data-passkey-form] button[type="submit"]').click();
        await page.waitForURL(enabled + '/dashboard');
        await page.goto(enabled + '/account/security');
        await page.waitForURL(enabled + '/user/confirm-password');
        await page.getByRole('heading', { name: 'Verifikasi identitas' }).waitFor();
        const confirmPasskey = page.getByRole('button', { name: 'Gunakan passkey', exact: true });
        assert.ok(await confirmPasskey.isEnabled());
        assert.ok(await page.locator('form[action$="/user/confirm-password"] input[name="password"]').isVisible());
        await captureProfile(page, engine, 'account-identity-confirmation-mobile');
        await confirmPasskey.press('Enter');
        await page.waitForURL(enabled + '/account/security');
        const confirmation = await page.request.get(enabled + '/user/confirmed-password-status');
        assert.equal(confirmation.status(), 200);
        assert.deepEqual(await confirmation.json(), { confirmed: true });

        const passkeyRow = page.locator('[data-account-passkey]').filter({ hasText: 'Laptop browser test' });
        await passkeyRow.locator('summary').press('Enter');
        await passkeyRow.locator('a[href$="/remove"]').click();
        const removal = page.getByRole('alertdialog');
        await removal.locator('input[name="confirmed"]').evaluate((input) => input.remove());
        await removal.locator('button.ui-button--destructive').press('Enter');
        const failure = removal.locator('[data-account-confirmation-error]');
        await failure.getByText('Belum ada yang berubah.', { exact: false }).waitFor();
        assert.equal(await failure.evaluate((alert) => document.activeElement === alert), true);
        await removal.getByRole('link', { name: 'Batal', exact: true }).click();
        await passkeyRow.waitFor();
    } finally {
        await webauthn.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId });
        await webauthn.detach();
    }
    console.log('chromium: account authenticator staging, acknowledgement, protected recovery reveal/copy/download and replacement passed.');
}

async function passkeyOriginFeedback(browser, engine) {
    if (engine !== 'chromium') return;
    const alternate = new URL(enabled);
    alternate.hostname = alternate.hostname === 'localhost' ? '127.0.0.1' : 'localhost';
    const { context, page } = await open(browser, alternate.origin);
    try {
        let started = false;
        page.on('request', (request) => { if (request.url().endsWith('/passkeys/login/options')) started = true; });
        await page.goto(alternate.origin + '/login/passkey?lang=id');
        await page.locator("#auth-title[data-auth-intro-ready]").first().waitFor({ state: 'visible', timeout: 10000 });
        const form = page.locator('[data-passkey-form]');
        await form.getByRole('status').filter({ hasText: /^Passkey tidak tersedia di halaman ini\.$/ }).waitFor();
        assert.equal(await form.getAttribute('data-allowed-origins'), null);
        assert.equal(await form.locator('button[type="submit"]').isDisabled(), true);
        assert.equal(started, false);
    } finally {
        await context.close();
    }
}

async function signupAndVerificationGate(browser, engine) {
    const { context, page } = await open(browser, enabled);
    try {
        await page.goto(enabled + '/login');
        assert.equal(await page.getByRole('link', { name: 'Lupa kata sandi?' }).count(), 0);
        assert.equal((await context.request.get(enabled + '/forgot-password', { maxRedirects: 0 })).status(), 404);

        await page.getByRole('link', { name: 'Daftar', exact: true }).click();
        await page.locator("#auth-title[data-auth-intro-ready]").first().waitFor({ state: 'visible', timeout: 10000 });
        const form = page.locator('form.auth-form[action$="/register"]');
        for (const field of ['name', 'username', 'email']) {
            await form.locator('[data-auth-text-field="' + field + '"]:not([hidden]) input').waitFor({ timeout: 10000 });
        }
        await form.locator('[data-auth-submit]:not([hidden]) button[type="submit"]').waitFor({ timeout: 10000 });
        await form.locator('[name="name"]').fill('Browser Audit');
        await form.locator('[name="username"]').fill('audit-' + engine);
        await form.locator('[name="email"]').fill('audit-' + engine + '@example.test');
        await form.locator('[name="password"]').fill(password);
        await form.locator('[name="password_confirmation"]').fill(password);
        await form.getByRole('button', { name: 'Buat akun', exact: true }).click();
        await page.waitForURL(enabled + '/email/verify');
        await page.locator("#auth-title[data-auth-intro-ready]").first().waitFor({ state: 'visible', timeout: 10000 });
        await page.getByRole('heading', { name: 'Verifikasi alamat email' }).waitFor();
        assert.equal(await page.locator('form[action$="/email/verification-notification"]').count(), 1);
        await page.emulateMedia({ colorScheme: 'light', reducedMotion: 'reduce' });
        const changeTheme = page.waitForResponse((response) =>
            response.url().endsWith('/account/preferences/appearance') && response.status() === 204);
        await page.locator('button[data-ui-appearance]').click();
        await changeTheme;
        await page.waitForFunction(() => document.documentElement.dataset.theme === 'dark');
        const fullPreferences = await context.request.get(enabled + '/account/preferences', { maxRedirects: 0 });
        assert.equal(fullPreferences.status(), 302);
        assert.equal(new URL(fullPreferences.headers().location, enabled).pathname, '/email/verify');

        const dashboard = await context.request.get(enabled + '/dashboard', { maxRedirects: 0 });
        assert.equal(dashboard.status(), 302);
        assert.equal(new URL(dashboard.headers().location, enabled).pathname, '/email/verify');

        const verifyUrl = await getCapturedLink('audit-' + engine + '@example.test', 'Verifikasi alamat email Anda', enabled, /^\/email\/verify\/[^/]+\/[^/]+$/);
        await page.goto(verifyUrl);
        await page.waitForURL((url) => url.origin === enabled && url.pathname === '/dashboard');
        await page.locator('[data-app-shell]').waitFor();
        await page.goto(enabled + '/user/confirm-password');
        await page.locator("#auth-title[data-auth-intro-ready]").first().waitFor({ state: 'visible', timeout: 10000 });
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
        assert.equal(await page.locator('[data-auth-preferences] a[href$="/account/preferences"]').count(), 0);
        await page.locator('button[data-ui-appearance]').click();
        await page.waitForFunction(() => document.documentElement.dataset.theme === 'light');
        const back = page.getByRole('link', { name: 'Batal dan kembali', exact: true });
        const alignment = await back.evaluate((element) => {
            const icon = element.querySelector('svg').getBoundingClientRect();
            const label = element.querySelector('.ui-button__back-label').getBoundingClientRect();
            return {
                gap: label.x - icon.right,
                center: Math.abs(label.y + label.height / 2 - icon.y - icon.height / 2),
                height: element.getBoundingClientRect().height,
            };
        });
        assert.ok(alignment.center < 1 && alignment.gap >= 5 && alignment.gap <= 7 && alignment.height >= 44);
        await back.press('Enter');
        await page.waitForURL(enabled + '/dashboard');
        await page.goto(enabled + '/user/confirm-password');
        const confirm = page.locator('form.auth-form[action$="/user/confirm-password"]');
        await confirm.locator('[name="password"]').fill(password);
        await confirm.getByRole('button', { name: 'Konfirmasi', exact: true }).click();
        await page.waitForURL((url) => url.origin === enabled && url.pathname === '/dashboard');

        await accountSecurity(page, engine);
        const accountMenu = page.locator('.app-shell-account-menu');
        await accountMenu.locator('summary').click();
        assert.equal(await accountMenu.locator('a[href$="/account/preferences"], a[href$="/account/password"]').count(), 0);
        await accountMenu.locator('a[href$="/account/security"]').click();
        await page.getByRole('link', { name: 'Ganti kata sandi', exact: true }).click();
        await page.waitForURL(enabled + '/account/password');
        const update = page.locator('form.auth-form[action$="/user/password"]');
        if (engine === 'chromium') {
            await captureProfile(page, engine, 'account-password-mobile');
            await page.setViewportSize({ width: 1440, height: 958 });
            await captureProfile(page, engine, 'account-password-desktop');
        }
        const updatedPassword = 'changed-' + password;
        await update.locator('[name="current_password"]').fill(password);
        await update.locator('[name="password"]').fill(updatedPassword);
        await update.locator('[name="password_confirmation"]').fill(updatedPassword);
        await update.getByRole('button', { name: 'Simpan', exact: true }).click();
        await page.getByText('Kata sandi berhasil diganti.', { exact: true }).waitFor();
        assert.equal(await update.locator('[name="current_password"]').inputValue(), '');
        assert.equal(await update.locator('[name="password"]').inputValue(), '');
        const result = await context.request.get(enabled + '/user/confirmed-password-status');
        assert.deepEqual(await result.json(), { confirmed: false });
    } finally {
        await context.close();
    }
}

(async () => {
    const failures = [];
    for (const [engine, type] of Object.entries({ chromium, firefox, webkit })) {
        try {
            const browser = await type.launch(engine === 'chromium' ? { executablePath: process.env.SELECT_CHROMIUM_PATH || undefined } : {});
            try {
                await passkeyOriginFeedback(browser, engine);
                await authTopbarPreferences(browser, enabled);
                console.log(engine + ': auth language and theme persist through navigation at 320px.');
                await signInAndOut(browser, engine);
                console.log(engine + ' ' + browser.version() + ': guest redirect, invalid login, authenticated dashboard, profile summary and edit, persisted account preferences / first paint / reset, logout and session gate passed.');
                await requestPasswordReset(browser, engine);
                console.log(engine + ': equivalent reset feedback, SMTP HTML/plain delivery and reset via captured link passed.');
                await signupAndVerificationGate(browser, engine);
                console.log(engine + ': flags, registration, SMTP verification, password confirmation and password change via Account Security passed.');
            } finally {
                await browser.close();
            }
        } catch (error) {
            failures.push(new Error(engine + ': ' + error.message, { cause: error }));
        }
    }
    if (failures.length) throw new AggregateError(failures, 'Fortify browser smoke failed');
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
