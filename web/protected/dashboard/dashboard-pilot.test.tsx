import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, expect, test, vi } from 'vitest';
import { DashboardPilot, mountDashboardPilot } from './dashboard-pilot';

afterEach(cleanup);

test('renders the localized empty dashboard without moving focus', () => {
    const onReady = vi.fn();
    render(<DashboardPilot onReady={onReady} copy={{
        heading: 'Dasbor', description: 'Ringkasan aktivitas.',
        emptyHeading: 'Belum ada data', emptyDescription: 'Aktivitas akan muncul di sini.',
    }} />);

    expect(screen.getByRole('heading', { level: 1, name: 'Dasbor' })).toBeTruthy();
    expect(screen.getByRole('heading', { level: 2, name: 'Belum ada data' })).toBeTruthy();
    expect(screen.getByText('Aktivitas akan muncul di sini.')).toBeTruthy();
    expect(document.activeElement).toBe(document.body);
    expect(onReady).toHaveBeenCalledTimes(1);
});

test('does not remove usable fallback when the mount data is incomplete', () => {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = '<div id="dashboard-pilot-fallback">Existing dashboard</div><div hidden></div>';
    const root = wrapper.lastElementChild as HTMLElement;
    mountDashboardPilot(root);
    expect(wrapper.firstElementChild?.textContent).toBe('Existing dashboard');
    expect(root.hidden).toBe(true);
});
