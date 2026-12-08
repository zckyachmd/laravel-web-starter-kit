const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({
        ...(process.env.SELECT_CHROMIUM_PATH ? { executablePath: process.env.SELECT_CHROMIUM_PATH } : {}),
        args: ['--no-sandbox'],
    });
    const output = process.env.DESIGN_SCREENSHOT_DIR;
    const ports = { en: 8175, id: 8176 };

    try {
        for (const [locale, port] of Object.entries(ports)) {
            for (const [width, height, colorScheme] of [[320, 700, 'light'], [390, 844, 'dark'], [768, 900, 'light'], [1440, 900, 'light']]) {
                const context = await browser.newContext({ viewport: { width, height }, colorScheme });
                const base = 'http://127.0.0.1:' + port;
                await context.route('**/*', (route) => route.request().url().startsWith(base + '/') ? route.continue() : route.abort());
                const page = await context.newPage();

                const home = await page.goto(base + '/');
                assert.equal(home.status(), 200);
                assert.equal(await page.locator('html').getAttribute('lang'), locale);
                const signIn = page.getByRole('navigation').getByRole('link', { name: locale === 'id' ? 'Masuk' : 'Sign in' });
                assert(await signIn.isVisible());
                assert.match(await signIn.getAttribute('href'), /\/(sign-in|login)$/);
                assert(await page.evaluate(() => document.documentElement.scrollWidth === innerWidth), 'Landing overflow');
                if (output) await page.screenshot({ path: path.join(output, `public-${locale}-${width}-${colorScheme}.png`), fullPage: true });
                const art = page.locator('.public-hero__artwork');
                assert(await art.isVisible(), 'Artwork remains visible on small screens');
                const artBounds = await art.boundingBox();
                const copyBounds = await page.locator('.public-hero__body').boundingBox();
                assert(width <= 672 ? artBounds.y >= copyBounds.y + copyBounds.height - 1 : artBounds.x >= copyBounds.x + copyBounds.width - 1, 'Artwork does not overlap landing copy');
                const firstTab = page.locator('.public-skip');
                await page.keyboard.press('Tab');
                assert(await firstTab.evaluate((link) => link === document.activeElement));

                await page.emulateMedia({ media: 'print' });
                assert(!(await signIn.isVisible()), 'Sign-in navigation is not printed');
                assert(!(await art.isVisible()), 'Decorative artwork is not printed');
                assert(await page.getByRole('heading', { level: 1 }).isVisible());
                await page.emulateMedia({ media: 'screen' });

                const destination = new URL(await signIn.getAttribute('href'), base).href;
                const [signInResponse] = await Promise.all([
                    page.waitForResponse((response) => response.url() === destination && response.request().isNavigationRequest()),
                    signIn.click(),
                ]);
                await page.waitForURL(destination, { waitUntil: 'domcontentloaded' });
                await page.getByRole('heading', { level: 1, name: locale === 'id' ? (destination.endsWith('/login') ? 'Masuk ke akun' : 'Masuk') : 'Sign in', exact: true }).waitFor();
                assert.equal(signInResponse.status(), destination.endsWith('/sign-in') ? 503 : 200);
                assert(await page.evaluate(() => document.documentElement.scrollWidth === innerWidth), 'Sign-in overflow');
                if (output && width !== 320) await page.screenshot({ path: path.join(output, `sign-in-${locale}-${width}-${colorScheme}.png`), fullPage: true });

                const requests = [];
                page.on('request', (request) => requests.push(request.url()));
                const missingUrl = base + '/nonexistent-smoke-page';
                const missing = await page.goto(missingUrl);
                assert.equal(missing.status(), 404);
                assert.equal(await page.locator('html').getAttribute('lang'), locale);
                assert(await page.getByText('HTTP 404', { exact: true }).isVisible());
                assert(await page.evaluate(() => document.documentElement.scrollWidth === innerWidth), 'Error overflow');
                assert.deepEqual(requests.filter((url) => !url.endsWith('/favicon.ico')), [missingUrl]);
                if (output) await page.screenshot({ path: path.join(output, `error-404-${locale}-${width}-${colorScheme}.png`), fullPage: true });
                console.log('Public surfaces:', locale, width, colorScheme);
                await context.close();
            }
        }
        const publicAuthScreens = ['login', 'register', 'forgot-password', 'forgot-sent', 'reset-password'];
        const securityAuthScreens = ['verify-email', 'confirm-password', 'two-factor', 'recovery-code', 'passkey'];
        const authScreens = [...publicAuthScreens, ...securityAuthScreens];
        for (const [locale, width, height, colorScheme] of [['id', 320, 700, 'light'], ['id', 390, 844, 'dark'], ['en', 390, 844, 'light'], ['en', 1440, 900, 'light']]) {
            const context = await browser.newContext({ viewport: { width, height }, colorScheme });
            const origin = 'http://127.0.0.1:' + ports[locale];
            await context.route('**/*', (route) => route.request().url().startsWith(origin + '/') ? route.continue() : route.abort());
            const page = await context.newPage();
            const base = origin + '/__dev/auth/';
            const query = '?lang=' + locale + '&theme=' + colorScheme;

            await page.goto(base + 'index' + query);
            const catalog = page.getByRole('navigation', { name: locale === 'id' ? 'Akses akun' : 'Account access' });
            assert.equal(await catalog.locator('section').first().getByRole('link').count(), publicAuthScreens.length);
            assert.equal(await catalog.locator('section').last().getByRole('link').count(), securityAuthScreens.length);
            assert(await page.evaluate(() => document.documentElement.scrollWidth === innerWidth), 'Auth catalog overflow');
            if (output) await page.screenshot({ path: path.join(output, `auth-index-${locale}-${width}-${colorScheme}.png`), fullPage: true });
            await catalog.getByRole('link', { name: locale === 'id' ? 'Masuk ke akun' : 'Sign in', exact: true }).focus();
            await page.keyboard.press('Enter');
            await page.waitForURL(base + 'login' + query);

            for (const screen of authScreens) {
                const response = await page.goto(base + screen + query);
                assert.equal(response.status(), 200);
                assert.equal(await page.locator('html').getAttribute('lang'), locale);
                assert(await page.getByRole('heading', { level: 1 }).isVisible());
                assert.equal(await page.locator('form').count(), 0, 'Preview never posts credentials');
                assert(await page.evaluate(() => document.documentElement.scrollWidth === innerWidth), screen + ' overflow');
                const isSecurity = securityAuthScreens.includes(screen);
                assert.equal(await page.locator('.auth-card--security').count(), Number(isSecurity));
                assert.equal(await page.locator('.auth-brand').isVisible(), !isSecurity && width > 672);
                if (output) await page.screenshot({ path: path.join(output, `auth-${screen}-${locale}-${width}-${colorScheme}.png`), fullPage: true });
            }

            await page.goto(base + 'login' + query);
            const password = page.locator('#auth-password');
            const passwordToggle = page.locator('[data-ui-password-toggle]');
            await passwordToggle.waitFor();
            await password.focus();
            await page.keyboard.press('Tab');
            assert.equal(await passwordToggle.evaluate((el) => document.activeElement === el && el.matches(':focus-visible')), true);
            await page.keyboard.press('Enter');
            assert.equal(await password.getAttribute('type'), 'text');
            assert.equal(await passwordToggle.getAttribute('aria-pressed'), 'true');
            await page.keyboard.press('Space');
            assert.equal(await password.getAttribute('type'), 'password');
            assert.equal(await passwordToggle.getAttribute('aria-pressed'), 'false');
            await passwordToggle.click();
            assert.equal(await password.getAttribute('type'), 'text');

            await Promise.all([
                page.waitForURL('**/login?**state=google'),
                page.getByRole('link', { name: locale === 'id' ? 'Lanjutkan dengan Google' : 'Continue with Google' }).click(),
            ]);
            assert.equal(new URL(page.url()).origin, origin);
            assert(await page.getByRole('status').isVisible(), 'Google dummy reports unavailability locally');
            await page.goto(base + 'forgot-password' + query);
            await page.locator('.auth-form').getByRole('link').click();
            await page.waitForURL(base + 'forgot-sent' + query);
            await page.getByRole('link', { name: locale === 'id' ? 'Gunakan email lain' : 'Use a different email', exact: true }).click();
            await page.waitForURL(base + 'forgot-password' + query);

            await page.goto(base + 'confirm-password' + query);
            const previewPassword = page.locator('#auth-password');
            await previewPassword.fill('local-preview-only');
            await page.locator('[data-auth-preview-ready]').click();
            assert.equal(page.url(), base + 'confirm-password' + query);
            assert.equal(await previewPassword.inputValue(), 'local-preview-only');
            assert(await page.locator('[data-auth-preview-feedback]').isVisible());

            await page.goto(base + 'passkey' + query);
            await page.locator('[data-auth-preview-ready]').click();
            assert.equal(page.url(), base + 'passkey' + query);
            assert(await page.locator('[data-auth-preview-feedback]').isVisible());
            await page.getByRole('link', { name: locale === 'id' ? 'Kembali ke halaman masuk' : 'Back to sign in', exact: true }).click();
            await page.waitForURL(base + 'login' + query);

            if (width === 320) {
                const forgot = page.locator('.auth-field__heading .auth-text-link');
                assert((await forgot.boundingBox()).height >= 44, 'Forgot password has a 44px touch target');
                await page.addStyleTag({ content: 'html { font-size: 200% !important; }' });
                assert(await page.evaluate(() => document.documentElement.scrollWidth === innerWidth), 'Auth preview reflows at 320px / 200% text');
            }

            await page.goto(base + 'two-factor' + query);
            await Promise.all([
                page.waitForURL('**/recovery-code?**'),
                page.getByRole('link', { name: locale === 'id' ? 'Gunakan kode pemulihan' : 'Use a recovery code' }).click(),
            ]);
            assert.equal(await page.locator('#auth-recovery_code').count(), 1);
            await page.getByRole('link', { name: locale === 'id' ? 'Kembali ke kode autentikator' : 'Back to authenticator code', exact: true }).focus();
            await page.keyboard.press('Enter');
            await page.waitForURL(base + 'two-factor' + query);
            await context.close();
        }
        console.log('Ten auth screens checked in both locales and viewport variants; preview does not submit credentials.');

        if (process.env.DESIGN_MAIL_RENDER) {
            const html = fs.readFileSync(process.env.DESIGN_MAIL_RENDER, 'utf8');

            for (const [width, height, colorScheme] of [[320, 720, 'light'], [390, 820, 'dark'], [780, 690, 'light']]) {
                const page = await browser.newPage({ viewport: { width, height }, colorScheme });
                await page.route('**/*', (route) => route.abort());
                await page.setContent(html);
                assert.equal(await page.locator('html').getAttribute('lang'), 'id');
                assert(await page.getByRole('heading', { name: 'Atur ulang kata sandi' }).isVisible());
                assert(await page.locator('.header a').isVisible(), 'Text brand visible with images blocked');
                assert.equal(await page.locator('img').count(), 0, 'Email does not need an image');
                assert(await page.getByText('Pemberitahuan akun', { exact: true }).isVisible());
                assert(await page.getByText('Tautan cadangan', { exact: true }).isVisible());
                const header = await page.locator('.letterhead').boundingBox();
                const body = await page.locator('.inner-body').boundingBox();
                assert(Math.abs(header.x - body.x) <= 4, 'Letterhead aligns with the message card');
                const action = page.getByRole('link', { name: 'Atur ulang kata sandi' });
                assert.match(await action.getAttribute('href'), /^https:\/\/workspace\.example\.invalid\/account\/reset/);
                assert(await page.evaluate(() => document.documentElement.scrollWidth === innerWidth), 'Email overflow');
                const background = await page.locator('.inner-body').evaluate((node) => getComputedStyle(node).backgroundColor);
                const type = await page.evaluate(() => {
                    const selectors = ['.letterhead-name a', '.letterhead-label', '.inner-body h1', '.content-cell > p', '.button-primary', '.subcopy-box strong', '.footer p'];
                    return selectors.map(selector => {
                        const el = document.querySelector(selector);
                        if (!el) throw new Error('Missing type role: ' + selector);
                        const style = getComputedStyle(el);
                        return [style.fontFamily, style.fontSize];
                    });
                });
                assert.equal(new Set(type.map(([family]) => family)).size, 1, 'All email roles use the same font stack');
                assert.match(type[0][0], /Plus Jakarta Sans/);
                assert.equal(type[2][1], width <= 600 ? '26px' : '30px');
                assert.equal(type[3][1], '16px');
                assert.equal(background, colorScheme === 'dark' ? 'rgb(32, 32, 31)' : 'rgb(255, 254, 249)');
                if (output) await page.screenshot({ path: path.join(output, `mail-account-id-${width}-${colorScheme}.png`), fullPage: true });
                await page.close();
            }
            console.log('Laravel-rendered email passed desktop and mobile Chromium layout checks.');
        }

        console.log('Public surface browser matrix passed (8 viewport/locale combinations).');
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
