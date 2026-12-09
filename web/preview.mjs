import { createServer } from 'node:http';
import { readFile, readdir } from 'node:fs/promises';

const output = new URL('./dist/', import.meta.url);
const html = await readFile(new URL('index.html', output));
const authPreviewHtml = await readFile(new URL('auth-preview.html', output));
const workspaceHtml = await readFile(new URL('workspace.html', output), 'utf8');
const profileShellPath = '/api/v1/account/profile-shell';
const securityPath = '/account/security';
const sessionsPath = securityPath + '/sessions';
const securityApi = '/api/v1' + securityPath;
const sessionsApi = '/api/v1' + sessionsPath;
const dashboardHtml = workspaceHtml
    .replace('data-shell-url=""', `data-shell-url="${profileShellPath}"`)
    .replace('data-brand=""', 'data-brand="Workspace preview"');
const profileHtml = workspaceHtml
    .replace('id="workspace-app"', 'id="workspace-app" data-profile-pilot')
    .replace('<title>Workspace</title>', '<title>Account profile</title>')
    .replace('JavaScript is required for the workspace.', 'JavaScript is required for this profile view.');
const preferencesHtml = workspaceHtml
    .replace('id="workspace-app"', 'id="workspace-app" data-preferences-pilot')
    .replace('<title>Workspace</title>', '<title>Account preferences</title>')
    .replace('JavaScript is required for the workspace.', 'JavaScript is required for this preferences view.');
const assets = new Set(await readdir(new URL('assets/', output)));
const fixture = JSON.parse(await readFile(new URL('../docs/contracts/fixtures/users-api-responses.json', import.meta.url)));
const sample = fixture.responses.find(({ status }) => status === 200).body;
const pageSizes = [10, 25, 50];

const navigation = [
    { label: 'Workspace', links: [{ url: '/dashboard', label: 'Dashboard', icon: 'grid' }] },
    { label: 'Resources', links: [{ url: '/dashboard/help', label: 'Help', icon: 'info' }] },
];
// Read-only synthetic projection of the ProfileShell contract. No account data or credentials.
const dashboardShell = {
    data: {
        navigation,
        commands: navigation.flatMap(({ label, links }) => links.map((link) => ({ ...link, meta: label }))),
        account: { name: 'Preview account', avatar: null, initials: 'PA', links: [], logout: null },
        appearance: { value: 'system', url: '/account/preferences/appearance' },
        timezone: 'UTC',
        csrf_token: 'preview-read-only',
    },
};

const securitySummary = { data: {
    authenticator_confirmed: null, passkeys_available: false, passkeys: [],
    device_sessions_available: true, password_update_available: false,
} };
const specimenDevices = [
    { device: 'Firefox on Android', active_at: '5 minutes ago', reference: 'preview-only-firefox' },
    { device: 'Safari on iPhone', active_at: 'yesterday', reference: 'preview-only-safari' },
];

function securityPreview(pathname, searchParams, response) {
    if (pathname === securityPath || pathname === sessionsPath) {
        const marker = pathname === securityPath ? 'data-security-overview' : 'data-security-sessions data-security-sessions-preview';
        const markup = dashboardHtml.replace('id="workspace-app"', `id="workspace-app" ${marker}`);
        return response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'private, no-store' }).end(markup);
    }
    if (pathname === securityApi || pathname === sessionsApi) {
        const number = Number(searchParams.get('page'));
        const page = Number.isSafeInteger(number) && number > 0 ? number : 1;
        const listing = { data: {
            current_device: 'Chrome on macOS', has_others: true,
            sessions: specimenDevices.slice(page - 1, page),
            previous_page: page > 1 ? page - 1 : null,
            next_page: page < specimenDevices.length ? page + 1 : null,
        } };
        return response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'private, no-store' })
            .end(JSON.stringify(pathname === securityApi ? securitySummary : listing));
    }
}

createServer(async (request, response) => {
    const { pathname, searchParams } = new URL(request.url, 'http://127.0.0.1');
    if (request.method !== 'GET') return response.writeHead(405).end();
    if ([securityPath, sessionsPath, securityApi, sessionsApi].includes(pathname)) {
        return securityPreview(pathname, searchParams, response);
    }
    if (pathname === '/__preview/auth/login' || pathname === '/__preview/auth/register') {
        return response.writeHead(200, {
            'Content-Type': 'text/html; charset=utf-8',
            'Cache-Control': 'no-store',
            'Content-Security-Policy': "default-src 'self'; form-action 'none'; base-uri 'none'; frame-ancestors 'none'",
        }).end(authPreviewHtml);
    }
    if (pathname === '/dashboard' || pathname === '/dashboard/help') {
        return response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' }).end(dashboardHtml);
    }
    if (pathname === profileShellPath) {
        return response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'private, no-store' })
            .end(JSON.stringify(dashboardShell));
    }
    if (['/account/profile', '/account/profile/edit', '/account/profile/photo/edit', '/account/preferences'].includes(pathname)) {
        return response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' }).end(workspaceHtml);
    }
    if (pathname === '/account/profile/react') {
        return response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' }).end(profileHtml);
    }
    if (pathname === '/account/preferences/react') {
        return response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' }).end(preferencesHtml);
    }
    if (pathname === '/api/v1/account/preferences') {
        return response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'private, no-store' })
            .end(JSON.stringify({ data: {
                appearance: 'system', locale: 'en', timezone: null,
                defaults: { appearance: 'system', locale: 'en', timezone: 'UTC' },
                timezones: ['UTC', 'Asia/Jakarta', 'Europe/Paris', 'America/New_York'],
            } }));
    }
    if (pathname === '/api/v1/account/profile') {
        response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
        return response.end(JSON.stringify({ data: {
            name: 'Morgan Sample', username: 'morgan', email: 'morgan@example.test', email_verification: 'verified',
            avatar_url: null, can_edit_profile: true, has_security_page: true,
        } }));
    }
    if (pathname === '/') return response.writeHead(302, { Location: '/admin/users' }).end();
    if (pathname === '/admin/users' || /^\/admin\/users\/[0-9a-f-]+$/i.test(pathname)) {
        return response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' }).end(html);
    }
    const detail = /^\/api\/v1\/users\/([^/]+)$/.exec(pathname)?.[1];
    if (detail) {
        const user = sample.data.find(({ uuid }) => uuid === detail);
        response.writeHead(user ? 200 : 404, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
        return response.end(JSON.stringify(user ? { data: { ...user, username: null } } : { code: 'not_found' }));
    }
    if (pathname === '/api/v1/users') {
        const query = {};
        for (const key of ['q', 'role', 'status', 'sort', 'dir']) {
            if (searchParams.get(key)) query[key] = searchParams.get(key);
        }
        const size = Number(searchParams.get('per_page'));
        if (pageSizes.includes(size)) query.per_page = size;
        const data = sample.data.filter((user) =>
            (!query.q || [user.name, user.email].some((value) => value.toLowerCase().includes(query.q.toLowerCase()))) &&
            (!query.role || user.roles.includes(query.role)) &&
            (!query.status || user.is_active === (query.status === 'active')));
        response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
        return response.end(JSON.stringify({ data, query, pagination: { ...sample.pagination, per_page: query.per_page ?? 10, total: data.length } }));
    }
    const asset = pathname.match(/^\/assets\/([\w.-]+\.(?:js|css))$/)?.[1];
    if (!asset || !assets.has(asset)) return response.writeHead(404).end();
    const contentType = asset.endsWith('.css') ? 'text/css' : 'application/javascript';
    try {
        const content = await readFile(new URL('assets/' + asset, output));
        return response.writeHead(200, { 'Content-Type': contentType }).end(content);
    } catch {
        return response.writeHead(404).end();
    }
}).listen(Number(process.env.WEB_PREVIEW_PORT ?? 8421), '127.0.0.1', function () {
    console.log(`React preview: http://127.0.0.1:${this.address().port}/admin/users`);
});
