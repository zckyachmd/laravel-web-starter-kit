import { afterEach, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { PreferencesPage } from './preferences-page';

afterEach(() => { cleanup(); vi.restoreAllMocks(); vi.unstubAllGlobals(); document.cookie = 'XSRF-TOKEN=; Max-Age=0'; });

it('loads preferences and sends the selected account values with CSRF proof', async () => {
    document.cookie = 'XSRF-TOKEN=proof';
    const fetcher = vi.spyOn(window, 'fetch').mockImplementation(async (input) => {
        const request = input as Request;
        if (request.method === 'PUT') return new Response(null, { status: 422 });
        return Response.json({ data: { locale: null, timezone: 'Asia/Jakarta', appearance: null, defaults: { locale: 'en', timezone: 'UTC', appearance: 'system' }, timezones: ['UTC', 'Asia/Jakarta'] } });
    });
    render(<PreferencesPage language="en" />);
    await screen.findByRole('heading', { name: 'Account preferences' });
    fireEvent.click(screen.getByRole('radio', { name: /Dark/ }));
    fireEvent.click(screen.getByRole('button', { name: 'Save preferences' }));
    await screen.findByRole('alert');
    const request = fetcher.mock.calls.map(([input]) => input as Request).find((item) => item.method === 'PUT');
    expect(request?.headers.get('X-XSRF-TOKEN')).toBe('proof');
    expect(await request?.json()).toEqual({ locale: null, timezone: 'Asia/Jakarta', appearance: 'dark' });
    expect(screen.getByRole('alert').textContent).toContain('could not be saved');
});

it('offers recovery when loading fails', async () => {
    vi.spyOn(window, 'fetch').mockResolvedValue(Response.json({ code: 'unavailable' }, { status: 500 }));
    render(<PreferencesPage language="id" />);
    await waitFor(() => expect(screen.getByRole('button', { name: 'Coba lagi' })).toBeTruthy());
});

it.each([
    ['expanded', 'Sidebar terbuka', 'false'],
    ['collapsed', 'Sidebar diciutkan', 'true'],
])('shows the decorative sidebar icon when %s', async (stored, label, pressed) => {
    vi.stubGlobal('localStorage', { getItem: (key: string) => key === 'starter-kit:sidebar' ? stored : null });
    vi.spyOn(window, 'fetch').mockResolvedValue(Response.json({ data: {
        locale: null, timezone: null, appearance: null,
        defaults: { locale: 'id', timezone: 'UTC', appearance: 'system' }, timezones: ['UTC'],
    } }));
    render(<PreferencesPage language="id" />);
    const sidebar = await screen.findByRole('button', { name: 'Sidebar' });
    const icon = sidebar.querySelector('svg.ui-button__icon');
    expect(icon?.getAttribute('aria-hidden')).toBe('true');
    expect(sidebar.textContent).toBe(label);
    expect(sidebar.getAttribute('aria-pressed')).toBe(pressed);
});
