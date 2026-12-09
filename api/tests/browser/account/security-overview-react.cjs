const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { SECURITY_BROWSER_ORIGIN: origin, AUTH_BROWSER_PASSWORD: password } = process.env;
assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);
async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const context = await browser.newContext({ viewport: { width: 320, height: 780 }, colorScheme: 'dark' });
        await context.route('**/*', (route) => new URL(route.request().url()).origin === origin
            ? route.continue() : route.abort());
        const p = await context.newPage();
        p.setDefaultTimeout(7000);
        await p.goto(origin + '/account/security');
        const login = p.locator('form[action$="/login"]');
        await login.locator('[name=login]').fill('security-reviewer');
        await login.locator('[name=password]').fill(password);
        await login.getByRole('button',{ name: 'Masuk',exact: true }).click();
        await p.waitForURL(origin + '/user/confirm-password');
        const confirm = p.locator('form[action$="/user/confirm-password"]');
        await confirm.locator('[name=password]').fill(password);
        await confirm.locator('button[type=submit]').click();
        await p.waitForURL(origin + '/account/security');
        const page = p.locator('#workspace-app');
        await page.getByRole('heading',{ name: 'Verifikasi dua langkah',exact: true }).waitFor();
        await page.getByRole('heading',{ name: 'Passkey',exact: true }).waitFor();
        await page.getByText('Laptop kerja',{exact: true }).waitFor();
        assert.ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await page.locator('summary').filter({ hasText: 'Laptop kerja' }).click();
        await page.getByLabel('Nama passkey').fill('Laptop review');
        const [renamed] = await Promise.all([
            p.waitForResponse((response) => response.request().method() === 'PATCH'),
            page.getByRole('button', { name: 'Simpan nama', exact: true }).click(),
        ]);
        assert.equal(renamed.status(), 204);
        await page.getByText('Laptop review',{exact: true }).waitFor();
        await p.reload();
        await page.getByText('Laptop review',{exact: true }).waitFor();
        await page.locator('summary').filter({ hasText: 'Laptop review' }).click();
        await page.getByRole('link',{ name: 'Hapus Laptop review',exact: true }).click();
        const removal = page.getByRole('dialog', { name: 'Hapus passkey ini?' });
        await removal.waitFor();
        const cancel = removal.getByRole('link', { name: 'Batal', exact: true });
        assert.equal(await removal.locator('[data-factor-confirmation-panel]')
            .evaluate((node) => node === document.activeElement), true);
        assert.equal(await cancel.evaluate((node) => node.matches(':focus-visible')), false);
        await p.keyboard.press('Tab');
        assert.equal(await cancel.evaluate((node) => node === document.activeElement && node.matches(':focus-visible')), true);
        await p.keyboard.press('Escape');
        await p.waitForURL(origin + '/account/security');
        await page.getByText('Laptop review', { exact: true }).waitFor();
        await page.locator('summary').filter({ hasText: 'Laptop review' }).click();
        await page.getByRole('link', { name: 'Hapus Laptop review', exact: true }).click();
        await removal.getByRole('button', { name: 'Hapus', exact: true }).click();
        await p.waitForURL(origin + '/account/security');
        await page.getByText('Belum ada passkey yang ditambahkan.', { exact: true }).waitFor();
        await p.getByText('Passkey dihapus.', { exact: true }).waitFor();
        await page.getByRole('link',{ name: 'Kelola sesi',exact: true }).click();
        await p.waitForURL(origin + '/account/security/sessions');
        await page.getByRole('heading',{ name: 'Sesi perangkat',exact: true }).waitFor();
        await p.goto(origin + '/account/security');
        await page.getByRole('link',{ name: 'Ganti kata sandi',exact: true }).click();
        await p.waitForURL(origin + '/account/password');
        await page.getByRole('heading',{ name: 'Ganti kata sandi',exact: true }).waitFor();
        await p.goto(origin + '/account/security');
        await page.getByText('Belum ada passkey yang ditambahkan.', { exact: true }).waitFor();
        await page.getByRole('button',{ name: 'Siapkan autentikator',exact: true }).click();
        await p.waitForURL((url) => url.pathname === '/account/security/authenticator/setup');
        const enrollment = page.getByRole('dialog', { name: 'Hubungkan autentikator', exact: true });
        await enrollment.getByRole('button', { name: 'Lanjut ke kode', exact: true }).waitFor();
        console.log('PASS overview: native identity gate, passkey rename and persistence, protected remove and cancel, sessions/password links, and React authenticator handoff.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
