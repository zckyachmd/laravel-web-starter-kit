import { act, cleanup, render, screen, waitFor } from '@testing-library/react';
import { afterEach, expect, test, vi } from 'vitest';
import { mountProfileFacts, ProfileFacts } from './profile-facts';

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    document.querySelector('[data-profile-test]')?.remove();
});

test('renders the localized account facts and verification state without shifting focus', () => {
    const onReady = vi.fn();
    render(<ProfileFacts onReady={onReady} copy={{
        nameLabel: 'Nama', name: 'Morgan', usernameLabel: 'Nama pengguna', username: 'Belum diatur',
        emailLabel: 'Email', email: 'morgan@example.test', verificationLabel: 'Terverifikasi', verificationTone: 'success',
    }} />);
    expect(screen.getByText('Nama pengguna').tagName).toBe('DT');
    expect(screen.getByText('Belum diatur').tagName).toBe('DD');
    expect(screen.getByText('morgan@example.test')).toBeTruthy();
    expect(screen.getByText('Terverifikasi').classList.contains('ui-badge--success')).toBe(true);
    expect(document.activeElement).toBe(document.body);
    expect(onReady).toHaveBeenCalledTimes(1);
});

test('keeps Blade account facts when React mount data is incomplete', async () => {
    const container = document.createElement('div');
    container.innerHTML = '<div id="profile-facts-fallback">Existing facts</div><div hidden></div>';
    const root = container.lastElementChild as HTMLElement;
    await mountProfileFacts(root);
    expect(container.firstElementChild?.textContent).toBe('Existing facts');
    expect(root.hidden).toBe(true);
});

test.each([200, 401])('uses API facts and replaces the fallback only on success (%i)', async (status) => {
    const payload = status === 200
        ? { data: { name: 'API Profile', username: null, email: 'api@example.test', email_verification: 'not_required' } }
        : { code: 'unauthenticated' };
    const fetcher = vi.fn().mockResolvedValue(new Response(JSON.stringify(payload), {
        status, headers: { 'Content-Type': 'application/json' },
    }));
    vi.stubGlobal('fetch', fetcher);
    const container = document.createElement('div');
    container.dataset.profileTest = '';
    container.innerHTML = '<div id="profile-facts-fallback">Server facts</div><div hidden></div>';
    document.body.append(container);
    const root = container.lastElementChild as HTMLElement;
    Object.assign(root.dataset, {
        nameLabel: 'Name', usernameLabel: 'Username', usernameEmpty: 'Not set', emailLabel: 'Email',
        verifiedLabel: 'Verified', unverifiedLabel: 'Unverified', notRequiredLabel: 'Verification not required',
    });

    await act(() => mountProfileFacts(root));
    const request = fetcher.mock.calls[0][0] as Request;
    expect(new URL(request.url).pathname).toBe('/api/v1/account/profile');
    expect(request.credentials).toBe('same-origin');
    expect(request.cache).toBe('no-store');
    if (status === 200) {
        await waitFor(() => expect(screen.getByText('api@example.test')).toBeTruthy());
        expect(screen.getByText('Not set')).toBeTruthy();
        expect(screen.getByText('Verification not required')).toBeTruthy();
        expect(screen.queryByText('Server facts')).toBeNull();
    } else {
        expect(screen.getByText('Server facts')).toBeTruthy();
        expect(root.hidden).toBe(true);
    }
});
