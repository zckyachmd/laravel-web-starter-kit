import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, expect, test, vi } from 'vitest';
import { ProfileEditor } from './profile-editor';

beforeEach(() => {
    document.cookie = 'XSRF-TOKEN=fixture%3D; path=/';
});

afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
    document.cookie = 'XSRF-TOKEN=; Max-Age=0; path=/';
});

test('submits only the editable fields and current password with same-origin CSRF proof', async () => {
    const onSaved = vi.fn();
    const onCancel = vi.fn();
    const fetch = vi.fn(async (request: Request) => {
        expect(request.url).toBe(window.location.origin + '/api/v1/account/profile');
        expect(request.method).toBe('PATCH');
        expect(request.credentials).toBe('same-origin');
        expect(request.redirect).toBe('error');
        expect(request.headers.get('X-XSRF-TOKEN')).toBe('fixture=');
        expect(await request.json()).toEqual({
            name: 'Éka Wijanarko', username: ' EKA.42 ', current_password: ' current password ',
        });

        return Response.json({ data: { name: 'Éka Wijanarko', username: 'eka.42', email: 'eka@example.test' } });
    });
    vi.stubGlobal('fetch', fetch);
    render(<ProfileEditor profile={{ name: 'Éka Wijanarko', username: null, email: 'eka@example.test', email_verification: 'verified' }}
        language="en" onCancel={onCancel} onSaved={onSaved} />);

    const username = screen.getByRole('textbox', { name: 'Username' }) as HTMLInputElement;
    const password = screen.getByLabelText('Current password') as HTMLInputElement;
    expect(username.value).toBe('');
    expect((screen.getByLabelText('Email address') as HTMLInputElement).readOnly).toBe(false);
    expect((screen.getByLabelText('Email address') as HTMLInputElement).value).toBe('eka@example.test');
    fireEvent.input(username, { target: { value: ' EKA.42 ' } });
    fireEvent.input(password, { target: { value: ' current password ' } });
    fireEvent.submit(password.form!);
    fireEvent.submit(password.form!);

    expect(password.value).toBe('');
    expect(await screen.findByText('Profile updated.')).toBeTruthy();
    expect(fetch).toHaveBeenCalledTimes(1);
    expect(username.value).toBe('eka.42');
    expect(onSaved).toHaveBeenCalledWith({ name: 'Éka Wijanarko', username: 'eka.42', email: 'eka@example.test' });
    fireEvent.click(screen.getByRole('button', { name: 'Cancel edit' }));
    expect(onCancel).toHaveBeenCalledOnce();
});

test('keeps drafts and focuses the field with a localized validation error', async () => {
    const onSaved = vi.fn();
    const draft = 'Aleksandra Wiśniewska-Kowalczyk';
    vi.stubGlobal('fetch', vi.fn(async () => Response.json({
        code: 'validation_failed', errors: { username: ['Nama pengguna sudah digunakan.'] },
    }, { status: 422 })));
    render(<ProfileEditor profile={{ name: 'Éka Wijanarko', username: 'old-name', email: 'eka@example.test', email_verification: 'verified' }}
        language="id" onCancel={vi.fn()} onSaved={onSaved} />);

    const name = screen.getByRole('textbox', { name: 'Nama lengkap' }) as HTMLInputElement;
    const username = screen.getByRole('textbox', { name: 'Nama pengguna' }) as HTMLInputElement;
    const password = screen.getByLabelText('Kata sandi saat ini') as HTMLInputElement;
    fireEvent.input(name, { target: { value: draft } });
    fireEvent.input(username, { target: { value: 'nama-baru' } });
    fireEvent.input(password, { target: { value: 'current password' } });
    fireEvent.submit(password.form!);

    const error = await screen.findByText('Nama pengguna sudah digunakan.');
    expect(username.nextElementSibling).toBe(error);
    expect(screen.queryByRole('alert')).toBeNull();
    expect(username.getAttribute('aria-invalid')).toBe('true');
    expect(username.getAttribute('aria-describedby')?.split(' ')).toContain(error.id);
    expect(document.activeElement).toBe(username);
    expect(name.value).toBe(draft);
    expect(username.value).toBe('nama-baru');
    expect(password.value).toBe('');
    expect(onSaved).not.toHaveBeenCalled();
});

test('uses the standard email hint when verification is not required', () => {
    render(<ProfileEditor profile={{ name: 'Éka Wijanarko', username: 'eka', email: 'eka@example.test', email_verification: 'not_required' }}
        language="en" onCancel={vi.fn()} onSaved={vi.fn()} />);

    expect(screen.getByText('You can also sign in with this email address.')).toBeTruthy();
});

test.each([
    ['name', 'Full name'],
    ['username', 'Username'],
    ['email', 'Email address'],
    ['current_password', 'Current password'],
] as const)('shows and focuses a server validation error for %s', async (field, label) => {
    vi.stubGlobal('fetch', vi.fn(async () => Response.json({
        code: 'validation_failed', errors: { [field]: ['This field is invalid.'] },
    }, { status: 422 })));
    render(<ProfileEditor profile={{ name: 'Éka Wijanarko', username: 'eka', email: 'eka@example.test', email_verification: 'verified' }}
        language="en" onCancel={vi.fn()} onSaved={vi.fn()} />);

    const input = screen.getByLabelText(label) as HTMLInputElement;
    if (field === 'current_password') fireEvent.input(input, { target: { value: 'wrong password' } });
    fireEvent.submit(input.form!);

    expect(await screen.findByText('This field is invalid.')).toBeTruthy();
    expect(input.getAttribute('aria-invalid')).toBe('true');
    await waitFor(() => expect(document.activeElement).toBe(input));
});

test('does not send the password when there is no CSRF cookie', async () => {
    document.cookie = 'XSRF-TOKEN=; Max-Age=0; path=/';
    const fetch = vi.fn();
    const onSaved = vi.fn();
    vi.stubGlobal('fetch', fetch);
    render(<ProfileEditor profile={{ name: 'Éka Wijanarko', username: 'eka', email: 'eka@example.test', email_verification: 'verified' }}
        language="en" onCancel={vi.fn()} onSaved={onSaved} />);

    const password = screen.getByLabelText('Current password') as HTMLInputElement;
    fireEvent.input(password, { target: { value: 'current password' } });
    fireEvent.submit(password.form!);

    expect(await screen.findByText('Reload the page to refresh your session before retrying.')).toBeTruthy();
    expect(password.value).toBe('');
    expect(fetch).not.toHaveBeenCalled();
    expect(onSaved).not.toHaveBeenCalled();
});

test.each([
    ['Legacy@Example.test', undefined],
    ['legacy@example.test', undefined],
    ['new@example.test', 'new@example.test'],
])('saves a legacy profile using only a changed address (%s)', async (typed, submitted) => {
    const fetch = vi.fn(async (request: Request) => {
        expect(await request.json()).toEqual({
            name: 'Legacy Profile', username: 'legacy', current_password: 'fixture password',
            ...(submitted ? { email: submitted } : {}),
        });
        return Response.json({ data: { name: 'Legacy Profile', username: 'legacy', email: submitted ?? 'Legacy@Example.test' } });
    });
    vi.stubGlobal('fetch', fetch);
    render(<ProfileEditor profile={{ name: 'Legacy Profile', username: 'legacy', email: 'Legacy@Example.test', email_verification: 'verified' }}
        language="en" onCancel={vi.fn()} onSaved={vi.fn()} />);

    expect(screen.queryByRole('checkbox')).toBeNull();
    const email = screen.getByLabelText('Email address') as HTMLInputElement;
    const password = screen.getByLabelText('Current password') as HTMLInputElement;
    fireEvent.input(email, { target: { value: typed } });
    fireEvent.input(password, { target: { value: 'fixture password' } });
    fireEvent.submit(password.form!);
    expect(await screen.findByText('Profile updated.')).toBeTruthy();
    expect(fetch).toHaveBeenCalledTimes(1);
});

test('never submits an email value that silently changed in the DOM', () => {
    const fetch = vi.fn();
    vi.stubGlobal('fetch', fetch);
    render(<ProfileEditor profile={{ name: 'Legacy Profile', username: 'legacy', email: 'Legacy@Example.test', email_verification: 'verified' }}
        language="en" onCancel={vi.fn()} onSaved={vi.fn()} />);

    const email = screen.getByLabelText('Email address') as HTMLInputElement;
    const password = screen.getByLabelText('Current password') as HTMLInputElement;
    email.value = 'silently-replaced@example.test';
    fireEvent.input(password, { target: { value: 'fixture password' } });
    fireEvent.submit(password.form!);
    expect(screen.getByText(/edit it directly/)).toBeTruthy();
    expect(document.activeElement).toBe(email);
    expect(fetch).not.toHaveBeenCalled();
});
