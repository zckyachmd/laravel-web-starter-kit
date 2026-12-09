const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const { mkdir } = require('node:fs/promises');
const { join } = require('node:path');

const { PROFILE_LEGACY_ORIGIN: origin, PROFILE_LEGACY_PUBLIC_ORIGIN: publicOrigin, AUTH_BROWSER_PASSWORD: password,
    PROFILE_LEGACY_CAPTURE_DIR: evidence, PROFILE_LEGACY_VERIFY } = process.env;
const verifyEmail = PROFILE_LEGACY_VERIFY === 'true';
const mobile = process.env.PROFILE_LEGACY_MOBILE === 'true';
for (const url of [origin, publicOrigin]) assert.match(url ?? '', /^http:\/\/localhost:\d+$/);
assert.ok(password && password.length >= 12);

const profile = '/account/profile';
const edit = profile + '/edit';
const legacy = edit + '?legacy=1';
const api = '/api/v1/account/profile';
const mixedEmail = 'Legacy-Profile@Example.test';
const savedName = 'Legacy Profile Updated';

async function signIn(browser, username) {
    const context = await browser.newContext({
        viewport: mobile ? { width: 390, height: 1050 } : { width: 1440, height: 1160 },
        colorScheme: verifyEmail ? 'light' : 'dark',
        reducedMotion: 'reduce',
    });
    try {
        await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
        const page = await context.newPage();
        await page.goto(origin + edit);
        await page.waitForURL(origin + '/login');
        const login = page.locator('form.auth-form[action$="/login"]');
        await login.locator('[name=login]').fill(username);
        await login.locator('[name=password]').fill(password);
        await login.locator('button[type=submit]').click();
        await page.waitForURL(origin + edit);
        return { context, page };
    } catch (error) {
        await context.close();
        throw error;
    }
}

async function verify() {
    if (evidence) await mkdir(evidence, { recursive: true });
    const browser = await chromium.launch({ executablePath: process.env.SELECT_CHROMIUM_PATH || undefined });
    try {
        const anonymous = await browser.newContext();
        try {
            const guest = await anonymous.request.get(origin + legacy, { maxRedirects: 0 });
            assert.equal(guest.status(), 302);
            assert.equal(new URL(guest.headers().location, origin).pathname, '/login');
            assert.equal((await anonymous.request.get(publicOrigin + legacy)).status(), 404);
        } finally {
            await anonymous.close();
        }

        const { context, page } = await signIn(browser, 'legacy-profile');
        const otherSession = await signIn(browser, 'legacy-profile');
        try {
            const react = page.locator('#workspace-app form.profile-editor');
            await react.waitFor();
            assert.equal(await react.locator('[name=email]').inputValue(), mixedEmail);
            const readProfile = async () => (await (await context.request.get(origin + api)).json()).data;
            const original = await readProfile();
            assert.equal(await react.getByRole('checkbox').count(), 0);
            const email = react.locator('[name=email]');
            const currentPassword = react.locator('[name=current_password]');
            const name = react.locator('[name=name]');
            const save = react.locator('button[type=submit]');

            const capture = async (state) => {
                if (!evidence) return;
                assert.equal(await currentPassword.inputValue(), '');
                await page.evaluate(() => document.fonts.ready);
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
                const action = await save.boundingBox();
                const footer = await page.locator('.app-shell-footer').boundingBox();
                assert.ok(action && footer && action.y + action.height <= footer.y + 1, 'Save action must not be obscured by the footer');
                const name = (mobile ? 'mobile-' : '') + (verifyEmail ? 'en-light-' : 'id-dark-') + state + '.png';
                await page.screenshot({ path: join(evidence, name), animations: 'disabled' });
            };
            await capture('original');

            await name.fill(savedName);
            await currentPassword.fill('wrong-fixture');
            const failed = page.waitForResponse(response => response.url() === origin + api && response.request().method() === 'PATCH');
            await save.press('Enter');
            assert.equal((await failed).status(), 422);
            await react.locator('[name=current_password][aria-invalid=true]').waitFor();
            assert.equal(await currentPassword.inputValue(), '');
            assert.deepEqual(await readProfile(), original);
            await capture('password-error');

            const submit = async () => {
                await currentPassword.fill(password);
                const saved = page.waitForResponse(response => response.url() === origin + api && response.request().method() === 'PATCH');
                await save.press('Enter');
                const response = await saved;
                assert.equal(response.status(), 200);
                return response;
            };

            // Case-only edits do not become an email update.
            await email.fill(mixedEmail.toLowerCase());
            const unchanged = await submit();
            const unchangedBody = unchanged.request().postDataJSON();
            assert.equal(Object.hasOwn(unchangedBody, 'email'), false);
            assert.deepEqual((await unchanged.json()).data, {
                name: savedName, username: original.username, email: mixedEmail,
            });
            await page.waitForURL(origin + profile);
            assert.equal((await readProfile()).email, mixedEmail);
            assert.equal((await otherSession.context.request.get(origin + api)).status(), 200);

            await page.goto(origin + edit);
            await react.waitFor();
            const changedEmail = 'new-contact@example.test';
            await email.evaluate(element => { element.value = 'silently-replaced@example.test'; });
            await currentPassword.fill(password);
            const unnoticed = [];
            const observeWrite = request => { if (request.method() === 'PATCH') unnoticed.push(request.url()); };
            page.on('request', observeWrite);
            await save.press('Enter');
            await react.locator('[name=email][aria-invalid=true]').waitFor();
            assert.deepEqual(unnoticed, []);
            page.off('request', observeWrite);
            assert.equal((await readProfile()).email, mixedEmail);
            await email.fill(changedEmail);
            await currentPassword.clear();
            await react.locator('[name=email][aria-invalid=true]').waitFor({ state: 'detached' });
            await capture('changed-email');
            const changed = await submit();
            assert.equal(changed.request().postDataJSON().email, changedEmail);
            if (verifyEmail) {
                await page.waitForURL(origin + '/email/verify');
                await page.locator('#auth-title').waitFor();
                assert.equal((await context.request.get(origin + api)).status(), 403);
            } else {
                await page.waitForURL(origin + profile);
                await page.locator('#workspace-app').getByRole('heading', { name: savedName, exact: true }).waitFor();
                assert.equal((await readProfile()).email, changedEmail);
            }
            assert.equal((await otherSession.context.request.get(origin + api)).status(), 401);
        } finally {
            await otherSession.context.close();
            await context.close();
        }

        const old = await signIn(browser, 'legacy-native');
        try {
            const noScript = await browser.newContext({ javaScriptEnabled: false, storageState: await old.context.storageState() });
            try {
                const page = await noScript.newPage();
                await page.goto(origin + legacy);
                const native = page.locator('form[data-account-profile-edit][action$="/user/profile-information"]');
                await native.waitFor();
                assert.equal(await page.locator('#workspace-app').count(), 0);
                assert.equal(await native.getAttribute('method'), 'post');
                assert.equal(await native.locator('[name=_method]').inputValue(), 'PUT');
                assert.ok(await native.locator('[name=_token]').inputValue());
                await native.locator('[name=name]').fill('Native Profile Updated');
                await native.locator('[name=current_password]').fill(password);
                const saved = page.waitForResponse(response => response.url() === origin + '/user/profile-information'
                    && response.request().method() === 'POST' && response.request().isNavigationRequest());
                await native.locator('button[type=submit]').press('Enter');
                assert.ok([302, 303].includes((await saved).status()));
                await page.waitForURL(origin + profile);
                const account = await (await noScript.request.get(origin + api)).json();
                assert.equal(account.data.name, 'Native Profile Updated');
                assert.equal(account.data.email, 'Native-Legacy@Example.test');
            } finally {
                await noScript.close();
            }
        } finally {
            await old.context.close();
        }

        const modern = await signIn(browser, 'modern-profile');
        try {
            await modern.page.goto(origin + legacy);
            await modern.page.locator('#workspace-app form.profile-editor').waitFor();
            assert.equal(await modern.page.locator('form[data-account-profile-edit]').count(), 0);
            assert.equal(await modern.page.locator('form.profile-editor').getByRole('checkbox').count(), 0);
        } finally {
            await modern.context.close();
        }
        console.log('PASS legacy profile: unchanged mixed-case address, real change via current password, native fallback, canonical account, guest & public guard.');
    } finally {
        await browser.close();
    }
}

verify().catch(error => {
    console.error(String(error).replaceAll(password, '[fixture password]'));
    process.exitCode = 1;
});
