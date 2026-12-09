const assert = require('node:assert/strict');
const { mkdir } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require('playwright');

const { PASSKEY_REACT_ORIGIN: react, PASSKEY_BLADE_ORIGIN: blade, PASSKEY_DISABLED_ORIGIN: disabled, PASSKEY_ENTRY_FAIL_ORIGIN: entryFail,
    AUTH_BROWSER_PASSWORD: password, PASSKEY_REVIEW_DIR: evidence } = process.env;
for (const origin of [react, blade, disabled, ...(entryFail ? [entryFail] : [])]) assert.match(origin ?? '', /^http:\/\/localhost:\d+$/);
assert.ok(password && password.length >= 12);

async function verify(browser, origin, mode, { enhanced, mobile = false, javascript = true, unsupported = false, wrongOrigin = false, blockEntry = false, delayEntry = false, reducedMotion = false, readyOnly = false }) {
    const context = await browser.newContext({
        viewport: { width: mobile ? 320 : 1280, height: mobile ? 820 : 960 },
        colorScheme: mobile ? 'dark' : 'light', javaScriptEnabled: javascript,
        reducedMotion: reducedMotion ? 'reduce' : 'no-preference',
    });
    let interceptedEntry = false;
    await context.route('**/*', async (route) => {
        const url = new URL(route.request().url());
        if (url.origin !== origin) return route.abort();
        if (/\/passkey-sign-in(?:-[^/]+)?\.js$/.test(url.pathname)) {
            interceptedEntry = true;
            if (blockEntry) return route.abort();
            if (delayEntry) await new Promise((resolve) => setTimeout(resolve, 200));
        }
        return route.continue();
    });
    if (unsupported) await context.addInitScript(() => Object.defineProperty(window, 'PublicKeyCredential', { value: undefined }));
    const page = await context.newPage();
    page.setDefaultTimeout(12000);
    const path = '/login/passkey?lang=' + (mobile ? 'id' : 'en');
    const form = page.locator('[data-passkey-form]');
    const target = form.locator('[data-auth-passkey-sign-in]');
    const start = form.locator('button[type=submit]');
    const status = form.getByRole('status');
    const failure = form.locator('[data-passkey-login-error]');
    const fallback = page.locator('.auth-footer a[href$="/login"]');
    const shot = async (name) => {
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        if (!evidence || !enhanced || unsupported || wrongOrigin) return;

        await page.evaluate(() => document.fonts.ready);
        await page.screenshot({ path: join(evidence, mode + '-' + name + '.png'), animations: 'disabled' });
    };

    let cdp, authenticatorId;
    try {
        if (javascript && !unsupported && !wrongOrigin && !readyOnly) {
            cdp = await context.newCDPSession(page);
            await cdp.send('WebAuthn.enable');
            ({ authenticatorId } = await cdp.send('WebAuthn.addVirtualAuthenticator', { options: {
                protocol: 'ctap2', transport: 'internal', hasResidentKey: true, hasUserVerification: true,
                isUserVerified: true, automaticPresenceSimulation: true,
            } }));
            await page.goto(origin + '/account/security');
            const login = page.locator('form[action$="/login"]');
            await login.locator('[name=login]').fill('passkey-' + mode);
            await login.locator('[name=password]').fill(password);
            await login.locator('button[type=submit]').click();
            await page.waitForURL(origin + '/user/confirm-password');
            const confirm = page.locator('form[action$="/user/confirm-password"]');
            await confirm.locator('[name=password]').fill(password);
            await confirm.locator('button[type=submit]').click();
            await page.waitForURL(origin + '/account/security');
            await page.locator('a[href$="/account/security/passkeys/new"]').click();
            const setup = page.locator('[data-account-security-dialog]');
            await setup.locator('input[name=name]').fill('Review fixture');
            await setup.locator('button[type=submit]:not([data-overlay-close])').click();
            await page.waitForURL(origin + '/account/security#passkeys-title');
            const token = (await context.cookies(origin)).find((cookie) => cookie.name === 'XSRF-TOKEN');
            assert.ok(token);
            assert.ok((await page.request.post(origin + '/logout', {
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token.value) },
            })).ok());
        }

        await page.goto(origin + path);
        if (enhanced && javascript) {
            await target.waitFor();
            assert.equal(await page.locator('#passkey-sign-in-data').count(), 0);
            assert.equal(await page.locator('[data-auth-passkey-navigation-fallback]').count(), 0);
            assert.equal(await page.locator('[data-auth-passkey-navigation] a[href="/login"]').isVisible(), true);
        } else {
            assert.equal(await target.isVisible(), false);
            assert.equal(await page.locator('[data-auth-passkey-navigation]').isVisible(), false);
            if (origin !== blade) assert.equal(await page.locator('[data-auth-passkey-navigation-fallback] a').isVisible(), true);
        }
        if (blockEntry || delayEntry) assert.equal(interceptedEntry, true);
        assert.equal(await fallback.count(), 1);
        assert.ok(await fallback.isVisible());
        assert.ok(await form.locator('input[name=_token]').inputValue());
        assert.equal(await start.count(), 1);
        assert.equal(await start.evaluate((node) => node === document.activeElement), false);
        if (!javascript || unsupported || wrongOrigin) {
            assert.equal(await start.isEnabled(), false);
            assert.match(await status.innerText(), !javascript ? /If passkeys are unavailable, sign in with your password/
                : unsupported ? /not available in this browser or connection/i : /unavailable on this page/i);
            await fallback.click();
            await page.waitForURL(origin + '/login');
            return;
        }

        await page.waitForFunction(() => !document.querySelector('[data-passkey-form] button').disabled);
        assert.equal(await failure.isVisible(), false);
        if (readyOnly) {
            await fallback.click();
            await page.waitForURL(origin + '/login');
            return;
        }
        await shot('ready');
        await page.evaluate(() => {
            const credentials = navigator.credentials;
            const original = credentials.get.bind(credentials);
            credentials.get = () => new Promise((_, reject) => {
                window.cancelFixturePrompt = () => {
                    credentials.get = original;
                    reject(new DOMException('Fixture cancelled', 'NotAllowedError'));
                };
            });
        });
        await start.press('Enter');
        await page.waitForFunction(() => typeof window.cancelFixturePrompt === 'function');
        await form.locator('[data-passkey-login-pending]').waitFor();
        assert.equal(await start.getAttribute('aria-busy'), 'true');
        assert.equal(await start.getAttribute('aria-disabled'), 'true');
        if (reducedMotion) {
            const spinner = form.locator('[data-passkey-login-pending] .ui-spinner');
            assert.equal(await spinner.evaluate((node) => getComputedStyle(node).animationName), 'none');
        }
        assert.match(await status.innerText(), mobile ? /Ikuti petunjuk/ : /Follow the/);
        await shot('waiting');
        await page.evaluate(() => window.cancelFixturePrompt());
        await failure.waitFor();
        assert.equal(await failure.getAttribute('role'), 'alert');
        assert.match(await failure.innerText(), mobile ? /Permintaan passkey ditutup/ : /prompt was closed/);
        assert.ok(await failure.evaluate((node) => node.classList.contains('ui-alert--danger')));
        assert.ok((await failure.boundingBox()).y + (await failure.boundingBox()).height <= (await start.boundingBox()).y);
        assert.equal(await start.getAttribute('aria-disabled'), null);
        assert.equal(await start.getAttribute('aria-busy'), null);
        assert.equal(await status.innerText(), '');
        await shot('cancelled');
        if (mode === 'blocked') {
            await page.evaluate(() => {
                const credentials = navigator.credentials;
                const original = credentials.get;
                credentials.get = () => {
                    credentials.get = original;
                    throw new DOMException('Synthetic prompt failure', 'UnknownError');
                };
            });
            await start.press('Enter');
            await failure.getByText('Could not use a passkey. Try again or use your password.', { exact: true }).waitFor();
            assert.ok(await start.isEnabled());
        }
        await start.press('Enter');
        await page.waitForURL(origin + '/dashboard');
    } finally {
        if (cdp && authenticatorId) await cdp.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId });
        await context.close();
    }
}

(async () => {
    if (evidence) await mkdir(evidence, { recursive: true });
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        await verify(browser, react, 'mobile', { enhanced: true, mobile: true });
        await verify(browser, react, 'desktop', { enhanced: true, delayEntry: true, reducedMotion: true });
        // An optional independent cache namespace permits a full extra ceremony without hitting the shared IP limit.
        await verify(browser, entryFail ?? react, 'blocked', { enhanced: false, blockEntry: true, readyOnly: !entryFail });
        await verify(browser, blade, 'blade', { enhanced: false });
        await verify(browser, react, 'no-js', { enhanced: true, javascript: false });
        await verify(browser, react, 'unsupported', { enhanced: true, unsupported: true });
        await verify(browser, react.replace('localhost', '127.0.0.1'), 'wrong-origin', { enhanced: true, wrongOrigin: true });
        const context = await browser.newContext();
        assert.equal((await context.request.get(disabled + '/login/passkey')).status(), 404);
        await context.close();
        console.log('PASS native Chrome passkey login: EN/ID ready, explicit waiting, cancel + retry, virtual login, Blade/no-JS/failed module fallback, delayed entry, reduced motion, inactive feature and unsupported browser/origin.');
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
