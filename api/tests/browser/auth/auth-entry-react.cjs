const assert = require('node:assert/strict');
const { mkdir } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require('playwright');

const { AUTH_ENTRY_ORIGIN: origin, AUTH_ENTRY_ROLLBACK_ORIGIN: rollback, AUTH_ENTRY_CAPTURE_DIR: captures } = process.env;
for (const url of [origin, rollback]) assert.match(url ?? '', /^http:\/\/localhost:\d+$/);

async function assertRedFieldError(error) {
    assert.ok(await error.evaluate((node) => {
        const reference = document.createElement('span');
        reference.style.color = 'var(--danger)';
        node.append(reference);
        const isRed = getComputedStyle(node).color === getComputedStyle(reference).color;
        reference.remove();
        return isRed;
    }));
}

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        if (captures) await mkdir(captures, { recursive: true });
        for (const [device, viewport, colorScheme, lang] of [
            ['mobile', { width: 320, height: 820 }, 'dark', 'id'],
            ['desktop', { width: 1280, height: 900 }, 'light', 'en'],
        ]) {
            const context = await browser.newContext({ viewport, colorScheme });
            await context.route('**/*', (route) => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
            const page = await context.newPage();
            const shot = async (state) => {
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                if (captures) await page.screenshot({ path: join(captures, `${device}-${state}.png`), animations: 'disabled', fullPage: true });
            };
            await page.goto(`${origin}/login?lang=${lang}`);
            const controls = page.locator('[data-auth-entry=login]:not([hidden])');
            await controls.waitFor();
            assert.equal(await page.evaluate(() => document.activeElement?.tagName), 'BODY');
            await controls.locator('a[href$="/forgot-password"]').waitFor();
            assert.equal(await page.locator('[data-auth-entry-fallback]').count(), 0);
            await page.locator('a[href$="/login/passkey"]').waitFor();
            await shot('01-login');
            await controls.locator('input[name=login]').fill('missing-' + device);
            await controls.locator('input[name=password]').fill('incorrect synthetic password');
            await controls.getByRole('button', { name: lang === 'id' ? 'Masuk' : 'Sign in' }).click();
            await controls.locator('input[name=login][aria-invalid=true]').waitFor();
            assert.equal(await controls.locator('input[name=login]').inputValue(), 'missing-' + device);
            assert.equal(await controls.locator('input[name=password]').inputValue(), '');
            const error = controls.locator('#auth-login-error');
            const expected = lang === 'id'
                ? 'Belum bisa masuk. Periksa email atau nama pengguna dan kata sandi, lalu coba lagi.'
                : 'We couldn’t sign you in. Check your email or username and password, then try again.';
            assert.equal(await error.innerText(), expected);
            await assertRedFieldError(error);
            await shot('02-login-error');
            await controls.locator('input[name=login]').fill('entry-known');
            await controls.locator('input[name=password]').fill('incorrect synthetic password');
            await controls.locator('button[type=submit]').click();
            await controls.locator('input[name=login][aria-invalid=true]').waitFor();
            assert.equal(await controls.locator('input[name=login]').inputValue(), 'entry-known');
            assert.equal(await controls.locator('input[name=password]').inputValue(), '');
            assert.equal(await error.innerText(), expected);

            await page.locator('a[href$="/login/passkey"]').click();
            await page.waitForURL((url) => url.pathname === '/login/passkey');
            const passkeyForm = page.locator('[data-passkey-form]');
            const passkeyButton = passkeyForm.locator('button[type=submit]:enabled');
            await passkeyButton.waitFor();
            assert.equal(await passkeyForm.getByRole('alert').count(), 0);
            await shot('05-passkey-sign-in');

            await page.evaluate(() => {
                navigator.credentials.get = () => new Promise((_, reject) => {
                    window.cancelPasskeyFixture = () => reject(new DOMException('Synthetic cancel', 'NotAllowedError'));
                });
            });
            await passkeyButton.click();
            const progress = passkeyButton.locator('[data-passkey-login-pending]');
            await progress.waitFor();
            assert.equal(await passkeyButton.getAttribute('aria-busy'), 'true');
            assert.equal(await passkeyButton.getAttribute('aria-disabled'), 'true');
            await page.waitForFunction(() => typeof window.cancelPasskeyFixture === 'function');
            await shot('07-passkey-waiting');
            await page.evaluate(() => window.cancelPasskeyFixture());
            const passkeyError = passkeyForm.getByRole('alert');
            await passkeyError.waitFor();
            const cancellation = lang === 'id' ? 'Permintaan passkey ditutup atau kedaluwarsa. Kamu bisa coba lagi.'
                : 'The passkey prompt was closed or timed out. You can try again.';
            assert.equal(await passkeyError.innerText(), cancellation);
            assert.equal(await progress.isVisible(), false);
            assert.equal(await passkeyButton.getAttribute('aria-busy'), null);
            assert.ok((await passkeyError.boundingBox()).y < (await passkeyButton.boundingBox()).y);
            await passkeyButton.evaluate((button) => {
                if (button.getAttribute('aria-disabled') === 'true') throw new Error('Retry remains disabled.');
            });
            await page.evaluate(() => {
                navigator.credentials.get = () => Promise.reject(new DOMException('Synthetic failure', 'UnknownError'));
            });
            await passkeyButton.click();
            const failure = lang === 'id' ? 'Passkey tidak bisa digunakan. Coba lagi atau gunakan kata sandi.'
                : 'Could not use a passkey. Try again or use your password.';
            await passkeyError.getByText(failure, { exact: true }).waitFor();
            assert.equal(await passkeyForm.getByRole('status').innerText(), '');
            await shot('06-passkey-error');
            await page.locator('.auth-footer a[href$="/login"]').click();
            await controls.waitFor();
            await page.locator('a[href$="/register"]').click();
            const register = page.locator('[data-auth-entry=register]:not([hidden])');
            await register.waitFor();
            await shot('03-register');
            await register.locator('input[name=name]').fill('Synthetic Review');
            await register.locator('input[name=username]').fill('entry-' + device);
            await register.locator('input[name=email]').fill(`entry-${device}@example.test`);
            const password = register.locator('input[name=password]');
            assert.equal(await password.getAttribute('autocomplete'), 'new-password');
            await password.fill('a disposable registration passphrase');
            await password.press('F2');
            assert.equal(await password.getAttribute('type'), 'text');
            await password.press('F2');
            assert.equal(await password.getAttribute('type'), 'password');
            await register.locator('input[name=password_confirmation]').fill('misstated registration passphrase');
            await register.locator('button[type=submit]').click();
            await register.locator('input[name=password][aria-invalid=true]').waitFor();
            const mismatch = register.getByText(lang === 'id' ? 'Konfirmasi kata sandi tidak cocok.' : 'The password and confirmation don’t match.', { exact: true });
            await mismatch.waitFor();
            await assertRedFieldError(mismatch);
            assert.equal(await register.locator('input[name=password]').inputValue(), '');
            await shot('04-register-error');
            await register.locator('input[name=password]').fill('a disposable registration passphrase');
            await register.locator('input[name=password_confirmation]').fill('a disposable registration passphrase');
            await register.locator('button[type=submit]').click();
            await page.waitForURL(`${origin}/dashboard`);
            await context.close();
        }

        const noJs = await browser.newContext({ javaScriptEnabled: false });
        const fallback = await noJs.newPage();
        await fallback.goto(origin + '/login');
        const native = fallback.locator('[data-auth-entry-fallback]');
        await native.locator('input[name=login]').fill('entry-mobile');
        await native.locator('input[name=password]').fill('a disposable registration passphrase');
        await native.locator('button[type=submit]').click();
        await fallback.waitForURL(origin + '/dashboard');
        await noJs.close();

        const legacy = await browser.newPage();
        await legacy.goto(rollback + '/login');
        assert.equal(await legacy.locator('[data-auth-entry]').count(), 0);
        await legacy.locator('input[name=login]').waitFor();
        await legacy.goto(rollback + '/register');
        assert.equal(await legacy.locator('[data-auth-entry]').count(), 0);
        await legacy.locator('input[name=password_confirmation]').waitFor();
        console.log('PASS native sign-in/register: React and no-JS submissions, localized server errors, F2, passkey entry link and Blade rollback.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
