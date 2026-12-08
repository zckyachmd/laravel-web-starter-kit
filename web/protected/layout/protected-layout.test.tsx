import { cleanup, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { ProtectedLayout } from './protected-layout';

afterEach(() => {
    cleanup();
    Reflect.deleteProperty(HTMLDialogElement.prototype, 'showModal');
    Reflect.deleteProperty(HTMLDialogElement.prototype, 'close');
    vi.unstubAllGlobals();
});

describe('ProtectedLayout', () => {
    it('gives keyboard users a focusable skip target and hides unavailable navigation and utilities', () => {
        render(<ProtectedLayout language="en" title="Profile" shellUrl="/shell"><main>Profile</main></ProtectedLayout>);

        const skip = screen.getByRole('link', { name: 'Skip to content' });
        expect(skip.getAttribute('href')).toBe('#workspace-content');
        const content = document.getElementById('workspace-content')!;
        content.focus();
        expect(document.activeElement).toBe(content);
        expect(within(content).getByRole('main').textContent).toBe('Profile');
        expect(screen.getAllByRole('link')).toEqual([skip]);
        expect(screen.queryByRole('navigation')).toBeNull();
        expect(screen.queryByRole('button')).toBeNull();
    });

    it('renders the supplied destinations and exposes sidebar state with Indonesian labels', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, json: async () => ({ data: {
            navigation: [
                { label: 'Workspace', links: [{ url: '/dashboard', label: 'Dashboard', icon: 'grid' }] },
                { label: 'Sumber daya', links: [{ url: '/dashboard/help', label: 'Bantuan', icon: 'info' }] },
            ],
            commands: [{ url: '/dashboard', label: 'Dashboard', icon: 'grid', meta: 'Workspace' }],
            account: { name: 'Pengguna', avatar: null, initials: 'P', links: [], logout: null },
            appearance: { value: 'system', url: '/appearance' }, csrf_token: 'test-token',
        } }) }));
        render(
            <ProtectedLayout language="id" brand="Starter Kit" title="Pengaturan akun" shellUrl="/shell" version="1.0.0">
                <main>Profil</main>
            </ProtectedLayout>,
        );

        await waitFor(() => expect(screen.getByRole('navigation', { name: 'Navigasi ruang kerja' })).toBeTruthy());
        const navigation = screen.getByRole('navigation', { name: 'Navigasi ruang kerja' });
        expect(within(navigation).getAllByRole('link').map((link) => link.getAttribute('href')))
            .toEqual(['/dashboard', '/dashboard/help']);
        expect(within(navigation).getByRole('link', { name: 'Bantuan' })).toBeTruthy();
        expect(screen.getByRole('contentinfo').textContent).toContain('Starter Kit');

        const toggle = screen.getByRole('button', { name: 'Ciutkan atau perluas sidebar' });
        expect(toggle.getAttribute('aria-controls')).toBe('workspace-sidebar');
        expect(toggle.getAttribute('aria-expanded')).toBe('true');
        fireEvent.click(toggle);
        expect(toggle.getAttribute('aria-expanded')).toBe('false');
        fireEvent.click(toggle);
        expect(toggle.getAttribute('aria-expanded')).toBe('true');
    });

    it('closes the mobile drawer at the desktop breakpoint and moves focus to the visible toggle', async () => {
        const addEventListener = vi.fn();
        const removeEventListener = vi.fn();
        vi.stubGlobal('matchMedia', () => ({ addEventListener, removeEventListener }));
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, json: async () => ({ data: {
            navigation: [{ label: 'Workspace', links: [{ url: '/dashboard', label: 'Dashboard', icon: 'grid' }] }],
            commands: [], account: { name: 'User', avatar: null, initials: 'U', links: [], logout: null },
            appearance: { value: 'system', url: '/appearance' }, csrf_token: 'test-token',
        } }) }));
        Object.defineProperties(HTMLDialogElement.prototype, {
            showModal: { configurable: true, value(this: HTMLDialogElement) { this.open = true; } },
            close: {
                configurable: true,
                value(this: HTMLDialogElement) {
                    this.open = false;
                    fireEvent(this, new Event('close'));
                },
            },
        });
        const { unmount } = render(
            <ProtectedLayout language="en" title="Profile" shellUrl="/shell">
                <main>Profile</main>
            </ProtectedLayout>,
        );

        // Navigation can render before the effect enables the native dialog trigger.
        const drawerTrigger = await screen.findByRole('button', { name: 'Open workspace navigation' });
        fireEvent.click(drawerTrigger);
        expect((screen.getByRole('dialog', { name: 'Workspace navigation' }) as HTMLDialogElement).open).toBe(true);
        const [event, resize] = addEventListener.mock.calls[0];
        expect(event).toBe('change');
        resize({ matches: true });
        expect(screen.queryByRole('dialog')).toBeNull();
        expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Toggle sidebar' }));
        unmount();
        expect(removeEventListener).toHaveBeenCalledWith('change', resize);
    });
});
