import { act, cleanup, fireEvent, render, within } from '@testing-library/react';
import { hydrateRoot } from 'react-dom/client';
import { renderToString } from 'react-dom/server';
import { afterEach, expect, it } from 'vitest';
import { PasswordInput } from './input';

function Fixture({ language = 'en' }: { language?: 'id' | 'en' }) {
    return <form action="/login" method="post">
        <label htmlFor="password">Password</label>
        <PasswordInput id="password" name="password" language={language}
            autoComplete="current-password" required aria-describedby="password-error" />
        <p id="password-error">Incorrect password.</p>
        <button type="submit">Sign in</button>
    </form>;
}

afterEach(cleanup);

it('server markup exposes the native field and its error without promising an unavailable action', () => {
    const container = document.createElement('div');
    container.innerHTML = renderToString(<Fixture />);
    const field = within(container).getByLabelText<HTMLInputElement>('Password');

    expect(field.type).toBe('password');
    expect(field.autocomplete).toBe('current-password');
    expect(field.required).toBe(true);
    expect(field.form?.method).toBe('post');
    expect(field.getAttribute('aria-describedby')).toBe('password-error');
    expect(container.querySelector('[aria-controls="password"], #password-visibility')).toBeNull();
});

it('hydrates without replacing the native field and adds localized reveal without taking focus', async () => {
    const container = document.createElement('div');
    container.innerHTML = renderToString(<Fixture language="id" />);
    document.body.append(container);
    const native = within(container).getByLabelText<HTMLInputElement>('Password');
    native.focus();
    native.value = 'untouched synthetic password';
    const recoveries: unknown[] = [];
    let root!: ReturnType<typeof hydrateRoot>;
    try {
        await act(async () => {
            root = hydrateRoot(container, <Fixture language="id" />, { onRecoverableError: (error) => recoveries.push(error) });
        });
        expect(recoveries).toEqual([]);
        expect(within(container).getByLabelText('Password')).toBe(native);
        expect(document.activeElement).toBe(native);
        expect(native.value).toBe('untouched synthetic password');
        expect(native.getAttribute('aria-describedby')).toBe('password-error password-visibility');
        const toggle = within(container).getByRole('button', { name: 'Tampilkan kata sandi' });
        expect(toggle.tabIndex).toBe(-1);
        fireEvent.keyDown(native, { key: 'F2' });
        expect(native.type).toBe('text');
        expect(toggle.getAttribute('aria-pressed')).toBe('true');
        fireEvent.click(toggle);
        expect(native.type).toBe('password');
    } finally {
        if (root) act(() => root.unmount());
        container.remove();
    }
});

it('preserves the mounted client eye and only handles unmodified F2', () => {
    const page = render(<Fixture />);
    const native = page.getByLabelText('Password') as HTMLInputElement;
    expect(page.getByRole('button', { name: 'Show password' })).toBeDefined();
    fireEvent.keyDown(native, { key: 'F2', altKey: true });
    expect(native.type).toBe('password');
    fireEvent.keyDown(native, { key: 'F2' });
    expect(native.type).toBe('text');
});
