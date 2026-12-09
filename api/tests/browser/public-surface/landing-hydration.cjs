const assert = require('node:assert/strict');
const { mkdirSync } = require('node:fs');
const { join } = require('node:path');
const { chromium } = require('playwright');

const { LANDING_HYBRID: hybrid, LANDING_PUBLIC: publicOnly, LANDING_INTERNAL: internal,
    LANDING_ROLLBACK: rollback, LANDING_CAPTURE_DIR: captures, LANDING_FIXTURE_PASSWORD: password } = process.env;

for (const origin of [hybrid, publicOnly, internal, rollback]) assert.match(origin ?? '', /^http:\/\/localhost:\d+$/);
assert.ok(password?.length >= 12);
if (captures) mkdirSync(captures, { recursive: true });

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    const errors = [];

    async function session(origin, options) {
        const context = await browser.newContext(options);
        await context.route('**/*', (route) => new URL(route.request().url()).origin === origin
            ? route.continue() : route.abort());
        const page = await context.newPage();
        page.on('pageerror', () => errors.push('Uncaught browser error'));
        page.on('console', (message) => {
            if (message.type() === 'error' && /hydration|React error #4(18|23|25)/i.test(message.text())) {
                errors.push('Hydration mismatch');
            }
        });
        return { context, page };
    }

    async function verifyLanding(page, origin, { lang, theme, react, hasCTA, shot }) {
        const response = await page.goto(origin);
        assert.equal(response.status(), 200);
        assert.equal(response.headers()['x-robots-tag'], 'noindex');
        assert.equal(response.headers()['content-language'], lang);
        const html = await response.text();
        assert.match(html, /<h1 id="landing-title">[^<]+<\/h1>/);
        assert.match(html, /<meta name="robots" content="noindex, nofollow">/);
        assert.match(html, /<meta name="description" content="[^"]+">/);
        assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
        if (react) await page.locator('[data-react-landing-intro][data-react-ready]').waitFor();
        else assert.equal(await page.locator('[data-react-ready]').count(), 0);
        assert.equal(await page.locator('#landing-title').count(), 1);
        assert.match(await page.locator('#landing-title').innerText(), lang === 'id' ? /^Selamat datang/ : /^Welcome/);
        assert.equal(await page.locator('.public-hero a').count(), hasCTA ? 1 : 0);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        if (shot && captures) await page.screenshot({ path: join(captures, shot), animations: 'disabled' });
    }

    async function appearance(context, origin, theme) {
        await context.addCookies([{ name: 'starter_kit_appearance', value: theme, url: origin }]);
    }

    try {
        const desktop = await session(hybrid, { viewport: { width: 1280, height: 900 }, colorScheme: 'light' });
        await appearance(desktop.context, hybrid, 'light');
        await verifyLanding(desktop.page, hybrid, { lang: 'en', theme: 'light', react: true, hasCTA: true, shot: 'desktop-en-light.png' });
        await desktop.page.locator('.public-hero a').click();
        await desktop.page.waitForURL(hybrid + '/login');
        const login = desktop.page.locator('form[action$="/login"]');
        await login.locator('[name=login]').fill('landing-fixture');
        await login.locator('[name=password]').fill(password);
        await login.locator('button[type=submit]').click();
        await desktop.page.waitForURL(hybrid + '/dashboard');
        await verifyLanding(desktop.page, hybrid, { lang: 'en', theme: 'system', react: true, hasCTA: true });
        await desktop.page.locator('.public-hero a').click();
        await desktop.page.waitForURL(hybrid + '/dashboard');
        await desktop.context.close();

        const device = { viewport: { width: 320, height: 820 }, colorScheme: 'dark' };
        const mobile = await session(hybrid, device);
        await appearance(mobile.context, hybrid, 'dark');
        await mobile.page.goto(hybrid + '/login?lang=id');
        await verifyLanding(mobile.page, hybrid, { lang: 'id', theme: 'dark', react: true, hasCTA: true, shot: 'mobile-id-dark.png' });
        await mobile.context.close();

        const publicSession = await session(publicOnly, device);
        await appearance(publicSession.context, publicOnly, 'dark');
        await verifyLanding(publicSession.page, publicOnly, { lang: 'id', theme: 'dark', react: true, hasCTA: false, shot: 'mobile-id-dark-public.png' });
        await publicSession.context.close();

        const native = await session(publicOnly, { ...device, javaScriptEnabled: false });
        await appearance(native.context, publicOnly, 'dark');
        await verifyLanding(native.page, publicOnly, { lang: 'id', theme: 'dark', react: false, hasCTA: false });
        assert.equal(await native.page.locator('[data-react-landing-intro]').count(), 1);
        await native.context.close();

        const fallback = await session(rollback, device);
        await appearance(fallback.context, rollback, 'dark');
        await verifyLanding(fallback.page, rollback, { lang: 'en', theme: 'dark', react: false, hasCTA: true });
        assert.equal(await fallback.page.locator('[data-react-landing-intro]').count(), 0);
        await fallback.context.close();

        const closed = await session(internal, device);
        await closed.page.goto(internal);
        await closed.page.waitForURL(internal + '/login');
        assert.equal(await closed.page.locator('#landing-title').count(), 0);
        await closed.context.close();
        assert.deepEqual(errors, []);
        console.log('PASS: Chrome hybrid EN/light + ID/dark at 320px, guest/signed-in CTA, public, internal, Blade rollback and no JS.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(String(error).replaceAll(password, '[fixture password]'));
    process.exitCode = 1;
});
