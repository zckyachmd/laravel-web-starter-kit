import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, expect, test, vi } from 'vitest';
import { AvatarPicker } from './avatar-picker';

beforeEach(() => {
    document.cookie = 'XSRF-TOKEN=fixture%3D; path=/';
    Object.defineProperty(HTMLDialogElement.prototype, 'showModal', { configurable: true, value() { this.setAttribute('open', ''); } });
    Object.defineProperty(HTMLDialogElement.prototype, 'close', { configurable: true, value() { this.removeAttribute('open'); } });
});
afterEach(() => { cleanup(); vi.restoreAllMocks(); document.cookie = 'XSRF-TOKEN=; Max-Age=0; path=/'; });

test('uploads multipart with same-origin CSRF and reports the private avatar path', async () => {
    const fetch = vi.spyOn(globalThis, 'fetch').mockResolvedValue(new Response(JSON.stringify({ data: { avatar_url: '/profile/photo/version' } }), { status: 200 }));
    const onChanged = vi.fn();
    render(<AvatarPicker language="en" name="Jamie Reader" avatar={null} onChanged={onChanged} />);
    fireEvent.click(screen.getByRole('button', { name: 'Manage photo' }));
    const input = screen.getByLabelText('Profile photo') as HTMLInputElement;
    expect(document.activeElement).not.toBe(input);
    fireEvent.change(input, { target: { files: [new File(['image'], 'photo.png', { type: 'image/png' })] } });
    await waitFor(() => expect(screen.getByRole('button', { name: 'Save photo' }).hasAttribute('disabled')).toBe(false));
    fireEvent.submit(input.closest('form')!);
    await waitFor(() => expect(onChanged).toHaveBeenCalledWith('/profile/photo/version'));
    expect(fetch.mock.calls[0][0]).toBe('/api/v1/account/avatar');
    expect(fetch.mock.calls[0][1]).toMatchObject({ method: 'POST', credentials: 'same-origin', headers: { 'X-XSRF-TOKEN': 'fixture=' } });
    expect(fetch.mock.calls[0][1]?.body).toBeInstanceOf(FormData);
    expect((await screen.findByRole('status')).textContent).toContain('Profile photo updated.');
});

test('requires explicit removal confirmation and handles validation failure', async () => {
    const fetch = vi.spyOn(globalThis, 'fetch').mockResolvedValue(new Response(JSON.stringify({ code: 'validation_failed' }), { status: 422 }));
    const onChanged = vi.fn();
    render(<AvatarPicker language="id" name="Ayu Pratama" avatar="/avatar/current" onChanged={onChanged} />);
    fireEvent.click(screen.getByRole('button', { name: 'Kelola foto' }));
    fireEvent.click(screen.getByRole('button', { name: 'Hapus foto' }));
    expect(fetch).not.toHaveBeenCalled();
    expect(screen.getByText('Hapus foto profil?')).toBeTruthy();
    fireEvent.click(screen.getByRole('button', { name: 'Hapus foto' }));
    await waitFor(() => expect(fetch).toHaveBeenCalledOnce());
    expect(fetch.mock.calls[0][1]).toMatchObject({ method: 'DELETE', body: undefined });
    expect((await screen.findByRole('status')).textContent).toContain('Pilih foto JPG, PNG, atau WebP');
    expect(onChanged).not.toHaveBeenCalled();
});
