import { act, cleanup, render, screen } from '@testing-library/react';
import { afterEach, expect, test } from 'vitest';
import { mountSecurityOverview } from './overview';

afterEach(cleanup);

test('uses the server-provided localized status while preserving heading references and focus', async () => {
    const { container } = render(
        <section aria-labelledby="totp-title">
            <div id="authenticator-copy">
                <h2 id="totp-title">Aplikasi autentikator</h2>
                <p>Lindungi akun dengan kode dari aplikasi.</p>
            </div>
            <div hidden data-security-overview-copy="authenticator-copy" />
            <span id="authenticator-status">Aktif</span>
            <span hidden data-security-overview-status="authenticator-status" />
            <button type="button">Lihat kode</button>
        </section>,
    );
    const button = screen.getByRole('button', { name: 'Lihat kode' });
    button.focus();

    const markers = container.querySelectorAll<HTMLElement>('[data-security-overview-copy], [data-security-overview-status]');
    await act(async () => {
        markers.forEach(mountSecurityOverview);
    });

    expect(container.querySelector('#authenticator-copy')).toBeNull();
    expect(screen.getByRole('heading', { name: 'Aplikasi autentikator', level: 2 }).id).toBe('totp-title');
    expect(screen.getByRole('region', { name: 'Aplikasi autentikator' })).toBeTruthy();
    expect(screen.getByText('Lindungi akun dengan kode dari aplikasi.').tagName).toBe('P');
    expect(screen.getByText('Aktif').classList.contains('ui-badge--success')).toBe(true);
    expect(document.activeElement).toBe(button);
});

test('preserves the Blade fallback when the copy is incomplete', () => {
    const host = document.createElement('div');
    host.innerHTML = '<div id="security-copy"><h2>Security</h2></div><div hidden data-security-overview-copy="security-copy"></div>';

    const marker = host.lastElementChild as HTMLElement;
    mountSecurityOverview(marker);

    expect(marker.hidden).toBe(true);
    expect(host.firstElementChild?.textContent).toBe('Security');
});
