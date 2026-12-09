import { act, screen } from '@testing-library/react';
import { afterEach, expect, test } from 'vitest';
import { enhanceNotFound } from './not-found-entry';

const copy = { heading: 'Halaman tidak ditemukan', description: 'Alamat ini tidak tersedia.', action: 'Kembali ke beranda', home: '/' };

function nativeDocument(payload: string) {
    const native = document.createElement('div');
    native.id = 'error-copy-native';
    native.className = 'error-copy';
    native.innerHTML = '<h1 id="error-title">Native placeholder</h1><a href="/">Native home</a>';
    const handoff = document.createElement('script');
    handoff.id = 'error-404-data';
    handoff.type = 'application/json';
    handoff.textContent = payload;
    document.body.append(native, handoff);
    return native;
}

afterEach(() => document.body.replaceChildren());

test('mounts localized React content without leaving duplicate headings or home links', () => {
    const native = nativeDocument(JSON.stringify(copy));
    act(() => enhanceNotFound());

    expect(native.isConnected).toBe(false);
    expect(screen.getByRole('heading', { level: 1, name: copy.heading }).id).toBe('error-title');
    expect(screen.getByText(copy.description)).toBeTruthy();
    expect(screen.getByRole('link', { name: copy.action }).getAttribute('href')).toBe('/');
    expect(screen.getAllByRole('link')).toHaveLength(1);
    expect(document.querySelector('.error-copy[data-error404-react]')).toBeTruthy();
});

test('keeps the native link and its focus if the module arrives after keyboard navigation', () => {
    const native = nativeDocument(JSON.stringify(copy));
    const original = screen.getByRole('link', { name: 'Native home' });
    original.focus();
    act(() => enhanceNotFound());

    expect(native.isConnected).toBe(true);
    expect(document.activeElement).toBe(original);
});

test.each(['{', JSON.stringify({ ...copy, home: 'https://external.example.invalid' })])(
    'keeps native content when the optional handoff is invalid',
    (payload) => {
        const native = nativeDocument(payload);
        act(() => enhanceNotFound());

        expect(native.isConnected).toBe(true);
        expect(screen.getByRole('link', { name: 'Native home' })).toBeTruthy();
    },
);
