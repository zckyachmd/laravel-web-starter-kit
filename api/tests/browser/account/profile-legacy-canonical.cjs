const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const { PROFILE_LEGACY_ORIGIN: origin, PROFILE_LEGACY_PUBLIC_ORIGIN: publicOrigin, AUTH_BROWSER_PASSWORD: password } = process.env;
for (const url of [origin, publicOrigin]) assert.match(url ?? '', /^http:\/\/localhost:\d+$/);
assert.ok(password && password.length >= 12);

const profile = '/account/profile';
const edit = profile + '/edit';
const legacy = edit + '?legacy=1';
const api = '/api/v1/account/profile';
const mixedEmail = 'Legacy-Profile@Example.test';
const savedName = 'Legacy Profile Updated';

async function signIn(browser, username) {
    const context = await browser.newContext({ viewport: { width: 390, height: 820 }, colorScheme: 'dark' });
    try {
        await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
        const page = await context.newPage();
        await page.goto(origin + edit);
        await page.waitForURL(origin + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name=login]').fill(username);
        await login.locator('[name=password]').fill(password);
        await login.locator('button[type=submit]').click();
        await page.waitForURL(origin + edit);
        return { context, page };
    } catch (error) {
        await context.close();
        throw error;
    }
}

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const anonymous = await browser.newContext();
        try {
            const guest = await anonymous.request.get(origin + legacy, { maxRedirects: 0 });
            assert.equal(guest.status(), 302);
            assert.equal(new URL(guest.headers().location, origin).pathname, '/login');
            assert.equal((await anonymous.request.get(publicOrigin + legacy)).status(), 404);
        } finally {
            await anonymous.close();
        }

        const { context, page } = await signIn(browser, 'legacy-profile');
        try {
            const react = page.locator('#workspace-app form.profile-editor');
            await react.waitFor();
            assert.equal(await react.locator('[name=email]').inputValue(), mixedEmail);
            const before = async () => (await (await context.request.get(origin + api)).json()).data;
            const original = await before();
            await react.locator('[name=name]').fill(savedName);
            await react.locator('[name=current_password]').fill(password);
            const conflict = page.waitForResponse(response => response.url() === origin + api && response.request().method() === 'PATCH');
            await react.locator('button[type=submit]').press('Enter');
            const rejected = await conflict;
            assert.equal(rejected.status(), 409);
            assert.deepEqual(await rejected.json(), { code: 'profile_conflict' });
            assert.deepEqual(await before(), original);
            assert.equal(await react.locator('[name=current_password]').inputValue(), '');

            const fallback = react.getByRole('alert').getByRole('link');
            await fallback.waitFor();
            assert.equal(await fallback.getAttribute('href'), legacy);
            await fallback.press('Enter');
            await page.waitForURL(origin + legacy);
            const native = page.locator('form[data-account-profile-edit][action$="/user/profile-information"]');
            await native.waitFor();
            assert.equal(await page.locator('#workspace-app').count(), 0);
            assert.equal(await native.getAttribute('method'), 'post');
            assert.equal(await native.locator('[name=_method]').inputValue(), 'PUT');
            assert.ok(await native.locator('[name=_token]').inputValue());
            assert.equal(await native.locator('[name=email]').inputValue(), mixedEmail);
            assert.equal(await native.locator('[name=name]').inputValue(), original.name);
            await native.locator('[name=name]').fill(savedName);
            await native.locator('[name=current_password]').fill(password);
            const saved = page.waitForResponse(response => response.url() === origin + '/user/profile-information'
                && response.request().method() === 'POST' && response.request().isNavigationRequest());
            await native.locator('button[type=submit]').press('Enter');
            const nativeResponse = await saved;
            assert.ok([302, 303].includes(nativeResponse.status()));
            await page.waitForURL(origin + profile);
            await page.locator('#workspace-app').getByRole('heading', { name: savedName, exact: true }).waitFor();
            const persisted = await before();
            assert.equal(persisted.name, savedName);
            assert.equal(persisted.email, mixedEmail.toLowerCase());
        } finally {
            await context.close();
        }

        const modern = await signIn(browser, 'modern-profile');
        try {
            await modern.page.goto(origin + legacy);
            await modern.page.locator('#workspace-app form.profile-editor').waitFor();
            assert.equal(await modern.page.locator('form[data-account-profile-edit]').count(), 0);
        } finally {
            await modern.context.close();
        }
        console.log('PASS canonical profile: legacy React 409/no mutation, Blade native edit and redirect, canonical-email React, guest guard, and public-only 404.');
    } finally {
        await browser.close();
    }
}

verify().catch(error => {
    console.error(String(error).replaceAll(password, '[fixture password]'));
    process.exitCode = 1;
});
