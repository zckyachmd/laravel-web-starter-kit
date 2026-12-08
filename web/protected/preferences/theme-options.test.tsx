import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, expect, test } from 'vitest';
import { mountThemeOptions, ThemeOptions } from './theme-options';

afterEach(cleanup);

test('native form distinguishes inherited appearance from an explicit System choice', () => {
    const { container } = render(<form>
        <input type="hidden" name="appearance" value="" />
        <ThemeOptions options={[
            { value: 'light', label: 'Terang', checked: false, invalid: false },
            { value: 'dark', label: 'Gelap', checked: false, invalid: false },
            { value: 'system', label: 'Sistem', checked: false, invalid: false },
        ]} />
    </form>);
    const form = container.querySelector('form')!;
    expect(new FormData(form).getAll('appearance')).toEqual(['']);
    fireEvent.click(screen.getByRole('radio', { name: 'Sistem' }));
    expect(new FormData(form).getAll('appearance')).toEqual(['', 'system']);
    fireEvent.click(screen.getByRole('radio', { name: 'Gelap' }));
    expect(new FormData(form).getAll('appearance')).toEqual(['', 'dark']);
});

test('keeps the server-rendered choices when the user has already selected a theme', () => {
    const container = document.createElement('div');
    container.innerHTML = '<div data-preferences-theme-fallback><label data-theme-choice="light"><input type="radio" name="appearance" value="light"><span class="account-theme-choice__label">Terang</span></label></div><div hidden></div>';
    const input = container.querySelector('input')!;
    input.checked = true;
    const root = container.lastElementChild as HTMLElement;
    mountThemeOptions(root);
    expect(container.querySelector('input')).toBe(input);
    expect(root.hidden).toBe(true);
});
