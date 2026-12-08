import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, expect, test, vi } from 'vitest';
import { ProfilePage } from './profile-page';

const profile = { name: 'API Profile', username: null, email: 'profile@example.test', email_verification: 'verified', avatar_url: null, can_edit_profile: true, has_security_page: true };
const response = (body: object, status = 200) => new Response(JSON.stringify(body), {
    status, headers: { 'Content-Type': 'application/json' },
});

afterEach(() => { cleanup(); vi.unstubAllGlobals(); });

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
    expect(screen.getByRole('link', { name: 'Edit profil' }).getAttribute('href')).toBe('/account/profile/edit');
    expect(screen.getByRole('link', { name: 'Kelola foto' }).getAttribute('href')).toBe('/account/profile/photo/edit');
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
