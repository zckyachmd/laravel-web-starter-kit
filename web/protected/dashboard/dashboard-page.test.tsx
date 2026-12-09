import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, expect, test } from 'vitest';
import { DashboardPage } from './dashboard-page';

afterEach(cleanup);

test.each([
    ['en', 'No activity to display', 'Open workspace guide'],
    ['id', 'Belum ada aktivitas untuk ditampilkan', 'Buka panduan ruang kerja'],
] as const)('renders the dashboard empty state in %s', (locale, heading, help) => {
    render(<DashboardPage locale={locale} />);
    expect(screen.getByRole('heading', { level: 1, name: 'Dashboard' })).toBeDefined();
    expect(screen.getByRole('heading', { level: 2, name: heading })).toBeDefined();
    expect(screen.getAllByRole('link')).toHaveLength(1);
    expect(screen.getByRole('link', { name: help }).getAttribute('href')).toBe('/dashboard/help');
});
