import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, expect, test } from 'vitest';
import { WorkspaceHelpPage } from './workspace-help-page';

afterEach(cleanup);

test.each([
    ['en', 'Help', 'Find your way around'],
    ['id', 'Bantuan', 'Cara menggunakan ruang kerja'],
] as const)('renders help and keyboard guidance in %s', (locale, heading, cardHeading) => {
    render(<WorkspaceHelpPage locale={locale} />);
    expect(screen.getByRole('heading', { level: 1, name: heading })).toBeDefined();
    expect(screen.getByRole('heading', { level: 2, name: cardHeading })).toBeDefined();
    expect(screen.getByText(/Ctrl\+K/)).toBeDefined();
});
