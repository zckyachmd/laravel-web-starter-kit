const assert = require('node:assert/strict');
const { chromium } = require('playwright');

const { AUTH_BROWSER_ORIGIN: origin, AUTH_BROWSER_PASSWORD: password } = process.env;
assert.match(origin ?? '', /^http:\/\/(?:127\.0\.0\.1|localhost):\d+$/);
assert.ok(password && password.length >= 12);

async function verify() {
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const context = await browser.newContext({ viewport: { width: 320, height: 760 }, colorScheme: 'light' });
        await context.route('**/*', (route) => new URL(route.request().url()).origin === origin
            ? route.continue() : route.abort());
        const page = await context.newPage();
        page.setDefaultTimeout(6000);
        const url = origin + '/account/preferences/pilot';
        await page.goto(url);
        await page.waitForURL(origin + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name="login"]').fill('pilot-detail-reviewer');
        await login.locator('[name="password"]').fill(password);
        await login.getByRole('button', { name: 'Masuk', exact: true }).click();
        await page.waitForURL(url);

        const group = page.locator('[data-preferences-theme-pilot]');
        await group.locator('[data-theme-choice="dark"]').waitFor();
        assert.equal(await group.locator('input[type="radio"]').count(), 3);
        assert.equal(await group.locator('input:checked').count(), 0);
        assert.equal(await page.locator('[data-preferences-theme-fallback]').count(), 0);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        const choiceRects = await group.locator('[data-theme-choice]').evaluateAll((choices) => choices.map((choice) => {
            const card = choice.getBoundingClientRect();
            const content = choice.querySelector('.account-theme-choice__label').getBoundingClientRect();
            const thumbnail = choice.querySelector('.account-theme-thumbnail').getBoundingClientRect();
            return {
                top: card.top, bottom: card.bottom, left: card.left, height: card.height,
                contained: content.left >= thumbnail.right && content.right <= card.right
                    && Math.abs((content.top + content.bottom) - (thumbnail.top + thumbnail.bottom)) < 2,
            };
        }));
        assert.ok(choiceRects.every((card, index) => card.height >= 44 && card.contained
            && (!index || (card.top > choiceRects[index - 1].bottom && card.left === choiceRects[0].left))));

        const fallback = await browser.newContext({ javaScriptEnabled: false, storageState: await context.storageState() });
        const fallbackPage = await fallback.newPage();
        const response = await fallbackPage.goto(url);
        assert.equal(response.status(), 200);
        assert.match(response.headers()['cache-control'], /\bno-store\b/);
        await fallbackPage.locator('[data-preferences-theme-fallback] [data-theme-choice="dark"]').waitFor();

        await group.locator('[data-theme-choice="dark"]').click();
        assert.equal(await group.locator('input[value="dark"]').isChecked(), true);
        await page.locator('[data-account-preferences-form] button[type="submit"]:not([form])').click();
        await page.waitForURL(origin + '/account/preferences');
        assert.equal(await page.locator('#preferences-appearance-dark').isChecked(), true);
        assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark');
        assert.equal(await page.locator('[data-preferences-theme-pilot]').count(), 0);

        const workspace = page.locator('#workspace-app');
        await workspace.waitFor();
        const reset = page.waitForResponse((candidate) => candidate.url() === origin + '/api/v1/account/preferences'
            && candidate.request().method() === 'PUT');
        const reload = page.waitForEvent('framenavigated', { predicate: (frame) => frame === page.mainFrame() });
        await workspace.getByRole('button', { name: 'Gunakan bawaan aplikasi' }).click();
        assert.equal((await reset).status(), 204);
        await reload;
        await workspace.locator('[data-theme-choice="system"]').waitFor();
        assert.equal(await workspace.locator('[data-theme-choice] input:checked').count(), 0);
        await page.goto(url);
        await group.locator('[data-theme-choice="system"]').waitFor();
        assert.equal(await group.locator('input:checked').count(), 0);
        console.log('Preferences theme pilot: native save, canonical React reset, fallback, no-store, and 320px reflow passed.');
    } finally {
        await browser.close();
    }
}

verify().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
