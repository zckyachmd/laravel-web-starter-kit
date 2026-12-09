const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const { SECURITY_BROWSER_ORIGIN: origin, AUTH_BROWSER_PASSWORD: password } = process.env;
assert.match(origin ?? '', /^http:\/\/localhost:\d+$/, 'Passkey smoke requires a disposable localhost app');
assert.ok(password && password.length >= 12);

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const context = await browser.newContext({ viewport: { width: 320, height: 820 }, colorScheme: 'dark' });
        await context.route('**/*', (route) => new URL(route.request().url()).origin === origin
            ? route.continue() : route.abort());
        const page = await context.newPage();
        const cdp = await context.newCDPSession(page);
        await cdp.send('WebAuthn.enable');
        const { authenticatorId } = await cdp.send('WebAuthn.addVirtualAuthenticator', {
            options: {
                protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true,
                isUserVerified: true, automaticPresenceSimulation: true,
            },
        });
        try {
            await page.goto(origin + '/account/security');
            const login = page.locator('form[action$="/login"]');
            await login.locator('[name=login]').fill('security-passkey');
            await login.locator('[name=password]').fill(password);
            await login.locator('button[type=submit]').click();
            await page.waitForURL(origin + '/user/confirm-password');
            const confirmation = page.locator('form[action$="/user/confirm-password"]');
            await confirmation.locator('[name=password]').fill(password);
            await confirmation.locator('button[type=submit]').click();
            await page.waitForURL(origin + '/account/security');
            await page.locator('a[href="/account/security/passkeys/new"]').click();

            const dialog = page.getByRole('dialog', { name: 'Tambahkan passkey' });
            await dialog.waitFor();
            assert.ok(await dialog.locator('[data-factor-confirmation-panel]').evaluate((node) => node === document.activeElement));
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            await page.keyboard.press('Tab');
            assert.ok(await dialog.getByRole('textbox', { name: 'Nama passkey' }).evaluate((node) => node === document.activeElement));
            await dialog.getByRole('textbox', { name: 'Nama passkey' }).fill('Passkey uji Mac');
            const submit = dialog.getByRole('button', { name: 'Lanjut ke perangkat' });
            await page.evaluate(() => {
                const credentials = navigator.credentials;
                const create = credentials.create.bind(credentials);
                credentials.create = () => {
                    credentials.create = create;
                    return Promise.reject(new DOMException('Prompt cancelled', 'NotAllowedError'));
                };
            });
            await submit.click();
            const cancellation = dialog.getByRole('alert').filter({ hasText: 'Belum ada passkey yang ditambahkan.' });
            await cancellation.waitFor();
            assert.ok(await cancellation.evaluate((node) => node.classList.contains('ui-alert--danger')));
            assert.ok(await submit.isEnabled());

            await submit.click();
            await page.waitForURL(origin + '/account/security#passkeys-title');
            await page.getByText('Passkey uji Mac', { exact: true }).waitFor();
            const token = (await context.cookies(origin)).find((cookie) => cookie.name === 'XSRF-TOKEN');
            assert.ok(token);
            const logout = await page.request.post(origin + '/logout', {
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token.value) },
            });
            assert.ok(logout.ok());
            await page.goto(origin + '/login/passkey?lang=id');
            await page.locator('[data-passkey-form] button[type="submit"]').click();
            await page.waitForURL(origin + '/dashboard');
        } finally {
            await cdp.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId });
            await cdp.detach();
        }
        console.log('PASS passkey setup: identity gate, neutral focus, reflow, cancel/retry, virtual registration and real login path.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
