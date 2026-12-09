import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, expect, test } from 'vitest';
import { DeviceSessionsList, mountDeviceSessionsList } from './device-sessions-list';

afterEach(cleanup);

const confirm = '/account/security/sessions/confirm?session=opaque-reference';

test('shows localized device facts and preserves native navigation to confirmation', () => {
    render(<DeviceSessionsList data={{ rows: [{
        device: 'Chrome di Android', active: 'Terakhir aktif 5 menit lalu',
        action: { href: confirm, name: 'Akhiri sesi', label: 'Akhiri sesi Chrome di Android' },
    }] }} />);

    expect(screen.getByRole('listitem')).toBeTruthy();
    expect(screen.getByRole('heading', { level: 3, name: 'Chrome di Android' })).toBeTruthy();
    expect(screen.getByText('Terakhir aktif 5 menit lalu')).toBeTruthy();
    expect(screen.getByRole('link', { name: 'Akhiri sesi Chrome di Android' }).getAttribute('href')).toBe(confirm);
    expect(document.activeElement).toBe(document.body);
});

test('the read-only preview lists device facts without confirmation links', () => {
    render(<DeviceSessionsList showActions={false} data={{ rows: [{
        device: 'Example browser', active: '5 minutes ago',
        action: { href: confirm, name: 'Sign out', label: 'Sign out example browser' },
    }] }} />);

    expect(screen.getByRole('heading', { name: 'Example browser' })).toBeTruthy();
    expect(screen.getByText('5 minutes ago')).toBeTruthy();
    expect(screen.queryByRole('link')).toBeNull();
});

test('shows the localized empty state without creating an action', () => {
    render(<DeviceSessionsList data={{ empty: 'Tidak ada perangkat lain.' }} />);
    expect(screen.getByText('Tidak ada perangkat lain.')).toBeTruthy();
    expect(screen.queryByRole('link')).toBeNull();
});

test('does not replace the Blade row if its confirmation link already has focus', () => {
    const host = document.createElement('div');
    host.innerHTML = '<div id="device-sessions-list-fallback"><ul class="account-session-list">'
        + '<li class="account-session-row"><h3>Chrome</h3><p>Active</p>'
        + '<a href="' + confirm + '" aria-label="End Chrome session">End session</a></li></ul></div><div hidden></div>';
    document.body.append(host);
    try {
        const root = host.lastElementChild as HTMLElement;
        const link = host.querySelector('a');
        link?.focus();

        mountDeviceSessionsList(root);

        expect(document.activeElement).toBe(link);
        expect(root.hidden).toBe(true);
    } finally {
        host.remove();
    }
});
