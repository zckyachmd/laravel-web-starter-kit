import { act } from '@testing-library/react';
import { expect, test } from 'vitest';
import { mountLandingIntro } from './landing-intro';

test('enhances the localized landing intro without touching the sign-in link or focus', async () => {
    const container = document.createElement('div');
    container.innerHTML = `
        <section aria-labelledby="landing-title">
            <div id="landing-intro-fallback">
                <span class="public-hero__label"><span aria-hidden="true"></span>Beranda</span>
                <h1 id="landing-title">Selamat datang di A &amp; B</h1>
                <p>Deskripsi lokal</p>
            </div>
            <div id="landing-intro-pilot" hidden></div>
            <a href="/login">Masuk</a>
        </section>`;
    document.body.append(container);

    try {
        const link = container.querySelector('a')!;
        const root = container.querySelector<HTMLElement>('#landing-intro-pilot')!;
        link.focus();

        await act(async () => { mountLandingIntro(root); });

        expect(root.hidden).toBe(false);
        expect(container.querySelector('#landing-intro-fallback')).toBeNull();
        expect(container.querySelectorAll('#landing-title')).toHaveLength(1);
        expect(root.querySelector('#landing-title')?.textContent).toBe('Selamat datang di A & B');
        expect(root.querySelector('p')?.textContent).toBe('Deskripsi lokal');
        expect(root.querySelector('.public-hero__label')?.textContent).toBe('Beranda');
        expect(container.querySelector('a')).toBe(link);
        expect(document.activeElement).toBe(link);
    } finally {
        container.remove();
    }
});

test('keeps Blade content visible when the mount source is incomplete', () => {
    const container = document.createElement('div');
    container.innerHTML = '<div id="landing-intro-fallback"><h1 id="landing-title">Welcome</h1></div><div hidden></div>';
    const root = container.lastElementChild as HTMLElement;

    mountLandingIntro(root);

    expect(root.hidden).toBe(true);
    expect(container.firstElementChild?.textContent).toBe('Welcome');
});
