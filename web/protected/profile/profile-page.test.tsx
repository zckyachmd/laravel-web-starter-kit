import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, expect, test, vi } from 'vitest';
import { ProfilePage } from './profile-page';

const profile = { name: 'API Profile', username: null, email: 'profile@example.test', email_verification: 'verified', avatar_url: null, can_edit_profile: true, has_security_page: true };
const response = (body: object, status = 200) => new Response(JSON.stringify(body), {
    status, headers: { 'Content-Type': 'application/json' },
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    document.cookie = 'XSRF-TOKEN=; Max-Age=0; path=/';
});

test('renders profile solely from API and handles localized labels', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(response({ data: profile })));
    render(<ProfilePage language="id" />);
    expect(screen.getByRole('status').textContent).toBe('Memuat profil…');
    expect(await screen.findByText(profile.email)).toBeTruthy();
    expect(screen.getByText('Belum diatur')).toBeTruthy();
    expect(screen.getByText('Terverifikasi')).toBeTruthy();
    expect(screen.getByRole('link', { name: 'Profil' }).getAttribute('aria-current')).toBe('page');
    expect(screen.getByRole('link', { name: 'Preferensi' }).getAttribute('href')).toBe('/account/preferences');
    expect(screen.getByRole('link', { name: 'Keamanan' }).getAttribute('href')).toBe('/account/security');
    expect(screen.getByRole('button', { name: 'Edit profil' })).toBeTruthy();
    expect(screen.getByRole('button', { name: 'Kelola foto' })).toBeTruthy();
    expect(screen.getByRole('img', { name: profile.name }).textContent).toBe('AP');
});

test.each([401, 403, 404])('handles access status %i without exposing profile data', async (status) => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(response({ code: 'error' }, status)));
    render(<ProfilePage language="en" />);
    if (status === 401) expect((await screen.findByRole('link', { name: 'Sign in again' })).getAttribute('href')).toBe('/login');
    else expect(await screen.findByText('Profile is unavailable for this account.')).toBeTruthy();
    expect(screen.queryByText(profile.email)).toBeNull();
});

test('retries a failed request without reloading the page', async () => {
    const fetcher = vi.fn().mockRejectedValueOnce(new Error('offline')).mockResolvedValueOnce(response({ data: profile }));
    vi.stubGlobal('fetch', fetcher);
    render(<ProfilePage language="en" />);
    fireEvent.click(await screen.findByRole('button', { name: 'Try again' }));
    expect(await screen.findByText(profile.email)).toBeTruthy();
    expect(fetcher).toHaveBeenCalledTimes(2);
});

test('uses a same-origin photo and hides disabled actions', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(response({ data: {
        ...profile, avatar_url: '/account/profile/photo/example', can_edit_profile: false, has_security_page: false,
    } })));
    render(<ProfilePage language="en" />);
    const avatar = await screen.findByRole('img', { name: profile.name });
    const image = avatar.querySelector('img');
    expect(image?.getAttribute('src')).toBe('/account/profile/photo/example');
    expect(screen.queryByRole('link', { name: 'Edit profile' })).toBeNull();
    expect(screen.queryByRole('link', { name: 'Security' })).toBeNull();
    fireEvent.error(image!);
    expect(avatar.querySelector('img')).toBeNull();
    expect(avatar.textContent).toBe('AP');
});

test('opens the editor without autofocus and returns to the profile with back or cancel', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(response({ data: {
        ...profile, avatar_url: '/account/profile/photo/example',
    } })));
    render(<ProfilePage language="en" />);
    const email = await screen.findByText(profile.email);

    fireEvent.click(screen.getByRole('button', { name: 'Edit profile' }));
    const name = screen.getByRole('textbox', { name: 'Full name' });
    expect(document.activeElement).not.toBe(name);
    expect((screen.getByLabelText('Email address') as HTMLInputElement).value).toBe(profile.email);
    expect((screen.getByLabelText('Email address') as HTMLInputElement).readOnly).toBe(false);
    expect(screen.queryByRole('img', { name: profile.name })).toBeNull();
    fireEvent.click(screen.getByRole('button', { name: 'Back to profile' }));
    expect(email.textContent).toBe(profile.email);

    fireEvent.click(screen.getByRole('button', { name: 'Edit profile' }));
    fireEvent.click(screen.getByRole('button', { name: 'Cancel edit' }));
    expect(await screen.findByText(profile.email)).toBeTruthy();
    expect(screen.getByRole('img', { name: profile.name }).querySelector('img')?.getAttribute('src'))
        .toBe('/account/profile/photo/example');
});

test('updates the profile email and reloads verification state from the API', async () => {
    document.cookie = 'XSRF-TOKEN=fixture%3D; path=/';
    let reads = 0;
    const fetcher = vi.fn(async (request: Request) => {
        if (request.method === 'PATCH') {
            return response({ data: { name: 'New Profile Name', username: 'new-name', email: 'new@example.test' } });
        }

        reads++;
        return response({ data: reads === 1
            ? { ...profile, avatar_url: '/account/profile/photo/example' }
            : { ...profile, name: 'New Profile Name', username: 'new-name', email: 'new@example.test',
                email_verification: 'unverified', avatar_url: '/account/profile/photo/example' } });
    });
    vi.stubGlobal('fetch', fetcher);
    render(<ProfilePage language="en" />);
    await screen.findByText(profile.email);
    fireEvent.click(screen.getByRole('button', { name: 'Edit profile' }));
    fireEvent.input(screen.getByRole('textbox', { name: 'Full name' }), { target: { value: 'New Profile Name' } });
    fireEvent.input(screen.getByRole('textbox', { name: 'Username' }), { target: { value: 'new-name' } });
    fireEvent.input(screen.getByRole('textbox', { name: 'Email address' }), { target: { value: 'new@example.test' } });
    fireEvent.input(screen.getByLabelText('Current password'), { target: { value: 'current password' } });
    fireEvent.submit((screen.getByLabelText('Current password') as HTMLInputElement).form!);

    expect(await screen.findByRole('heading', { name: 'New Profile Name', level: 2 })).toBeTruthy();
    expect(screen.getByText('@new-name')).toBeTruthy();
    expect(screen.getByText('new@example.test')).toBeTruthy();
    expect(screen.getByText('Not verified')).toBeTruthy();
    expect(screen.getByRole('img', { name: 'New Profile Name' }).querySelector('img')?.getAttribute('src'))
        .toBe('/account/profile/photo/example');
    const patch = fetcher.mock.calls.find(([request]) => request.method === 'PATCH')?.[0];
    expect(await patch?.json()).toEqual({
        name: 'New Profile Name', username: 'new-name', email: 'new@example.test', current_password: 'current password',
    });
    expect(reads).toBe(2);
});
