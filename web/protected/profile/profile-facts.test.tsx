import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, expect, test, vi } from 'vitest';
import { mountProfileFacts, ProfileFacts } from './profile-facts';

afterEach(cleanup);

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

test('keeps Blade account facts when React mount data is incomplete', () => {
    const container = document.createElement('div');
    container.innerHTML = '<div id="profile-facts-fallback">Existing facts</div><div hidden></div>';
    const root = container.lastElementChild as HTMLElement;
    mountProfileFacts(root);
    expect(container.firstElementChild?.textContent).toBe('Existing facts');
    expect(root.hidden).toBe(true);
});
