import { cleanup, render, screen, waitFor } from '@testing-library/react';
import { createMemoryRouter, Outlet, RouterProvider } from 'react-router';
import { afterEach, expect, it } from 'vitest';
import { WorkspaceRouteError } from './workspace-route-error';

afterEach(cleanup);

it('shows a localized, focused recovery state for a thrown loader failure without disclosing the payload', async () => {
    const router = createMemoryRouter([{
        Component: () => <><p>Workspace shell</p><main><Outlet /></main></>,
        children: [{
            path: '/account/preferences',
            element: <p>Preferences fixture</p>,
            loader: () => { throw new Error('synthetic-internal-details with 404 text only'); },
            hydrateFallbackElement: <p>Loading</p>,
            errorElement: <WorkspaceRouteError locale="id" />,
        }],
    }], { initialEntries: ['/account/preferences'] });

    render(<RouterProvider router={router} />);
    const heading = await screen.findByRole('heading', { name: 'Halaman ini gagal dimuat', level: 1 });
    await waitFor(() => expect(document.activeElement).toBe(heading));
    expect(screen.getByText('Workspace shell')).toBeTruthy();
    expect(screen.getByText('Galat', { exact: true }).getAttribute('aria-hidden')).toBe('true');
    expect(screen.queryByText('404', { exact: true })).toBeNull();
    expect(screen.queryByText(/synthetic-internal-details|Unexpected Application Error/)).toBeNull();
    expect(screen.getByRole('button', { name: 'Muat ulang halaman' })).toBeTruthy();
    expect(screen.getByRole('link', { name: 'Buka dashboard' }).getAttribute('href')).toBe('/dashboard');
});

it('provides a generic home action for a client-only unmatched location without echoing the path', async () => {
    const router = createMemoryRouter([{
        Component: Outlet,
        errorElement: <WorkspaceRouteError locale="en" standalone />,
        children: [{ path: '/dashboard', element: <p>Dashboard</p> }],
    }], { initialEntries: ['/unmatched-synthetic-path'] });

    render(<RouterProvider router={router} />);
    const heading = await screen.findByRole('heading', { name: 'This page isn’t available' });
    await waitFor(() => expect(document.activeElement).toBe(heading));
    expect(document.title).toBe('This page isn’t available');
    expect(screen.getByRole('main').contains(heading)).toBe(true);
    expect(screen.getByText('404', { exact: true }).getAttribute('aria-hidden')).toBe('true');
    expect(screen.queryByText(/unmatched-synthetic-path/)).toBeNull();
    expect(screen.queryByRole('button', { name: 'Reload page' })).toBeNull();
    expect(screen.getByRole('link', { name: 'Go to dashboard' }).getAttribute('href')).toBe('/dashboard');
});

it('uses 404 for a structured not-found response without exposing status text or data', async () => {
    const router = createMemoryRouter([{
        path: '/fixture',
        element: <p>Not-found fixture</p>,
        loader: () => { throw new Response('internal-fake-body', { status: 404, statusText: 'private-fake-status' }); },
        hydrateFallbackElement: <p>Loading</p>,
        errorElement: <WorkspaceRouteError locale="id" />,
    }], { initialEntries: ['/fixture'] });

    render(<RouterProvider router={router} />);
    expect(await screen.findByRole('heading', { name: 'Halaman ini tidak tersedia' })).toBeTruthy();
    expect(screen.getByText('404', { exact: true })).toBeTruthy();
    expect(screen.queryByText(/internal-fake-body|private-fake-status/)).toBeNull();
    expect(screen.queryByRole('button', { name: 'Muat ulang halaman' })).toBeNull();
});
