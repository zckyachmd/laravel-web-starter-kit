const assert = require('node:assert/strict');
const [, , origin, scenario] = process.argv;
const { FIXTURE_PASSWORD: password, FIXTURE_RESET: token } = process.env;
assert.match(origin, /^http:\/\/127\.0\.0\.1:\d+$/);
assert.ok(password && token);

function client() {
    const cookies = new Map();

    return async (path, status, form) => {
        const headers = { Accept: 'text/html', Cookie: [...cookies.values()].join('; ') };
        const response = await fetch(origin + path, {
            redirect: 'manual', headers, ...(form ? { method: 'POST', body: new URLSearchParams(form) } : {}),
        });
        assert.equal(response.status, status, 'Unexpected response for ' + path.split(/[/?]/)[1]);
        for (const cookie of response.headers.getSetCookie()) {
            const [value] = cookie.split(';');
            cookies.set(value.split('=')[0], value);
        }
        return {
            html: await response.text(),
            location: response.headers.get('location'),
            robots: response.headers.get('x-robots-tag'),
        };
    };
}

function nativeForm(html, path, fields) {
    const form = html.match(new RegExp('<form[^>]*method="post"[^>]*action="[^"]*' + path + '"[^>]*>([\\s\\S]*?)</form>'))?.[1];
    assert.ok(form, 'Expected form action ' + path);
    const csrf = form.match(/<input[^>]*name="_token"[^>]*value="([^"]+)"/)?.[1];
    assert.ok(csrf, 'Expected native CSRF field on ' + path);
    for (const field of fields) assert.ok(form.includes('name="' + field + '"'), 'Missing native field: ' + field);
    return csrf;
}

(async () => {
    const guest = client();
    const featureGets = ['/register', '/forgot-password', '/reset-password/disabled', '/email/verify',
        '/user/confirm-password', '/user/confirmed-password-status', '/two-factor-challenge',
        '/two-factor-challenge?method=recovery', '/login/passkey', '/passkeys/login/options'];
    const featurePosts = ['/register', '/forgot-password', '/reset-password', '/email/verification-notification',
        '/user/confirm-password', '/two-factor-challenge', '/two-factor-challenge/cancel', '/passkeys/login'];
    await guest('/landing/pilot', 404);
    if (scenario !== 'internal') {
        const { html, robots } = await guest('/', 200);
        const publicOnly = scenario === 'public';
        const description = publicOnly ? 'This page is open to everyone.' : 'Sign in to continue to the application.';
        assert.equal(robots, 'noindex');
        assert.match(html, /<meta name="robots" content="noindex, nofollow">/);
        assert.match(html, /<title>[^<]+<\/title>/);
        assert.match(html, /<h1 id="landing-title">Welcome to [^<]+<\/h1>/);
        assert.ok(html.includes('<meta name="description" content="' + description + '">'));
        assert.ok(html.includes('<p>' + description + '</p>'));
        assert.equal(html.includes('data-react-landing-intro'), scenario !== 'hybrid-blade');
        if (publicOnly) {
            assert.doesNotMatch(html, /href="[^"]*\/(?:login|sign-in)"/);
            await guest('/sign-in', 404);
        } else {
            assert.match(html, /href="[^"]*\/login"/);
            assert.equal(new URL((await guest('/sign-in', 302)).location).pathname, '/login');
        }
    }
    if (scenario === 'public') {
        for (const path of ['/login', '/dashboard', ...featureGets]) await guest(path, 404);
        for (const path of ['/login', ...featurePosts]) await guest(path, 404, {});
    } else if (scenario === 'internal') {
        assert.equal(new URL((await guest('/', 302)).location).pathname, '/login');
        const { html } = await guest('/login', 200);
        const csrf = nativeForm(html, '/login', ['login', 'password']);
        assert.match(html, /id="auth-entry-data"/);
        assert.doesNotMatch(html, /href="[^"]*\/(?:register|forgot-password|login\/passkey)"/);
        for (const path of ['/sign-in', ...featureGets]) await guest(path, 404);
        // Fortify's disabled confirmation route is guarded after CSRF, so send the real guest token.
        for (const path of featurePosts) await guest(path, 404, { _token: csrf });
    } else {
        const react = scenario === 'hybrid-react';
        const markers = (html, id) => assert.equal(html.includes('id="' + id + '"'), react, 'Wrong renderer for ' + id);
        const get = (client, path) => client(path, 200).then(response => response.html);
        const login = await get(guest, '/login');
        const csrf = nativeForm(login, '/login', ['login', 'password']);
        markers(login, 'auth-entry-data');
        const badPassword = 'incorrect-cache-fixture-password';
        const failedLogin = await guest('/login', 302, { _token: csrf, login: 'cache-fixture', password: badPassword });
        assert.equal(new URL(failedLogin.location).pathname, '/login');
        const rejectedLogin = await get(guest, '/login');
        const retryCsrf = nativeForm(rejectedLogin, '/login', ['login', 'password']);
        assert.match(rejectedLogin, /name="login"[^>]*value="cache-fixture"/);
        assert.match(rejectedLogin, /id="auth-login-error"[^>]*>/);
        assert.ok(!rejectedLogin.includes(badPassword), 'Never persist the entered password');
        if (react) {
            const raw = rejectedLogin.match(/<script type="application\/json" id="auth-entry-data">(.+?)<\/script>/s)?.[1];
            assert.ok(raw);
            const data = JSON.parse(raw);
            assert.equal(data.csrf, retryCsrf);
            assert.equal(data.fields.login.value, 'cache-fixture');
            assert.equal(data.fields.password.value, null);
            const nativeError = rejectedLogin.match(/id="auth-login-error"[^>]*>([^<]+)</)?.[1]?.trim();
            assert.ok(nativeError);
            assert.equal(data.fields.login.error, nativeError);
            for (const link of [data.fields.password.link, data.passkey, data.navigation]) {
                assert.ok(link?.url && rejectedLogin.includes(`href="${link.url}"`));
            }
        }
        const register = await get(guest, '/register');
        nativeForm(register, '/register', ['email', 'password']);
        markers(register, 'auth-entry-data');
        const forgot = await get(guest, '/forgot-password');
        nativeForm(forgot, '/forgot-password', ['email']);
        markers(forgot, 'password-recovery-data');
        const reset = await get(guest, '/reset-password/' + encodeURIComponent(token) + '?email=cache-fixture%40example.test');
        nativeForm(reset, '/reset-password', ['email', 'password', 'token']);
        markers(reset, 'password-recovery-data');
        const passkey = await get(guest, '/login/passkey');
        markers(passkey, 'passkey-sign-in-data');
        assert.match(passkey, /data-passkey-form/);
        assert.match(passkey, /href="[^"]*\/login"/);
        await guest('/email/verify', 302);
        await guest('/user/confirm-password', 302);
        await guest('/two-factor-challenge', 302);

        await guest('/login', 302, { _token: retryCsrf, login: 'cache-fixture', password });
        const verify = await get(guest, '/email/verify');
        const resendCsrf = nativeForm(verify, '/email/verification-notification', []);
        nativeForm(verify, '/logout', []);
        markers(verify, 'verify-email-page-data');
        await guest('/email/verification-notification', 419, {});
        assert.equal(new URL((await guest('/email/verification-notification', 302, { _token: resendCsrf })).location).pathname, '/email/verify');
        const resent = await get(guest, '/email/verify');
        assert.match(resent, /A new verification link was sent\./);
        assert.equal((resent.match(/role="status" class="ui-alert ui-alert--info"/g) ?? []).length, 1);

        const confirmer = client();
        const signInCsrf = nativeForm(await get(confirmer, '/login'), '/login', ['password']);
        await confirmer('/login', 302, { _token: signInCsrf, login: 'confirm-fixture', password });
        assert.equal(new URL((await confirmer('/account/security', 302)).location).pathname, '/user/confirm-password');
        const confirmation = await get(confirmer, '/user/confirm-password');
        const confirmCsrf = nativeForm(confirmation, '/user/confirm-password', ['password']);
        markers(confirmation, 'confirm-password-page-data');
        await confirmer('/user/confirm-password', 419, { password });
        const wrong = 'wrong-synthetic-password';
        assert.equal(new URL((await confirmer('/user/confirm-password', 302, { _token: confirmCsrf, password: wrong })).location).pathname, '/user/confirm-password');
        const rejected = await get(confirmer, '/user/confirm-password');
        assert.match(rejected, /id="auth-password-error"/);
        assert.ok(!rejected.includes(wrong), 'Never persist the entered password');
        assert.deepEqual(JSON.parse((await confirmer('/user/confirmed-password-status', 200)).html), { confirmed: false });
        assert.equal(new URL((await confirmer('/user/confirm-password', 302, { _token: confirmCsrf, password })).location).pathname, '/account/security');
        assert.deepEqual(JSON.parse((await confirmer('/user/confirmed-password-status', 200)).html), { confirmed: true });
        await confirmer('/account/security', 200);

        const factor = client();
        const factorCsrf = nativeForm(await get(factor, '/login'), '/login', ['password']);
        assert.equal(new URL((await factor('/login', 302, { _token: factorCsrf, login: 'factor-fixture', password })).location).pathname, '/two-factor-challenge');
        let cancelCsrf;
        for (const [suffix, field] of [['', 'code'], ['?method=recovery', 'recovery_code']]) {
            const challenge = await get(factor, '/two-factor-challenge' + suffix);
            nativeForm(challenge, '/two-factor-challenge', [field]);
            cancelCsrf = nativeForm(challenge, '/two-factor-challenge/cancel', []);
            markers(challenge, 'auth-challenge-data');
        }
        await factor('/two-factor-challenge/cancel', 419, {});
        assert.equal(new URL((await factor('/two-factor-challenge/cancel', 302, { _token: cancelCsrf })).location).pathname, '/login');
        for (const suffix of ['', '?method=recovery']) {
            assert.equal(new URL((await factor('/two-factor-challenge' + suffix, 302)).location).pathname, '/login');
        }
    }
    console.log('PASS cached auth release:', scenario);
})().catch(error => { console.error(error); process.exitCode = 1; });
