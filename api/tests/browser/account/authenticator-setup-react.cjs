const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');

const { SECURITY_BROWSER_ORIGIN: origin, AUTH_BROWSER_PASSWORD: password } = process.env;
assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);

const home = '/account/security';
const enrollment = home + '/authenticator/setup';
const api = '/api/v1/account/security/authenticator/';

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const context = await browser.newContext({ viewport: { width: 320, height: 780 }, colorScheme: 'dark' });
        await context.route('**/*', (route) => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
        const page = await context.newPage();
        page.setDefaultTimeout(7000);

        async function post(action, trigger) {
            const [response] = await Promise.all([
                page.waitForResponse((r) => r.url() === origin + api + action && r.request().method() === 'POST'),
                trigger(),
            ]);
            return response;
        }

        await page.goto(origin + home);
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name=login]').fill('security-wizard');
        await login.locator('[name=password]').fill(password);
        await login.locator('button[type=submit]').click();
        await page.waitForURL(origin + '/user/confirm-password');
        const confirmation = page.locator('form[action$="/user/confirm-password"]');
        await confirmation.locator('[name=password]').fill(password);
        await confirmation.locator('button[type=submit]').click();
        await page.waitForURL(origin + home);

        const begin = page.getByRole('button', { name: 'Siapkan autentikator', exact: true });
        const dialog = page.locator('dialog.authenticator-setup');
        const cancelled = await post('state', () => begin.click());
        assert.equal(cancelled.status(), 200);
        assert.equal((await post('cancel', () => dialog.getByRole('button', { name: 'Batal', exact: true }).click())).status(), 204);
        await page.waitForURL(origin + home);
        await page.goto(origin + enrollment);
        await page.waitForURL(origin + home);

        const pairing = await post('state', () => begin.click());
        assert.equal(pairing.status(), 200);
        assert.match(pairing.headers()['cache-control'], /no-store/);
        const { data: setup } = await pairing.json();
        const qr = dialog.getByRole('img', { name: 'Kode QR untuk aplikasi autentikator' });
        await qr.waitFor();
        assert.ok(await dialog.locator('[data-factor-confirmation-panel]').evaluate((el) => document.activeElement === el));
        const verification = await post('state', () => dialog.getByRole('button', { name: 'Lanjut ke kode' }).click());
        const { data: step } = await verification.json();
        assert.equal(step.step, 'code');
        assert.ok(!('secret' in step) && !('qr' in step) && !('codes' in step));

        // Compute the current OTP for this disposable user's key without logging it or using a real credential.
        const code = execFileSync('php', ['-r', String.raw`require 'vendor/autoload.php'; echo (new \PragmaRX\Google2FA\Google2FA())->getCurrentOtp(stream_get_contents(STDIN));`], {
            input: setup.secret, encoding: 'utf8',
        });
        const field = dialog.getByLabel('Kode 6 digit');
        await field.fill(code);
        assert.equal((await post('verify', () => dialog.getByRole('button', { name: 'Verifikasi kode' }).click())).status(), 204);

        const codes = dialog.getByRole('list', { name: 'Kode pemulihan' }).getByRole('listitem');
        await codes.first().waitFor();
        assert.equal(await codes.count(), 8);
        assert.equal(await qr.count(), 0);
        const activate = dialog.getByRole('button', { name: 'Aktifkan 2FA' });
        assert.ok(await activate.isDisabled());
        await dialog.getByRole('checkbox', { name: /Saya sudah menyimpan/ }).check();
        assert.equal((await post('activate', () => activate.click())).status(), 204);
        await page.waitForURL(origin + home);
        await page.getByRole('link', { name: 'Lihat kode', exact: true }).waitFor();
        console.log('React authenticator setup: cancel, start again, neutral focus, verify, acknowledge and activate passed.');
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
});
