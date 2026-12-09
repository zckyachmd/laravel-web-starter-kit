const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const { AUTH_BROWSER_ORIGIN: origin, AUTH_BROWSER_PASSWORD: password } = process.env;
assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const context = await browser.newContext({ viewport: { width: 320, height: 760 }, colorScheme: 'dark' });
        await context.route('**/*', (request) => new URL(request.request().url()).origin === origin
            ? request.continue() : request.abort());
        const page = await context.newPage();
        page.setDefaultTimeout(6000);
        const url = origin + '/account/profile/pilot';
        await page.goto(url);
        await page.waitForURL(origin + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name="login"]').fill('pilot-detail-reviewer');
        await login.locator('[name="password"]').fill(password);
        const profileResponse = page.waitForResponse(origin + '/api/v1/account/profile');
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(url);
        const facts = page.locator('#profile-facts-pilot dl');
        const api = await profileResponse;
        assert.equal(api.status(), 200);
        assert.match(api.headers()['cache-control'], /\bno-store\b/);
        await facts.waitFor();
        assert.match(await facts.innerText(), /pilot-detail-reviewer@example\.test/);
        assert.equal(await page.locator('#profile-facts-fallback').count(), 0);
        assert.equal(await page.evaluate(() => document.activeElement === document.body), true);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        assert.equal(await page.locator('[data-account-profile-actions] a[href$="/account/profile/photo/edit"]').count(), 1);

        const noScript = await browser.newContext({ javaScriptEnabled: false, storageState: await context.storageState() });
        const fallbackPage = await noScript.newPage();
        const response = await fallbackPage.goto(url);
        assert.equal(response.status(), 200);
        assert.match(response.headers()['cache-control'], /\bno-store\b/);
        const fallback = fallbackPage.locator('#profile-facts-fallback dl');
        await fallback.waitFor();
        assert.equal((await fallback.innerText()).trim(), (await facts.innerText()).trim());
        await page.route('**/api/v1/account/profile', (route) => route.abort());
        const failedProfile = page.waitForEvent('requestfailed', (request) => request.url() === origin + '/api/v1/account/profile');
        await page.reload();
        await failedProfile;
        await page.locator('#profile-facts-fallback dl').waitFor();
        assert.equal(await page.locator('#profile-facts-pilot').isHidden(), true);
        await page.unroute('**/api/v1/account/profile');
        const standalone = origin + '/account/profile/react';
        const document = await page.goto(standalone);
        assert.equal(document.status(), 200);
        assert.doesNotMatch(await document.text(), /pilot-detail-reviewer@example\.test|profile-facts-fallback/);
        await page.locator('#workspace-app[data-profile-pilot]').getByText('pilot-detail-reviewer@example.test').waitFor();
        await page.reload();
        await page.locator('#workspace-app[data-profile-pilot]').getByText('pilot-detail-reviewer@example.test').waitFor();
        assert.ok(await page.evaluate(() => window.document.documentElement.scrollWidth <= innerWidth + 1));
        const reactProfile = page.locator('#workspace-app[data-profile-pilot]');
        assert.equal(await reactProfile.getByRole('heading', { name: 'Pengaturan akun' }).count(), 1);
        assert.equal(await reactProfile.getByRole('link', { name: 'Profil', exact: true }).getAttribute('aria-current'), 'page');
        const actionsOnReact = reactProfile.locator('[data-account-profile-actions]');
        assert.deepEqual(await actionsOnReact.locator(':scope > :is(button, a)').allInnerTexts(), ['Edit profil', 'Kelola foto']);
        assert.ok(await actionsOnReact.evaluate((node) => [...node.querySelectorAll(':scope > :is(button, a)')].every((link) => link.getBoundingClientRect().height >= 44)));
        const editReact = actionsOnReact.getByRole('button', { name: 'Edit profil' });
        await editReact.click();
        assert.equal(page.url(), standalone, 'comparison editor remains on its opt-in URL');
        await reactProfile.getByRole('button', { name: 'Batal edit' }).click();
        await editReact.waitFor();
        const managePhoto = actionsOnReact.getByRole('button', { name: 'Kelola foto' });
        await managePhoto.click();
        const avatarDialog = reactProfile.getByRole('dialog', { name: 'Kelola foto' });
        await avatarDialog.waitFor();
        assert.equal(page.url(), standalone, 'comparison avatar dialog remains on its opt-in URL');
        assert.equal(await avatarDialog.locator('[data-avatar-dialog-panel]').evaluate((node) => node === document.activeElement), true);
        await page.keyboard.press('Tab');
        const closePhoto = avatarDialog.getByRole('button', { name: 'Tutup dialog' });
        assert.equal(await closePhoto.evaluate((node) => node === document.activeElement && node.matches(':focus-visible')), true);
        await page.keyboard.press('Escape');
        await avatarDialog.waitFor({ state: 'hidden' });
        assert.equal(await managePhoto.evaluate((node) => node === document.activeElement), true);
        await managePhoto.press('Enter');
        await avatarDialog.waitFor();
        assert.equal(await avatarDialog.locator('[data-avatar-dialog-panel]').evaluate((node) => node === document.activeElement), true);
        await page.keyboard.press('Escape');
        await avatarDialog.waitFor({ state: 'hidden' });
        const plainShell = await fallbackPage.goto(standalone);
        assert.equal(plainShell.status(), 200);
        await fallbackPage.locator('noscript a[href$="/account/profile"]').waitFor();
        await page.goto(url);

        const editUrl = url + '/edit';
        await page.locator('[data-account-profile-actions] a[href="' + editUrl + '"]').click();
        await page.waitForURL(editUrl);
        const nameInput = page.locator('[data-profile-edit-field="name"] input');
        await nameInput.waitFor();
        await page.locator('[data-profile-edit-field="username"] input').waitFor();
        assert.equal(await page.locator('form[data-account-profile-edit] input[name="name"]').count(), 1);
        assert.equal(await page.locator('[data-profile-edit-fallback]').count(), 0);
        assert.equal(await nameInput.evaluate((node) => node === document.activeElement), false);
        const actions = page.locator('[data-profile-actions]');
        const cancel = actions.getByRole('link', { name: 'Batal edit', exact: true });
        await cancel.waitFor();
        const cancelAndSave = await cancel.evaluate((link) => {
            const range = document.createRange();
            range.selectNodeContents(link);
            const lines = [...range.getClientRects()].filter((rect) => rect.width > 0).length;
            const save = link.parentElement.querySelector('button[type="submit"]');
            return { lines, sameRow: Math.abs(save.getBoundingClientRect().y - link.getBoundingClientRect().y) < 2 };
        });
        assert.deepEqual(cancelAndSave, { lines: 1, sameRow: true });
        const editFallback = await fallbackPage.goto(editUrl);
        assert.equal(editFallback.status(), 200);
        await fallbackPage.locator('[data-profile-edit-fallback] input[name="name"]').waitFor();

        await nameInput.fill('Profile Pilot Reviewer Updated');
        await page.locator('#profile-current_password').fill(password);
        await page.locator('form[data-account-profile-edit] button[type="submit"]').click();
        await page.waitForURL(origin + '/account/profile');
        await page.getByRole('heading', { name: 'Profile Pilot Reviewer Updated', exact: true }).waitFor();
        await page.goto(origin + '/account/profile');
        assert.equal(await page.locator('#profile-facts-pilot').count(), 0);
        console.log('Profile pilot: authenticated owner, no-store, Blade fallback, 320px reflow, and the native Fortify edit submit passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
