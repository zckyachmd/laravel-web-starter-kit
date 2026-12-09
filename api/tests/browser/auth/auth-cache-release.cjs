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
        return { html: await response.text(), location: response.headers.get('location') };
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
    const paths = ['/login', '/register', '/forgot-password', '/reset-password/disabled', '/email/verify',
        '/user/confirm-password', '/two-factor-challenge', '/login/passkey', '/dashboard'];
    if (scenario === 'public') {
        const { html } = await guest('/', 200);
        assert.match(html, /<h1 id="landing-title">/);
        assert.doesNotMatch(html, /href="[^"]*\/login"/);
        for (const path of paths) await guest(path, 404);
        await guest('/login', 404, {});
    } else if (scenario === 'internal') {
        assert.equal(new URL((await guest('/', 302)).location).pathname, '/login');
        const { html } = await guest('/login', 200);
        nativeForm(html, '/login', ['login', 'password']);
        assert.match(html, /id="auth-entry-data"/);
        for (const path of ['/sign-in', '/register', '/forgot-password', '/reset-password/disabled', '/email/verify', '/two-factor-challenge', '/login/passkey']) {
            await guest(path, 404);
        }
    } else {
        const react = scenario === 'hybrid-react';
        const markers = (html, id) => assert.equal(html.includes('id="' + id + '"'), react, 'Wrong renderer for ' + id);
        const get = (client, path) => client(path, 200).then(response => response.html);
        const login = await get(guest, '/login');
        const csrf = nativeForm(login, '/login', ['login', 'password']);
        markers(login, 'auth-entry-data');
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

        await guest('/login', 302, { _token: csrf, login: 'cache-fixture', password });
        const verify = await get(guest, '/email/verify');
        nativeForm(verify, '/email/verification-notification', []);
        nativeForm(verify, '/logout', []);
        markers(verify, 'verify-email-page-data');
        const confirmation = await get(guest, '/user/confirm-password');
        nativeForm(confirmation, '/user/confirm-password', ['password']);
        markers(confirmation, 'confirm-password-page-data');

        const factor = client();
        const factorCsrf = nativeForm(await get(factor, '/login'), '/login', ['password']);
        assert.equal(new URL((await factor('/login', 302, { _token: factorCsrf, login: 'factor-fixture', password })).location).pathname, '/two-factor-challenge');
        for (const [suffix, field] of [['', 'code'], ['?method=recovery', 'recovery_code']]) {
            const challenge = await get(factor, '/two-factor-challenge' + suffix);
            nativeForm(challenge, '/two-factor-challenge', [field]);
            nativeForm(challenge, '/two-factor-challenge/cancel', []);
            markers(challenge, 'auth-challenge-data');
        }
    }
    console.log('PASS cached auth release:', scenario);
})().catch(error => { console.error(error); process.exitCode = 1; });
