import { act } from '@testing-library/react';
import { expect, test } from 'vitest';
import { mountLandingIntro } from './landing-intro';

const signIn = { href: '/login', label: 'Masuk' };
const local = { label: 'Beranda', title: 'Selamat datang di A & B', description: 'Deskripsi lokal' };

function fixture(hasLink: boolean, data: string) {
    const container = document.createElement('section');
    const link = hasLink ? '<a href="/login" class="ui-button ui-button--primary ui-button--lg">Masuk</a>' : '';
    container.innerHTML = `<div data-react-landing-intro><div class="public-hero__intro"><span class="public-hero__label"><span aria-hidden="true"></span>Beranda</span><h1 id="landing-title">Selamat datang di A &amp; B</h1><p>Deskripsi lokal</p></div>${link}</div><script type="application/json" id="landing-hero-data"></script>`;
    container.querySelector('script')!.textContent = data;
    document.body.append(container);
    return { container, root: container.querySelector<HTMLElement>('[data-react-landing-intro]')! };
}

test.each([true, false])('hydrates the exact server nodes and optional native link in place (link: %s)', async (hasLink) => {
    const { container, root } = fixture(hasLink, JSON.stringify({ ...local, signIn: hasLink ? signIn : null }));
    const link = root.querySelector('a');
    const serverNodes = [...root.querySelectorAll('*')];
    let react: ReturnType<typeof mountLandingIntro>;
    try {
        link?.focus();
        await act(async () => { react = mountLandingIntro(root); });
        expect(root.hasAttribute('data-react-ready')).toBe(true);
        expect(root.querySelectorAll('#landing-title')).toHaveLength(1);
        expect(root.querySelector('h1')?.textContent).toBe(local.title);
        expect([...root.querySelectorAll('*')].every((node, index) => node === serverNodes[index])).toBe(true);
        expect(root.querySelector('a')).toBe(link);
        if (link) expect(document.activeElement).toBe(link);
    } finally {
        await act(async () => react?.unmount());
        container.remove();
    }
});

test.each([
    '',
    JSON.stringify({ ...local, title: 'Wrong heading', signIn }),
    JSON.stringify({ ...local, signIn: null }),
    JSON.stringify({ ...local, signIn: { ...signIn, href: 'https://example.test/login' } }),
])('retains the native heading and link when the handoff cannot be used (%s)', (data) => {
    const { container, root } = fixture(true, data);
    try {
        const heading = root.querySelector('h1');
        const link = root.querySelector('a');
        expect(mountLandingIntro(root)).toBeUndefined();
        expect(root.querySelector('h1')).toBe(heading);
        expect(root.querySelector('a')).toBe(link);
        expect(root.hasAttribute('data-react-ready')).toBe(false);
    } finally {
        container.remove();
    }
});
