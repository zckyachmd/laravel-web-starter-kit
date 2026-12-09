import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, expect, test } from 'vitest';
import { mountProfileEditField, TextProfileField } from './profile-edit-fields';

afterEach(cleanup);

test('preserves native form association and exposes the hint and server validation error', () => {
    render(<form><TextProfileField name="username" label="Nama pengguna" value="draft"
        hint="Gunakan huruf kecil." desktopHint error="Sudah digunakan." /></form>);
    const input = screen.getByRole('textbox', { name: 'Nama pengguna' }) as HTMLInputElement;
    expect(new FormData(input.form!).get('username')).toBe('draft');
    expect(input.maxLength).toBe(32);
    expect(input.required).toBe(true);
    expect(input.getAttribute('aria-describedby')).toBe('profile-username-error profile-username-hint');
    expect(input.getAttribute('aria-invalid')).toBe('true');
    expect(document.activeElement).not.toBe(input);
});

test('does not replace the native field after the user types or autofill changes it', () => {
    const container = document.createElement('div');
    container.innerHTML = '<div data-profile-edit-fallback><label for="profile-name">Nama</label><input id="profile-name" name="name" value="Original"></div><div data-profile-edit-field="name" hidden></div>';
    const input = container.querySelector('input')!;
    const root = container.lastElementChild as HTMLElement;
    input.value = 'Work in progress';
    mountProfileEditField(root);
    expect(container.querySelector('input')).toBe(input);
    expect(input.value).toBe('Work in progress');
    expect(root.hidden).toBe(true);
});
