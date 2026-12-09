const assert = require('node:assert/strict');
const { mkdir } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require('playwright');

const { VERIFY_REACT_ORIGIN: react, VERIFY_BLADE_ORIGIN: blade, AUTH_BROWSER_PASSWORD: password, VERIFY_REVIEW_DIR: evidence } = process.env;
for (const origin of [react, blade]) assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);

async function run(browser, { origin, mode, width, height, theme, locale, javascript, enhanced, blockEntry = false }) {
    const context = await browser.newContext({ viewport: { width, height }, colorScheme: theme, javaScriptEnabled: javascript });
    let blockedEntry = false;
    await context.route('**/*', (route) => {
        const url = new URL(route.request().url());
        if (blockEntry && /\/verify-email(?:-[^/]+)?\.js$/.test(url.pathname)) {
            blockedEntry = true;
            return route.abort();
        }
        return url.origin === origin || ['https://fonts.googleapis.com', 'https://fonts.gstatic.com'].includes(url.origin)
            ? route.continue() : route.abort();
    });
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
        if (enhanced) {
            await target.waitFor();
            assert.equal(await card.locator('[data-auth-verify-email-fallback]').count(), 0);
            assert.equal(await page.locator('#verify-email-page-data').count(), 0);
        } else {
            assert.equal(await target.isVisible(), false);
            if (origin === react) assert.equal(await card.locator('[data-auth-verify-email-fallback]').isVisible(), true);
        }
        const label = locale === 'id' ? 'Kirim ulang tautan' : 'Resend verification link';
        const sent = locale === 'id' ? 'Tautan verifikasi baru sudah dikirim.' : 'A new verification link was sent.';
        const feedback = card.getByRole('status');
        assert.equal(await feedback.count(), 1);
        assert.equal(await feedback.filter({ hasText: sent }).count(), 0);
        const resend = card.getByRole('button', { name: label, exact: true });
        const logout = card.getByRole('button', { name: locale === 'id' ? 'Keluar' : 'Sign out', exact: true });
        const shot = async (state) => {
            if (!evidence || (!enhanced && !['no-js', 'rollback'].includes(mode))) return;
            await page.waitForLoadState('load');
            await page.waitForFunction(
                () => [...document.fonts].some((font) => font.family.includes('Plus Jakarta Sans') && font.status === 'loaded'),
                null, { timeout: 12_000 },
            );
            const box = await card.boundingBox();
            assert.ok(box && box.x >= 0 && box.y >= 0 && box.x + box.width <= width && box.y + box.height <= height);
            await page.screenshot({ path: join(evidence, mode + '-' + state + '.png'), animations: 'disabled' });
        };
        assert.equal(await resend.count(), 1);
        assert.equal(await logout.count(), 1);
        assert.equal(await page.locator('meta[name=robots]').getAttribute('content'), 'noindex, nofollow');
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        assert.ok(await resend.locator('xpath=ancestor::form').locator('[name=_token]').inputValue());
        await shot('notice');
        if (enhanced) {
            const noToken = await context.request.post(origin + '/email/verification-notification', { form: {}, maxRedirects: 0 });
            assert.equal(noToken.status(), 419);
        }
        const posted = page.waitForResponse((response) => response.request().method() === 'POST' && response.url().endsWith('/email/verification-notification'));
        await resend.click();
        assert.equal((await posted).status(), 302);
        const success = feedback.filter({ hasText: sent });
        await success.waitFor();
        if (enhanced) await target.waitFor();
        assert.equal(await feedback.count(), 1);
        assert.ok(await success.evaluate((notice) => notice.classList.contains('ui-alert--info')));
        await shot('sent');
        if (blockEntry) assert.equal(blockedEntry, true);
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
            { origin: react, mode: 'mobile', width: 390, height: 844, theme: 'dark', locale: 'id', javascript: true, enhanced: true },
            { origin: react, mode: 'desktop', width: 1440, height: 900, theme: 'light', locale: 'en', javascript: true, enhanced: true },
            { origin: react, mode: 'no-js', width: 390, height: 844, theme: 'dark', locale: 'id', javascript: false, enhanced: false },
            { origin: react, mode: 'entry-failed', width: 1440, height: 900, theme: 'light', locale: 'en', javascript: true, enhanced: false, blockEntry: true },
            { origin: blade, mode: 'rollback', width: 1440, height: 900, theme: 'light', locale: 'en', javascript: true, enhanced: false },
        ]) await run(browser, entry);
        console.log('PASS email verification: EN/ID notice, native resend, real sent feedback, logout, CSRF rejection, no JS, failed JS entry, and Blade rollback.');
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
