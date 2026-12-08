import { act, cleanup, within } from '@testing-library/react';
import { afterEach, expect, test } from 'vitest';
import { mountPasswordSection } from './password-pilot';

afterEach(() => {
    cleanup();
    document.body.replaceChildren();
});

function fixture() {
    const form = document.createElement('form');
    form.innerHTML = `<header data-password-pilot-fallback="intro"><h2>Ubah kata sandi</h2><p>Jaga keamanan akun.</p></header>
        <div data-account-password-pilot="intro" hidden></div>
        <input name="_token" value="native" type="hidden">
        <input name="password" type="password" autocomplete="new-password">
        <div data-password-pilot-fallback="actions"><a href="/account/security">Batal</a><button type="submit">Simpan</button></div>
        <div data-account-password-pilot="actions" hidden></div>`;
    document.body.append(form);
    return form;
}

test('mounts translated controls and does not replace or unfocus the native fields', () => {
    const form = fixture();
    const password = form.querySelector<HTMLInputElement>('input[name=password]')!;
    password.focus();
    password.value = 'typed before React loaded';
    act(() => form.querySelectorAll<HTMLElement>('[data-account-password-pilot]').forEach(mountPasswordSection));

    expect(form.querySelectorAll('[data-password-pilot-fallback]')).toHaveLength(0);
    expect(within(form).getByRole('heading', { name: 'Ubah kata sandi' })).toBeTruthy();
    expect(within(form).getByRole('link', { name: 'Batal' }).getAttribute('href')).toBe('/account/security');
    const button = within(form).getByRole('button', { name: 'Simpan' }) as HTMLButtonElement;
    expect(button.form).toBe(form);
    expect(button.type).toBe('submit');
    expect(document.activeElement).toBe(password);
    expect(new FormData(form).get('password')).toBe('typed before React loaded');
    expect(new FormData(form).get('_token')).toBe('native');
});

test('leaves the Blade actions intact if the cancel link already has focus', () => {
    const form = fixture();
    const cancel = within(form).getByRole('link', { name: 'Batal' });
    cancel.focus();
    const mount = form.querySelector<HTMLElement>('[data-account-password-pilot="actions"]')!;
    act(() => mountPasswordSection(mount));
    expect(mount.hidden).toBe(true);
    expect(document.activeElement).toBe(cancel);
});
