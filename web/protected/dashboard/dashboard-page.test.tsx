import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, expect, test } from 'vitest';
import { DashboardPage } from './dashboard-page';

afterEach(cleanup);

test.each([
    ['en', 'No workspace data yet'],
    ['id', 'Belum ada data ruang kerja'],
] as const)('renders the dashboard empty state in %s', (locale, heading) => {
    render(<DashboardPage locale={locale} />);
    expect(screen.getByRole('heading', { level: 1, name: 'Dashboard' })).toBeDefined();
    expect(screen.getByRole('heading', { level: 2, name: heading })).toBeDefined();
});
