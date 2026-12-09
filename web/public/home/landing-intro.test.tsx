import { act } from '@testing-library/react';
import { expect, test } from 'vitest';
import { mountLandingIntro } from './landing-intro';

test('hydrates the localized server nodes in place without touching the sign-in link or focus', async () => {
    const container = document.createElement('div');
    container.innerHTML = `
        <section aria-labelledby="landing-title">
            <div class="public-hero__intro" data-react-landing-intro><span class="public-hero__label"><span aria-hidden="true"></span>Beranda</span><h1 id="landing-title">Selamat datang di A &amp; B</h1><p>Deskripsi lokal</p></div>
            <a href="/login">Masuk</a>
        </section>`;
    document.body.append(container);
    let react: ReturnType<typeof mountLandingIntro>;

    try {
        const link = container.querySelector('a')!;
        const root = container.querySelector<HTMLElement>('[data-react-landing-intro]')!;
        const serverNodes = [...root.children];
        link.focus();

        await act(async () => { react = mountLandingIntro(root); });

        expect(root.hasAttribute('data-react-ready')).toBe(true);
        expect(container.querySelectorAll('#landing-title')).toHaveLength(1);
        expect(root.querySelector('h1')?.textContent).toBe('Selamat datang di A & B');
        serverNodes.forEach((node, index) => expect(root.children[index]).toBe(node));
        expect(container.querySelector('a')).toBe(link);
        expect(document.activeElement).toBe(link);
    } finally {
        await act(async () => react?.unmount());
        container.remove();
    }
});

test('leaves incomplete server markup untouched', () => {
    const root = document.createElement('div');
    root.innerHTML = '<h1 id="landing-title">Welcome</h1>';
    const heading = root.firstElementChild;

    expect(mountLandingIntro(root)).toBeUndefined();
    expect(root.firstElementChild).toBe(heading);
});
