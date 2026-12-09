const assert = require('node:assert/strict');
const { mkdir } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require('playwright');

const { CONFIRM_REACT_ORIGIN: react, CONFIRM_BLADE_ORIGIN: blade, AUTH_BROWSER_PASSWORD: password, CONFIRM_REVIEW_DIR: evidence } = process.env;
for (const origin of [react, blade]) assert.match(origin ?? '', /^http:\/\/localhost:\d+$/);
assert.ok(password && password.length >= 12);
const security = '/account/security';
const identity = '/user/confirm-password';

async function verify(browser, { origin, mode, width, height, theme, javascript, enhanced, blockBundle = false }) {
    const context = await browser.newContext({ viewport: { width, height }, colorScheme: theme, javaScriptEnabled: javascript });
    let blocked = 0;
    await context.route('**/*', (route) => {
        const url = new URL(route.request().url());
        if (url.origin !== origin) return route.abort();
        if (blockBundle && /\/confirm-password(?:-[^/]+)?\.js$/.test(url.pathname)) {
            blocked++;
            return route.abort();
        }
        return route.continue();
    });
    const page = await context.newPage();
    page.setDefaultTimeout(10000);
    const card = page.locator('.auth-card');
    const allowPasskey = javascript && enhanced;
    let cdp;
    let authenticatorId;

    const login = async () => {
        await page.goto(origin + security);
        const form = page.locator('form[action$="/login"]');
        await form.locator('[name=login]').fill('confirm-' + mode);
        await form.locator('[name=password]').fill(password);
        await form.locator('button[type=submit]').click();
        await page.waitForURL(origin + identity);
    };
    const shot = async (name) => {
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        if (!evidence || !enhanced) return;

        if (name.startsWith('confirmed-')) {
            // The redirect completes before React has fetched the security settings.
            await page.locator('#security-password').waitFor();
            await page.locator('#security-passkeys').waitFor();
        } else {
            await card.locator('[data-auth-confirm-password-react] input[name=password]').waitFor();
            assert.equal(await card.locator('input[name=password]').inputValue(), '');
        }
        await page.evaluate(() => document.fonts.ready);
        await page.screenshot({ path: join(evidence, mode + '-' + name + '.png'), animations: 'disabled' });
    };

    try {
        await login();
        const target = card.locator('[data-auth-confirm-password-react]');
        const form = card.locator('form[action$="/user/confirm-password"]');
        if (enhanced) {
            await target.waitFor();
            assert.equal(await target.locator('form').count(), 1);
            assert.equal(await card.locator('[data-auth-confirm-password-fallback]').count(), 0);
            assert.equal(await card.locator('#confirm-password-page-data').count(), 0);
            if (mode === 'mobile') {
                const noToken = await context.request.post(origin + identity, { form: {}, maxRedirects: 0 });
                assert.equal(noToken.status(), 419);
            }
        } else assert.equal(await target.isVisible(), false);
        if (blockBundle) {
            assert.equal(await target.count(), 1);
            assert.ok(blocked > 0, 'Exercise the native form with the real dedicated entry blocked.');
        }
        const input = form.locator('[name=password]');
        assert.ok(await input.isVisible());
        assert.equal(await input.getAttribute('autocomplete'), 'current-password');
        assert.equal(await input.evaluate((element) => element === document.activeElement), false);
        assert.ok(await form.locator('[name=_token]').inputValue());
        assert.equal(await card.locator('[data-passkey-confirmation]').isVisible(), false);

        await shot('password');
        const back = card.locator('a.ui-button--back');
        if (enhanced) {
            await back.focus();
            await page.keyboard.press('Tab');
            assert.ok(await input.evaluate((node) => node === document.activeElement));
            await input.press('F2');
            assert.equal(await input.getAttribute('type'), 'text');
            await input.press('F2');
            assert.equal(await input.getAttribute('type'), 'password');
        }
        await back.click();
        await page.waitForURL(origin + '/dashboard');
        await page.goto(origin + security);
        await page.waitForURL(origin + identity);
        if (enhanced) await target.waitFor();
        await input.fill('incorrect-fixture');
        const redirect = page.waitForResponse((response) =>
            response.request().method() === 'GET' && new URL(response.url()).pathname === identity);
        await form.locator('button[type=submit]').click();
        if (enhanced) {
            const html = await (await redirect).text();
            const raw = html.match(/<script type="application\/json" id="confirm-password-page-data">(.+?)<\/script>/s)?.[1];
            assert.ok(raw && !raw.includes('incorrect-fixture'));
            const data = JSON.parse(raw);
            assert.equal(new URL(data.action).origin, origin);
            assert.equal(data.error.length > 0, true);
        }
        const error = card.locator('#auth-password-error');
        await error.waitFor();
        if (enhanced) await target.waitFor();
        assert.equal(await error.getAttribute('role'), 'alert');
        const language = await page.locator('html').getAttribute('lang');
        assert.equal(await error.innerText(), language === 'id' ? 'Kata sandi tidak cocok. Coba lagi.' : 'The provided password was incorrect.');
        const appearance = await error.evaluate((node) => {
            const field = node.closest('.auth-field');
            const input = field?.querySelector('input');
            const submit = node.closest('form')?.querySelector('button[type=submit]');
            const errorBox = node.getBoundingClientRect();
            const tone = document.createElement('span');
            tone.style.color = 'var(--danger)';
            node.append(tone);
            const red = getComputedStyle(node).color === getComputedStyle(tone).color;
            tone.remove();
            return { red, inline: !!field && !node.closest('.ui-alert'),
                ordered: input.getBoundingClientRect().bottom <= errorBox.top && errorBox.bottom <= submit.getBoundingClientRect().top };
        });
        assert.deepEqual(appearance, { red: true, inline: true, ordered: true });
        assert.equal(await input.getAttribute('aria-invalid'), 'true');
        assert.equal(await input.inputValue(), '');
        await shot('password-error');

        await input.fill(password);
        await form.locator('button[type=submit]').click();
        await page.waitForURL(origin + security);
        await shot('confirmed-password');
        if (!allowPasskey) return;

        cdp = await context.newCDPSession(page);
        await cdp.send('WebAuthn.enable');
        ({ authenticatorId } = await cdp.send('WebAuthn.addVirtualAuthenticator', {
            options: {
                protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true,
                isUserVerified: true, automaticPresenceSimulation: true,
            },
        }));
        await page.locator('a[href="/account/security/passkeys/new"]').click();
        const setup = page.locator('[data-account-security-dialog]');
        await setup.locator('input[name=name]').fill('Review fixture');
        await setup.locator('button[type=submit]').click();
        await page.waitForURL(origin + security + '#passkeys-title');
        const token = (await context.cookies(origin)).find((cookie) => cookie.name === 'XSRF-TOKEN');
        assert.ok(token);
        assert.ok((await page.request.post(origin + '/logout', {
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token.value) },
        })).ok());
        await login();

        const passkey = card.locator('[data-passkey-form] button[type=submit]');
        await passkey.waitFor();
        await target.waitFor();
        assert.ok(await passkey.isEnabled());
        assert.ok(await form.locator('button[type=submit]').evaluate((node) => node.classList.contains('ui-button--outline')));
        await shot('passkey-option');
        await page.evaluate(() => {
            const credentials = navigator.credentials;
            const get = credentials.get.bind(credentials);
            credentials.get = () => {
                credentials.get = get;
                return Promise.reject(new DOMException('Prompt cancelled', 'NotAllowedError'));
            };
        });
        await passkey.click();
        const passkeyError = card.locator('[data-passkey-confirmation-error]');
        await passkeyError.waitFor();
        assert.equal(await passkeyError.getAttribute('role'), 'alert');
        assert.ok((await passkeyError.boundingBox()).y < (await passkey.boundingBox()).y);
        assert.ok(await input.isVisible());
        await shot('passkey-cancelled');
        await passkey.press('Enter');
        await page.waitForURL(origin + security);
        assert.deepEqual(await (await page.request.get(origin + '/user/confirmed-password-status')).json(), { confirmed: true });
        await shot('confirmed-passkey');
    } finally {
        if (cdp && authenticatorId) {
            await cdp.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId });
            await cdp.detach();
        }
        await context.close();
    }
}

(async () => {
    if (evidence) await mkdir(evidence, { recursive: true });
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const entry of [
            { origin: react, mode: 'mobile', width: 320, height: 780, theme: 'dark', javascript: true, enhanced: true },
            { origin: react, mode: 'desktop', width: 1280, height: 900, theme: 'light', javascript: true, enhanced: true },
            { origin: react, mode: 'no-js', width: 320, height: 780, theme: 'dark', javascript: false, enhanced: false },
            { origin: react, mode: 'blocked', width: 1280, height: 900, theme: 'light', javascript: true, enhanced: false, blockBundle: true },
            { origin: blade, mode: 'blade', width: 1280, height: 900, theme: 'light', javascript: true, enhanced: false },
        ]) await verify(browser, entry);
        console.log('PASS identity confirmation: no autofocus, cancel, password error and submit, virtual passkey with cancel/retry, no JS, blocked bundle and Blade rollback.');
    } finally {
        await browser.close();
    }
})().catch((error) => { console.error(error); process.exitCode = 1; });
