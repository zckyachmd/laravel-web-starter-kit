const assert = require('node:assert/strict');
const { mkdir } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require('playwright');

const { VERIFY_REACT_ORIGIN: react, VERIFY_BLADE_ORIGIN: blade, AUTH_BROWSER_PASSWORD: password, VERIFY_REVIEW_DIR: evidence } = process.env;
for (const origin of [react, blade]) assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);

async function run(browser, { origin, mode, width, height, theme, locale, javascript, enhanced }) {
    const context = await browser.newContext({ viewport: { width, height }, colorScheme: theme, javaScriptEnabled: javascript });
    await context.route('**/*', (route) => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
    try {
        const page = await context.newPage();
        const path = '/email/verify';
        await page.goto(origin + path);
        const login = page.locator('form[action$="/login"]');
        await login.locator('[name=login]').fill('verify-' + mode);
        await login.locator('[name=password]').fill(password);
        await login.locator('button[type=submit]').click();
        await page.waitForURL(origin + path);
        const card = page.locator('.auth-card');
        const target = card.locator('[data-auth-verify-email-react]');
        if (enhanced) await target.waitFor();
        else assert.equal(await target.isVisible(), false);
        const label = locale === 'id' ? 'Kirim ulang tautan' : 'Resend verification link';
        const sent = locale === 'id' ? 'Tautan verifikasi baru sudah dikirim.' : 'A new verification link was sent.';
        const feedback = card.getByRole('status');
        assert.equal(await feedback.count(), 1);
        assert.equal(await feedback.filter({ hasText: sent }).count(), 0);
        const resend = card.getByRole('button', { name: label, exact: true });
        const logout = card.getByRole('button', { name: locale === 'id' ? 'Keluar' : 'Sign out', exact: true });
        const shot = async (state) => {
            if (evidence && enhanced) await page.screenshot({ path: join(evidence, mode + '-' + state + '.png'), animations: 'disabled' });
        };
        assert.equal(await resend.count(), 1);
        assert.equal(await logout.count(), 1);
        assert.equal(await page.locator('meta[name=robots]').getAttribute('content'), 'noindex, nofollow');
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        assert.ok(await resend.locator('xpath=ancestor::form').locator('[name=_token]').inputValue());
        await shot('notice');
        const posted = page.waitForResponse((response) => response.request().method() === 'POST' && response.url().endsWith('/email/verification-notification'));
        await resend.click();
        assert.equal((await posted).status(), 302);
        const success = feedback.filter({ hasText: sent });
        await success.waitFor();
        if (enhanced) await target.waitFor();
        assert.equal(await feedback.count(), 1);
        assert.ok(await success.evaluate((notice) => notice.classList.contains('ui-alert--info')));
        await shot('sent');
        await logout.click();
        await page.goto(origin + path);
        await page.waitForURL(origin + '/login');
    } finally {
        await context.close();
    }
}

(async () => {
    if (evidence) await mkdir(evidence, { recursive: true });
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        for (const entry of [
            { origin: react, mode: 'mobile', width: 320, height: 780, theme: 'dark', locale: 'id', javascript: true, enhanced: true },
            { origin: react, mode: 'desktop', width: 1280, height: 900, theme: 'light', locale: 'en', javascript: true, enhanced: true },
            { origin: react, mode: 'no-js', width: 320, height: 780, theme: 'dark', locale: 'id', javascript: false, enhanced: false },
            { origin: blade, mode: 'rollback', width: 1280, height: 900, theme: 'light', locale: 'en', javascript: true, enhanced: false },
        ]) await run(browser, entry);
        console.log('PASS email verification: EN/ID notice, native resend, real sent feedback, logout, no JS, and Blade rollback.');
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
