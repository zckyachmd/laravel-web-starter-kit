import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { MemoryRouter } from 'react-router';
import { afterEach, expect, test, vi } from 'vitest';
import { PasswordPage } from './password-page';

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    document.cookie = 'XSRF-TOKEN=; Max-Age=0';
});

test('submits to the Fortify action, clears passwords, and focuses invalid fields', async () => {
    document.cookie = 'XSRF-TOKEN=fixture%3D';
    const fetch = vi.fn(async (request: Request) => {
        expect(new URL(request.url).pathname).toBe('/user/password');
        expect(request.method).toBe('PUT');
        expect(request.headers.get('X-XSRF-TOKEN')).toBe('fixture=');
        expect(await request.json()).toEqual({
            current_password: 'incorrect fixture',
            password: 'new fixture phrase',
            password_confirmation: 'new fixture phrase',
        });
        return Response.json({ errors: { current_password: ['Incorrect current password.'] } }, { status: 422 });
    });
    vi.stubGlobal('fetch', fetch);

    render(<MemoryRouter><PasswordPage language="en" /></MemoryRouter>);
    const current = screen.getByLabelText('Current password') as HTMLInputElement;
    const password = screen.getByLabelText('New password') as HTMLInputElement;
    const confirmation = screen.getByLabelText('Confirm password') as HTMLInputElement;
    fireEvent.change(current, { target: { value: 'incorrect fixture' } });
    fireEvent.change(password, { target: { value: 'new fixture phrase' } });
    fireEvent.change(confirmation, { target: { value: 'new fixture phrase' } });
    fireEvent.click(screen.getByRole('button', { name: 'Save' }));

    const error = await screen.findByText('Incorrect current password.');
    expect(screen.queryByRole('alert')).toBeNull();
    expect(current.getAttribute('aria-describedby')?.split(' ')).toContain(error.id);
    expect(fetch).toHaveBeenCalledTimes(1);
    expect(current.value).toBe('');
    expect(password.value).toBe('');
    expect(confirmation.value).toBe('');
    expect(current.getAttribute('aria-invalid')).toBe('true');
    expect(document.activeElement).toBe(current);
});
