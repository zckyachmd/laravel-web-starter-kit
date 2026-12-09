const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { mkdirSync } = require('node:fs');
const { join } = require('node:path');
const { chromium } = require('playwright');

const origin = process.env.AUTH_CHALLENGE_ORIGIN;
const rollback = process.env.AUTH_CHALLENGE_ROLLBACK_ORIGIN;
const password = process.env.AUTH_CHALLENGE_PASSWORD;
const recovery = process.env.AUTH_CHALLENGE_RECOVERY;
const capture = process.env.AUTH_CHALLENGE_CAPTURE_DIR;

for (const url of [origin, rollback]) assert.match(url ?? '', /^http:\/\/localhost:\d+$/);
assert.ok(password?.length >= 12 && recovery?.length >= 12);
if (capture) mkdirSync(capture, { recursive: true });

async function signIn(page, url, username, enhanced = url === origin) {
    await page.goto(url + '/login');
    const form = page.locator('form[action$="/login"]');
    if (enhanced) {
        await page.locator('[data-auth-entry=login]:not([hidden])').waitFor();
    }
    await form.locator('[name=login]').fill(username);
    await form.locator('[name=password]').fill(password);
    await Promise.all([
        page.waitForURL(url + '/two-factor-challenge'),
        form.locator('button[type=submit]').click(),
    ]);
}

async function assertHandoff(response, field, secret) {
    const html = await response.text();
    const json = html.match(/<script type="application\/json" id="auth-challenge-data">(.+?)<\/script>/s)?.[1];
    assert.ok(json);
    const data = JSON.parse(json);
    assert.deepEqual(Object.keys(data), [
        'name', 'label', 'hint', 'error', 'submit', 'action', 'csrf', 'status', 'errors', 'errorHeading', 'navigation',
    ]);
    assert.equal(new URL(data.action).origin, origin);
    assert.ok(data.csrf.length > 0);
    assert.equal(data.name, field);
    assert.equal(typeof data.error, 'string');
    assert.ok(!json.includes(secret), 'The presentation handoff must not contain the submitted factor');
}

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const [mode, viewport, colorScheme, language] of [
            ['mobile', { width: 320, height: 820 }, 'dark', 'id'],
            ['desktop', { width: 1280, height: 900 }, 'light', 'en'],
        ]) {
            const context = await browser.newContext({ viewport, colorScheme });
            await context.route('**/*', (route) => new URL(route.request().url()).origin === origin
                ? route.continue() : route.abort());
            const page = await context.newPage();
            await page.goto(origin + '/login?lang=' + language);
            const username = 'challenge-' + mode;
            const controls = page.locator('[data-auth-challenge-controls]:not([hidden])');
            const nav = page.locator('[data-auth-challenge-navigation]');
            const back = page.locator('[data-auth-challenge-back] button[type=submit]');
            const form = page.locator('form[action$="/two-factor-challenge"]');
            const otp = controls.locator('input[name=code]');
            const recoveryField = controls.locator('input[name=recovery_code]');
            const submit = controls.locator('button[type=submit]');
            const shot = async (name) => {
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                const heading = await page.locator('#auth-title').boundingBox();
                const backBox = await back.boundingBox();
                assert.ok(backBox && heading && backBox.y + backBox.height <= heading.y);
                assert.ok(Math.abs(backBox.x - heading.x) < 1 && backBox.height >= 44);
                if (capture) {
                    const values = await controls.locator('input:not([type=hidden])').evaluateAll((inputs) => inputs.map((input) => input.value));
                    assert.ok(values.every((value) => value === ''), 'Never capture an entered code');
                    await page.evaluate(() => document.fonts.ready);
                    await page.screenshot({ path: join(capture, mode + '-' + name + '.png'), animations: 'disabled' });
                }
            };
            const redError = async (field) => {
                assert.ok(await field.evaluate((input) => {
                    const error = document.getElementById(input.id + '-error');
                    const hint = document.getElementById(input.id + '-hint');
                    const reference = document.createElement('span');
                    reference.style.color = 'var(--danger)';
                    error.append(reference);
                    const color = getComputedStyle(error).color;
                    const matches = color === getComputedStyle(reference).color && color !== getComputedStyle(hint).color;
                    reference.remove();
                    return matches && input.getAttribute('aria-describedby').split(' ').includes(error.id);
                }));
            };
            const currentCode = () => execFileSync('php', ['-r',
                String.raw`require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $user=\App\Models\User::where("username",$argv[1])->firstOrFail(); echo app(\PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp(\Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret));`,
                username], { encoding: 'utf8' }).trim();

            await signIn(page, origin, username);
            await otp.waitFor();
            await controls.locator('[data-auth-challenge-navigation]').waitFor();
            assert.equal(await page.locator('form[data-auth-challenge-back][method=post]').count(), 1);
            assert.equal(await controls.locator('form.auth-form[method=post]').count(), 1);
            assert.equal(await page.locator('[data-auth-challenge-fallback]').count(), 0);
            assert.equal(await page.locator('#auth-challenge-data').count(), 0);
            if (mode === 'mobile') {
                const missingCsrf = await context.request.post(origin + '/two-factor-challenge', { form: {}, maxRedirects: 0 });
                assert.equal(missingCsrf.status(), 419);
            }
            assert.equal(await otp.count(), 1);
            assert.equal(await controls.locator('[aria-hidden=true] span').count(), 6);
            assert.equal(await page.evaluate(() => document.activeElement?.matches('[name=code]')), false);
            await shot('01-authenticator');

            const good = currentCode();
            const wrong = good.slice(0, 5) + ((Number(good[5]) + 1) % 10);
            await otp.fill(wrong);
            const [invalidCode] = await Promise.all([page.waitForNavigation(), submit.click()]);
            await assertHandoff(invalidCode, 'code', wrong);
            await controls.getByRole('alert').filter({ hasText: /kode terbaru|latest code/i }).waitFor();
            await redError(otp);
            await shot('02-authenticator-error');

            const code = currentCode();
            await otp.evaluate((input, grouped) => {
                const clipboard = new DataTransfer();
                clipboard.setData('text/plain', grouped);
                input.focus();
                input.dispatchEvent(new ClipboardEvent('paste', { bubbles: true, cancelable: true, clipboardData: clipboard }));
            }, code.slice(0, 3) + '-' + code.slice(3));
            assert.equal(await otp.inputValue(), code);
            await otp.press('ArrowLeft');
            assert.equal(await otp.evaluate((input) => input.selectionStart), 5);
            const posted = page.waitForResponse((response) => response.url() === origin + '/two-factor-challenge'
                && response.request().method() === 'POST');
            await Promise.all([page.waitForURL(origin + '/dashboard'), submit.click()]);
            assert.equal((await posted).status(), 302);
            await page.request.post(origin + '/logout', {
                headers: { 'X-CSRF-TOKEN': await page.locator('form[action$="/logout"] [name=_token]').first().inputValue() },
            });

            await signIn(page, origin, username);
            await nav.getByRole('link').click();
            await page.waitForURL(origin + '/two-factor-challenge?method=recovery');
            await recoveryField.waitFor();
            await shot('03-recovery-code');
            assert.equal(await form.locator('[name=code]').count(), 0);
            await recoveryField.fill(recovery);
            await Promise.all([page.waitForURL(origin + '/dashboard'), submit.click()]);
            await page.request.post(origin + '/logout', {
                headers: { 'X-CSRF-TOKEN': await page.locator('form[action$="/logout"] [name=_token]').first().inputValue() },
            });

            await signIn(page, origin, username);
            await nav.getByRole('link').click();
            await recoveryField.fill(recovery);
            const [invalidRecovery] = await Promise.all([page.waitForNavigation(), submit.click()]);
            await assertHandoff(invalidRecovery, 'recovery_code', recovery);
            assert.ok(page.url().endsWith('?method=recovery'));
            await controls.getByRole('alert').filter({ hasText: /sudah dipakai|already been used/i }).waitFor();
            await redError(recoveryField);
            await shot('04-recovery-code-error');
            await Promise.all([page.waitForURL(origin + '/login'), back.click()]);
            await page.goto(origin + '/two-factor-challenge');
            await page.waitForURL(origin + '/login');
            await context.close();
        }

        for (const [mode, url, javascript, blockEntry] of [
            ['native', rollback, true, false],
            ['no-js', origin, false, false],
            ['blocked', origin, true, true],
        ]) {
            const context = await browser.newContext({ javaScriptEnabled: javascript });
            let blocked = false;
            await context.route('**/*', (route) => {
                const endpoint = new URL(route.request().url());
                if (blockEntry && /\/login-challenge(?:-[^/]+)?\.js$/.test(endpoint.pathname)) {
                    blocked = true;
                    return route.abort();
                }
                return endpoint.origin === url ? route.continue() : route.abort();
            });
            const page = await context.newPage();
            await signIn(page, url, 'challenge-' + mode, javascript && url === origin);
            assert.equal(await page.locator('[data-auth-challenge-controls]').isVisible(), false);
            if (url === origin) assert.equal(await page.locator('[data-auth-challenge-fallback]').isVisible(), true);
            if (blockEntry) assert.ok(blocked);
            await page.getByRole('link', { name: /kode pemulihan/i }).click();
            await page.locator('input[name=recovery_code]').fill(recovery);
            await Promise.all([page.waitForURL(url + '/dashboard'), page.locator('form[action$="/two-factor-challenge"] button[type=submit]').click()]);
            await context.close();
        }

        console.log('PASS TOTP/recovery native POST, alerts, caret/paste, one-use recovery, cancellation, CSRF rejection, JS-off/bundle-failed/Blade rollback.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(String(error).replace(/\b[0-9]{6}\b/g, '[code]').replaceAll(recovery, '[code]'));
    process.exitCode = 1;
});
