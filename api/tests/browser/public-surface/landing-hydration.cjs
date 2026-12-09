const assert = require('node:assert/strict');
const { mkdirSync } = require('node:fs');
const { readFile } = require('node:fs/promises');
const { join } = require('node:path');
const { chromium } = require('playwright');

const { LANDING_HYBRID: hybrid, LANDING_PUBLIC: publicOnly, LANDING_INTERNAL: internal,
    LANDING_ROLLBACK: rollback, LANDING_CAPTURE_DIR: captures, LANDING_SSR_TEST_DOCS: serverRendered, LANDING_FIXTURE_PASSWORD: password } = process.env;

for (const origin of [hybrid, publicOnly, internal, rollback]) assert.match(origin ?? '', /^http:\/\/localhost:\d+$/);
assert.ok(password?.length >= 12);
if (captures) mkdirSync(captures, { recursive: true });

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    const errors = [];

    async function session(origin, options, { blockLandingBundle = false } = {}) {
        const context = await browser.newContext(options);
        let blocked = 0;
        await context.route('**/*', (route) => {
            const request = route.request();
            const url = new URL(request.url());
            if (url.origin !== origin) return route.abort();
            if (blockLandingBundle && request.resourceType() === 'script' && /\/react-users-pilot(?:-[^/]+)?\.js$/.test(url.pathname)) {
                blocked++;
                return route.abort();
            }
            return route.continue();
        });
        const page = await context.newPage();
        page.on('pageerror', () => errors.push('Uncaught browser error'));
        page.on('console', (message) => {
            if (message.type() === 'error' && /hydration|React error #4(18|23|25)/i.test(message.text())) {
                errors.push('Hydration mismatch');
            }
        });
        return { context, page, blocked: () => blocked };
    }

    async function verifyLanding(page, origin, { lang, theme, react, hasCTA, shot }) {
        const response = await page.goto(origin);
        assert.equal(response.status(), 200);
        assert.equal(response.headers()['x-robots-tag'], 'noindex');
        assert.equal(response.headers()['content-language'], lang);
        const html = await response.text();
        const server = await page.evaluate((source) => {
            const doc = new DOMParser().parseFromString(source, 'text/html');
            return {
                lang: doc.documentElement.lang,
                heading: doc.querySelector('#landing-title')?.textContent,
                description: doc.querySelector('.public-hero__intro p')?.textContent,
                metadata: doc.querySelector('meta[name="description"]')?.content,
                robots: doc.querySelector('meta[name="robots"]')?.content,
                action: doc.querySelector('.public-hero a')?.getAttribute('href') ?? null,
                data: doc.querySelector('script#landing-hero-data')?.textContent ?? null,
            };
        }, html);
        const builtHero = page.locator('.public-hero__body[data-landing-hero-build]');
        assert.equal(await builtHero.count(), process.env.LANDING_EXPECT_HERO_BUILD === 'true' && origin !== rollback ? 1 : 0);
        assert.equal(server.lang, lang);
        assert.match(server.heading, lang === 'id' ? /^Selamat datang/ : /^Welcome/);
        assert.equal(server.robots, 'noindex, nofollow');
        const expectedDescription = hasCTA
            ? lang === 'id' ? 'Masuk untuk melanjutkan ke aplikasi.' : 'Sign in to continue to the application.'
            : lang === 'id' ? 'Halaman ini terbuka untuk semua orang.' : 'This page is open to everyone.';
        assert.equal(server.description, expectedDescription);
        assert.equal(server.metadata, expectedDescription);
        assert.equal(server.action, hasCTA ? origin + '/login' : null);
        assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
        if (react) {
            const hero = page.locator('[data-react-landing-intro][data-react-ready]');
            await hero.waitFor();
            const handoff = JSON.parse(server.data);
            assert.equal(handoff.title, server.heading);
            assert.equal(handoff.description, server.description);
            assert.equal(handoff.signIn?.href ?? null, server.action);
            assert.equal(await hero.locator('a').count(), hasCTA ? 1 : 0);
            if (hasCTA) assert.equal(await hero.locator('a').innerText(), handoff.signIn.label);
        } else {
            assert.equal(await page.locator('[data-react-ready]').count(), 0);
            if (!(await page.locator('[data-react-landing-intro]').count())) assert.equal(server.data, null);
        }
        assert.equal(await page.locator('#landing-title').count(), 1);
        assert.equal(await page.locator('#landing-title').innerText(), server.heading);
        assert.equal(await page.locator('.public-hero__intro p').innerText(), server.description);
        if (hasCTA) assert.equal(await page.locator('.public-hero a').getAttribute('href'), server.action);
        assert.equal(await page.locator('.public-hero a').count(), hasCTA ? 1 : 0);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        if (shot && captures) await page.screenshot({ path: join(captures, shot), animations: 'disabled' });
    }

    async function appearance(context, origin, theme) {
        await context.addCookies([{ name: 'starter_kit_appearance', value: theme, url: origin }]);
    }

    try {
        const desktopLight = { viewport: { width: 1440, height: 900 }, colorScheme: 'light' };
        const desktop = await session(hybrid, desktopLight);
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

        const hybridNative = await session(hybrid, { ...desktopLight, javaScriptEnabled: false });
        await appearance(hybridNative.context, hybrid, 'light');
        await verifyLanding(hybridNative.page, hybrid, { lang: 'en', theme: 'light', react: false, hasCTA: true });
        await hybridNative.page.locator('.public-hero a').press('Enter');
        await hybridNative.page.waitForURL(hybrid + '/login');
        await hybridNative.context.close();

        const degraded = await session(hybrid, desktopLight, { blockLandingBundle: true });
        await appearance(degraded.context, hybrid, 'light');
        await verifyLanding(degraded.page, hybrid, { lang: 'en', theme: 'light', react: false, hasCTA: true, shot: 'desktop-en-light-bundle-blocked.png' });
        assert.equal(await degraded.page.locator('[data-react-landing-intro]').count(), 1);
        assert.equal(degraded.blocked(), 1, 'Exercise a missing landing bundle, not the configured Blade rollback.');
        await degraded.page.locator('.public-hero a').press('Enter');
        await degraded.page.waitForURL(hybrid + '/login');
        await degraded.context.close();

        const fallback = await session(rollback, device);
        await appearance(fallback.context, rollback, 'dark');
        await verifyLanding(fallback.page, rollback, { lang: 'en', theme: 'dark', react: false, hasCTA: true });
        assert.equal(await fallback.page.locator('[data-react-landing-intro]').count(), 0);
        await fallback.context.close();

        const nativeFallback = await session(rollback, { ...desktopLight, javaScriptEnabled: false });
        await appearance(nativeFallback.context, rollback, 'light');
        await nativeFallback.page.goto(rollback + '/login?lang=id');
        await verifyLanding(nativeFallback.page, rollback, { lang: 'id', theme: 'light', react: false, hasCTA: true, shot: 'desktop-id-light-blade.png' });
        assert.equal(await nativeFallback.page.locator('[data-react-landing-intro]').count(), 0);
        await nativeFallback.page.locator('.public-hero a').press('Enter');
        await nativeFallback.page.waitForURL(rollback + '/login');
        await nativeFallback.context.close();

        // Optional: exercise the React-built fragment in the original Laravel shell, never in production.
        if (serverRendered) {
            for (const [mode, origin, options, lang, theme] of [
                ['hybrid', hybrid, desktopLight, 'en', 'light'],
                ['public', publicOnly, device, 'id', 'dark'],
            ]) {
                const useLanding = async (bridged) => {
                    const browserSession = await session(origin, { ...options, javaScriptEnabled: false });
                    try {
                        const { context, page } = browserSession;
                        await appearance(context, origin, theme);
                        if (bridged) {
                            const html = await readFile(join(serverRendered, mode + '.html'), 'utf8');
                            await page.route(origin + '/', async route => {
                                const original = await route.fetch({ maxRedirects: 0 });
                                await route.fulfill({ response: original, body: html });
                            });
                        }
                        await verifyLanding(page, origin, { lang, theme, react: false, hasCTA: mode === 'hybrid' });
                        await page.evaluate(() => document.fonts.ready);
                        const screenshot = await page.screenshot({ animations: 'disabled' });
                        if (mode === 'hybrid') {
                            await page.locator('.public-hero a').press('Enter');
                            await page.waitForURL(origin + '/login');
                        }
                        return screenshot;
                    } finally {
                        await browserSession.context.close();
                    }
                };
                const native = await useLanding(false);
                const built = await useLanding(true);
                assert.equal(built.equals(native), true, mode + ': React static hero must render identically without JavaScript');
            }
            console.log('PASS: React build-time hero in the Laravel shell, JavaScript off, pixel-exact hybrid/public initial render and native CTA.');
        }

        const closed = await session(internal, device);
        await closed.page.goto(internal);
        await closed.page.waitForURL(internal + '/login');
        assert.equal(await closed.page.locator('#landing-title').count(), 0);
        await closed.context.close();
        assert.deepEqual(errors, []);
        console.log('PASS: Chrome public/hybrid/internal, 1440/320, EN/ID light/dark, guest/signed-in CTA, initial SSR parity, Blade rollback, no JS and blocked hydration bundle.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(String(error).replaceAll(password, '[fixture password]'));
    process.exitCode = 1;
});
