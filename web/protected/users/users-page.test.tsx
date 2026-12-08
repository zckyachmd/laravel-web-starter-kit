import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { createBrowserRouter, RouterProvider } from 'react-router';
import { afterEach, expect, test, vi } from 'vitest';
import { createUsersRoutes } from './users-routes';
import type { operations } from '../../shared/api/generated/users-v1';
import { readUsersQuery } from './users-query';

type Responses = operations['listUsers']['responses'];
const mockOrigin = 'http://users.mock.test';
const usersPath = '/admin/users';
let router: ReturnType<typeof createBrowserRouter> | undefined;

afterEach(() => {
    cleanup();
    router?.dispose();
    vi.unstubAllGlobals();
});

function showUsers(search = '', locale: 'en' | 'id' = 'en', path = usersPath) {
    window.history.replaceState(null, '', path + search);
    router = createBrowserRouter(createUsersRoutes({ locale, timeZone: 'Asia/Jakarta', apiBaseUrl: mockOrigin }));
    render(<RouterProvider router={router} />);
}

function json(body: unknown, status = 200) {
    return Response.json(body, { status, headers: { 'Cache-Control': 'no-store' } });
}

function pageFor(request: Request) {
    const { query: { page = 1, ...query } } = readUsersQuery(new URL(request.url).searchParams);
    const size = query.per_page ?? 10;
    const data: Responses[200]['content']['application/json'] = {
        data: [{
            uuid: '6b70a873-be0b-4c57-a917-804a8751c744',
            name: page === 1 ? 'Rina Sample' : 'Dimas Sample',
            email: 'long.unbroken.directory.fixture.address@example.test',
            is_active: true,
            roles: ['user'],
            last_login_at: null,
        }],
        pagination: { page, per_page: size, last_page: 2, total: size + 1 },
        query,
    };

    if (query.q === 'Missing') {
        return json({ ...data, data: [], pagination: { page: 1, per_page: size, last_page: 1, total: 0 } });
    }

    return json(data);
}

function choose(label: string, option: string) {
    const trigger = screen.getByRole('combobox', { name: label });
    trigger.focus();
    fireEvent.keyDown(trigger, { key: 'ArrowDown' });
    const item = screen.getByRole('option', { name: option });
    fireEvent.keyDown(item, { key: 'Enter' });
}

test('applies filters and sorting, pages, then restores URL and controls with browser history', async () => {
    const requests = vi.fn(async (request: Request) => pageFor(request));
    vi.stubGlobal('fetch', requests);
    showUsers('?page=2');
    expect(screen.getByRole('status').textContent).toContain('Loading users');
    await screen.findByText('Dimas Sample');

    const search = screen.getByRole('searchbox', { name: 'Search users' });
    const toggle = screen.getByRole('button', { name: /^Filters$/ });
    expect(toggle.getAttribute('aria-expanded')).toBe('false');
    expect(screen.queryByRole('button', { name: 'Clear filters' })).toBeNull();
    fireEvent.click(toggle);
    expect(toggle.getAttribute('aria-expanded')).toBe('true');
    fireEvent.change(search, { target: { value: ' Sample ' } });
    choose('Status', 'Active');
    choose('Role', 'User');

    const apply = screen.getByRole('button', { name: 'Apply filters' });
    apply.focus();
    fireEvent.click(apply);
    await screen.findByText('Rina Sample');
    fireEvent.click(screen.getByRole('button', { name: 'Last sign-in' }));
    await screen.findByText('Rina Sample');
    const pageSize = screen.getByLabelText('Rows per page');
    pageSize.focus();
    choose('Rows per page', '25');
    await screen.findByText('Rina Sample');
    const filters = '?dir=desc&per_page=25&q=Sample&role=user&sort=last_login&status=active';
    expect(location.search).toBe(filters);
    expect(document.activeElement).toBe(pageSize);
    expect(screen.getByRole('columnheader', { name: 'Last sign-in' }).getAttribute('aria-sort')).toBe('descending');
    const filterRequest: Request = requests.mock.calls[requests.mock.calls.length - 1][0];

    const next = screen.getByRole('button', { name: 'Next' });
    // Setting page size starts a navigation; pagination is intentionally disabled until it settles.
    await waitFor(() => expect(next.getAttribute('aria-disabled')).toBe('false'));
    next.focus();
    fireEvent.click(next);
    await screen.findByText('Dimas Sample');
    expect(new URLSearchParams(location.search).get('page')).toBe('2');
    expect(next.getAttribute('aria-disabled')).toBe('true');
    expect(document.activeElement).toBe(next);

    window.history.back();
    await waitFor(() => expect(location.search).toBe(filters));
    expect((search as HTMLInputElement).value).toBe('Sample');
    window.history.back();
    await waitFor(() => expect(location.search).toBe('?dir=desc&q=Sample&role=user&sort=last_login&status=active'));
    window.history.back();
    await waitFor(() => expect(location.search).toBe('?q=Sample&role=user&status=active'));
    window.history.back();
    await waitFor(() => expect(location.search).toBe('?page=2'));
    await screen.findByText('Dimas Sample');
    expect((search as HTMLInputElement).value).toBe('');
    window.history.forward();
    await screen.findByText('Rina Sample');
    expect((search as HTMLInputElement).value).toBe('Sample');

    const request = filterRequest;
    expect(request.method).toBe('GET');
    expect(request.headers.get('Accept')).toBe('application/json');
    expect(new URL(request.url).origin + new URL(request.url).pathname).toBe(mockOrigin + '/api/v1/users');
    expect(Object.fromEntries(new URL(request.url).searchParams)).toEqual(Object.fromEntries(new URLSearchParams(filters)));
});

test('preserves valid filters and restarts pagination after an invalid URL', async () => {
    const requests = vi.fn(async (request: Request) => pageFor(request));
    vi.stubGlobal('fetch', requests);
    showUsers('?q=Missing&role=user&status=paused&page=3');

    expect(await screen.findByText(/Some settings in this link are invalid/)).toBeTruthy();
    expect(screen.getByLabelText('Status').getAttribute('aria-invalid')).toBe('true');
    const status = screen.getByLabelText('Status');
    const feedback = document.getElementById(status.getAttribute('aria-describedby') ?? '');
    expect(feedback?.textContent).toContain('Some settings in this link are invalid');
    expect(requests).not.toHaveBeenCalled();
    fireEvent.click(screen.getByRole('button', { name: 'Apply filters' }));

    expect(await screen.findByText(/No users found/)).toBeTruthy();
    expect(location.search).toBe('?q=Missing&role=user');
    expect((document.querySelector('input[name="role"]') as HTMLInputElement).value).toBe('user');
});

test('supports Escape focus restoration, outside dismissal, and clearing a select value', async () => {
    const requests = vi.fn(async (request: Request) => pageFor(request));
    vi.stubGlobal('fetch', requests);
    showUsers('?role=user');
    await screen.findByText('Rina Sample');

    const role = screen.getByRole('combobox', { name: 'Role' });
    role.focus();
    fireEvent.keyDown(role, { key: 'ArrowDown' });
    expect(screen.getByRole('listbox')).toBeTruthy();
    fireEvent.keyDown(screen.getByRole('listbox'), { key: 'Escape' });
    expect(screen.queryByRole('listbox')).toBeNull();
    expect(document.activeElement).toBe(role);

    choose('Role', 'All roles');
    expect((document.querySelector('input[name="role"]') as HTMLInputElement).value).toBe('');
    fireEvent.click(role);
    fireEvent.pointerDown(screen.getByRole('searchbox', { name: 'Search users' }), { pointerType: 'mouse' });
    expect(screen.queryByRole('listbox')).toBeNull();
});

test('retries a failed request and offers a full-page sign-in recovery after a 401', async () => {
    const unauthenticated: Responses[401]['content']['application/json'] = { code: 'unauthenticated' };
    const requests = vi.fn()
        .mockResolvedValueOnce(json({}, 503))
        .mockImplementationOnce(async (request: Request) => pageFor(request))
        .mockResolvedValueOnce(json(unauthenticated, 401));
    vi.stubGlobal('fetch', requests);
    showUsers('?status=active', 'id');

    expect(await screen.findByText('Pengguna gagal dimuat. Coba lagi.')).toBeTruthy();
    const retry = screen.getByRole('button', { name: 'Coba lagi' });
    retry.focus();
    fireEvent.click(retry);
    await screen.findByText('Rina Sample');
    await waitFor(() => expect(document.activeElement?.classList.contains('ds-table-region')).toBe(true));

    fireEvent.click(screen.getByRole('button', { name: 'Masuk terakhir' }));
    expect(await screen.findByRole('link', { name: 'Masuk kembali' }))
        .toHaveProperty('pathname', usersPath);
    expect(screen.queryByText('Rina Sample')).toBeNull();
    await waitFor(() => expect(requests).toHaveBeenCalledTimes(3));
});

test('discards a superseded request and applies the server’s canonical filters after a 422', async () => {
    const invalid: Responses[422]['content']['application/json'] = {
        code: 'invalid_query',
        invalid_fields: ['status'],
        canonical_query: { q: 'Missing', role: 'user' },
    };
    let resolveSlow!: (response: Response) => void;
    const slow = new Promise<Response>((resolve) => { resolveSlow = resolve; });
    const requests = vi.fn()
        .mockImplementationOnce(async (request: Request) => pageFor(request))
        .mockReturnValueOnce(slow)
        .mockResolvedValueOnce(json(invalid, 422))
        .mockImplementationOnce(async (request: Request) => pageFor(request));
    vi.stubGlobal('fetch', requests);
    showUsers('?role=user&status=active');
    await screen.findByText('Rina Sample');

    const search = screen.getByRole('searchbox', { name: 'Search users' });
    const apply = screen.getByRole('button', { name: 'Apply filters' });
    fireEvent.change(search, { target: { value: 'Earlier search' } });
    fireEvent.click(apply);
    await waitFor(() => expect(requests).toHaveBeenCalledTimes(2));
    fireEvent.change(search, { target: { value: 'Missing' } });
    fireEvent.click(apply);

    expect(await screen.findByText(/Some settings in this link are invalid/)).toBeTruthy();
    const staleRequest: Request = requests.mock.calls[1][0];
    expect(staleRequest.signal.aborted).toBe(true);
    resolveSlow(pageFor(staleRequest));

    fireEvent.click(apply);
    expect(await screen.findByText(/No users found/)).toBeTruthy();
    expect(location.search).toBe('?q=Missing&role=user');
});

const detailId = '6b70a873-be0b-4c57-a917-804a8751c744';

test('opens detail through the name link and returns to the filtered list', async () => {
    const detail: operations['getUser']['responses'][200]['content']['application/json'] = {
        data: {
            uuid: detailId,
            name: 'Rina Sample',
            email: 'rina@example.test',
            username: 'rina',
            is_active: true,
            roles: ['user'],
            last_login_at: null,
        },
    };
    const fetcher = vi.fn(async (request: Request) =>
        new URL(request.url).pathname === '/api/v1/users/' + detailId ? json(detail) : pageFor(request));
    vi.stubGlobal('fetch', fetcher);

    showUsers('?q=Rina', 'id');
    const open = await screen.findByRole('link', { name: 'Rina Sample' });
    expect(open.getAttribute('href')).toBe(usersPath + '/' + detailId + '?q=Rina');
    fireEvent.click(open);
    const heading = await screen.findByRole('heading', { name: 'Rina Sample', level: 1 });
    await waitFor(() => expect(document.activeElement).toBe(heading));
    expect(screen.getByText('rina@example.test')).toBeTruthy();
    expect(screen.getByText('rina')).toBeTruthy();
    fireEvent.click(screen.getByRole('link', { name: 'Kembali ke pengguna' }));
    await screen.findByRole('link', { name: 'Rina Sample' });
    expect(window.location.pathname + window.location.search).toBe(usersPath + '?q=Rina');
});

test.each([
    [401, 'unauthenticated', /session has expired/],
    [403, 'forbidden', /does not have access/],
    [404, 'not_found', /User not found/],
] as const)('shows the right state when a direct detail request receives %s', async (status, code, message) => {
    vi.stubGlobal('fetch', vi.fn(async () => json({ code }, status)));
    showUsers('?role=user', 'en', usersPath + '/' + detailId);
    expect(await screen.findByText(message)).toBeTruthy();
    expect(screen.getByRole('link', { name: 'Back to users' }).getAttribute('href')).toBe(usersPath + '?role=user');
});
