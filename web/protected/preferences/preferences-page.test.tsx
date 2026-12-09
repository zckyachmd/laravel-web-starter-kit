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

const loadedPreferences = () => Response.json({ data: {
    locale: 'en', timezone: 'Asia/Jakarta', appearance: 'system',
    defaults: { locale: 'en', timezone: 'UTC', appearance: 'system' }, timezones: ['UTC', 'Asia/Jakarta'],
} });

it('links each 422 message to its field without adding a generic alert', async () => {
    document.cookie = 'XSRF-TOKEN=proof';
    vi.spyOn(window, 'fetch').mockImplementation(async (input) => (input as Request).method === 'PUT'
        ? Response.json({ code: 'validation_failed', errors: {
            locale: ['Choose a supported language.'], timezone: ['Choose a supported time zone.'], appearance: ['Choose a supported theme.'],
        } }, { status: 422 }) : loadedPreferences());
    render(<PreferencesPage language="en" />);
    await screen.findByRole('heading', { name: 'Account preferences' });
    fireEvent.click(screen.getByRole('button', { name: 'Save preferences' }));

    const message = await screen.findByText('Choose a supported language.');
    const locale = document.getElementById('preferences-locale');
    const timezone = document.getElementById('preferences-timezone');
    const theme = screen.getByRole('radio', { name: /System/ });
    expect(document.activeElement).toBe(locale);
    const fields = [[locale, message.id], [timezone, 'preferences-timezone-error'], [theme, 'preferences-appearance-error']] as const;
    for (const [control, id] of fields) {
        expect(control?.getAttribute('aria-invalid')).toBe('true');
        expect(control?.getAttribute('aria-describedby')?.split(' ')).toContain(id);
        expect(document.getElementById(id)?.classList.contains('text-danger')).toBe(true);
    }
    expect(screen.getAllByRole('alert')).toHaveLength(3);
    expect(screen.queryByText(/could not be saved/)).toBeNull();

    fireEvent.click(screen.getByRole('radio', { name: /Dark/ }));
    expect(screen.queryByText('Choose a supported theme.')).toBeNull();
    expect(screen.getByText('Choose a supported time zone.')).toBeTruthy();
});

it.each([401, 419])('preserves the draft and gives a separate sign-in tab after HTTP %s', async (status) => {
    document.cookie = 'XSRF-TOKEN=proof';
    const fetcher = vi.spyOn(window, 'fetch').mockImplementation(async (input) => (input as Request).method === 'PUT'
        ? Response.json({ code: 'expired' }, { status }) : loadedPreferences());

    render(<PreferencesPage language="en" />);
    await screen.findByRole('heading', { name: 'Account preferences' });
    const dark = screen.getByRole<HTMLInputElement>('radio', { name: /Dark/ });
    const save = screen.getByRole<HTMLButtonElement>('button', { name: 'Save preferences' });
    fireEvent.click(dark);
    fireEvent.click(save);

    const alert = await screen.findByRole('alert');
    const signIn = screen.getByRole('link', { name: /Sign in again/ });
    expect(alert.contains(signIn)).toBe(true);
    expect(alert.textContent).toContain('with the same account');
    expect(signIn.getAttribute('href')).toBe('/login');
    expect(signIn.getAttribute('target')).toBe('_blank');
    expect(document.activeElement).toBe(alert);
    expect(dark.checked).toBe(true);
    expect(save.disabled).toBe(false);

    fireEvent.click(save);
    await waitFor(() => expect(fetcher.mock.calls.filter(([input]) => (input as Request).method === 'PUT')).toHaveLength(2));
    const retry = fetcher.mock.calls.at(-1)?.[0] as Request;
    expect(await retry.json()).toEqual({ locale: 'en', timezone: 'Asia/Jakarta', appearance: 'dark' });
});

it('keeps a form-level 422 as one general alert with no invalid fields', async () => {
    document.cookie = 'XSRF-TOKEN=proof';
    vi.spyOn(window, 'fetch').mockImplementation(async (input) => (input as Request).method === 'PUT'
        ? Response.json({ code: 'validation_failed', errors: { preferences: ['Invalid preference payload.'] } }, { status: 422 })
        : loadedPreferences());
    render(<PreferencesPage language="en" />);
    await screen.findByRole('heading', { name: 'Account preferences' });
    fireEvent.click(screen.getByRole('button', { name: 'Save preferences' }));
    expect((await screen.findByRole('alert')).textContent).toContain('could not be saved');
    expect(document.querySelector('[aria-invalid="true"]')).toBeNull();
});
