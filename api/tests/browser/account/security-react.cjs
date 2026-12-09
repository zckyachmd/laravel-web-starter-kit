const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const { SECURITY_BROWSER_ORIGIN: origin, AUTH_BROWSER_PASSWORD: password } = process.env;
assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);
const sessions = '/account/security/sessions';

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        async function signIn(userAgent) {
            const context = await browser.newContext({ viewport: { width: 320, height: 760 }, colorScheme: 'dark', userAgent });
            await context.route('**/*', (route) => new URL(route.request().url()).origin === origin
                ? route.continue() : route.abort());
            const page = await context.newPage();
            page.setDefaultTimeout(6000);
            await page.goto(origin + '/login');
            const form = page.locator('form.auth-form[action$="/login"]');
            await form.locator('[name="login"]').fill('browser-security');
            await form.locator('[name="password"]').fill(password);
            await form.getByRole('button', { name: 'Masuk', exact: true }).click();
            await page.waitForURL(origin + '/dashboard');
            return page;
        }

        const page = await signIn('Mozilla/5.0 Chrome/154.0 Macintosh');
        const other = await signIn('Mozilla/5.0 Firefox/154.0 Android');
        await page.goto(origin + sessions);
        const workspace = page.locator('#workspace-app');
        await workspace.getByRole('heading', { name: 'Sesi perangkat', exact: true }).waitFor();
        await workspace.getByText('Perangkat ini', { exact: true }).waitFor();
        await workspace.getByRole('link', { name: 'Keluarkan sesi lain', exact: true }).click();
        await page.waitForURL(origin + '/user/confirm-password');
        const confirmation = page.locator('form[action$="/user/confirm-password"]');
        await confirmation.locator('[name="password"]').fill(password);
        await confirmation.locator('button[type="submit"]').click();
        await page.waitForURL((url) => url.pathname === sessions + '/confirm');
        const dialog = workspace.getByRole('dialog', { name: 'Keluarkan perangkat?' });
        await dialog.waitFor();
        assert.equal(await dialog.getByRole('link', { name: 'Batal', exact: true }).evaluate((node) => node === document.activeElement), true);
        const [revocation] = await Promise.all([
            page.waitForResponse((response) => response.url() === origin + '/api/v1/account/security/sessions'
                && response.request().method() === 'DELETE'),
            dialog.getByRole('button', { name: 'Keluarkan sesi lain', exact: true }).click(),
        ]);
        assert.equal(revocation.status(), 200);
        await page.waitForURL(origin + sessions);
        await workspace.getByText('Tidak ada perangkat aktif lainnya.', { exact: true }).waitFor();
        await other.goto(origin + '/dashboard');
        await other.waitForURL(origin + '/login');

        await page.goto(origin + '/account/password');
        await workspace.getByRole('heading', { name: 'Ganti kata sandi', exact: true }).waitFor();
        const form = workspace.locator('form.auth-form');
        const current = form.locator('[name="current_password"]');
        const next = 'fixture-updated-' + password;
        const save = form.getByRole('button', { name: 'Simpan', exact: true });
        async function fill(currentPassword) {
            await current.fill(currentPassword);
            await form.locator('[name="password"]').fill(next);
            await form.locator('[name="password_confirmation"]').fill(next);
        }
        const neutralBorder = await current.evaluate((field) => getComputedStyle(field.closest('.ui-password-input')).borderBottomColor);
        await fill('wrong-password-browser-fixture');
        const [rejected] = await Promise.all([
            page.waitForResponse((response) => response.url() === origin + '/user/password' && response.request().method() === 'PUT'),
            save.click(),
        ]);
        assert.equal(rejected.status(), 422);
        const error = form.locator('#security-current_password-error');
        await error.waitFor();
        assert.ok((await error.innerText()).trim(), 'the invalid field must display its validation message');
        assert.equal(await current.getAttribute('aria-invalid'), 'true');
        const errorId = await error.getAttribute('id');
        assert.ok((await current.getAttribute('aria-describedby'))?.split(/\s+/).includes(errorId));
        assert.equal(await current.evaluate((field) => field === document.activeElement), true);
        await page.waitForFunction(({ errorId, neutralBorder }) => {
            const message = document.getElementById(errorId);
            const control = message?.previousElementSibling;
            if (!control?.matches('.ui-password-input') || !message.classList.contains('text-danger')) return false;
            const border = getComputedStyle(control).borderBottomColor;
            return message.getBoundingClientRect().top >= control.getBoundingClientRect().bottom
                && border !== neutralBorder && getComputedStyle(message).color === border;
        }, { errorId, neutralBorder });
        assert.equal(await workspace.getByRole('alert').count(), 0, 'field errors do not duplicate into a page alert');
        await fill(password);
        await save.click();
        await page.getByText('Kata sandi berhasil diganti.', { exact: true }).waitFor();
        assert.equal(await error.count(), 0);
        assert.notEqual(await current.getAttribute('aria-invalid'), 'true');
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        console.log('React Security: Fortify confirmation, revocation, retained session, validation, password change and 320px reflow passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
