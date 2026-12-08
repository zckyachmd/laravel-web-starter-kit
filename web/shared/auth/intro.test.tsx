import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { hydrateAuthIntro } from './intro';

afterEach(() => document.body.replaceChildren());

it('hydrates server-localized text without replacing the heading or touching form controls', async () => {
    document.body.innerHTML = '<h1 id="auth-title" data-auth-intro>Masuk &amp; lanjut</h1><form><input name="login"></form>';
    const heading = document.querySelector('h1')!;
    const input = document.querySelector('input')!;
    const text = heading.firstChild;
    input.value = 'already typed';
    input.focus();

    await act(async () => hydrateAuthIntro(heading));

    expect(heading.id).toBe('auth-title');
    expect(heading.textContent).toBe('Masuk & lanjut');
    expect(heading.firstChild).toBe(text);
    expect(heading.hasAttribute('data-auth-intro-ready')).toBe(true);
    expect(document.activeElement).toBe(input);
    expect(input.value).toBe('already typed');
});

it('leaves unexpected markup untouched instead of reinterpreting it as React text', () => {
    document.body.innerHTML = '<p data-auth-intro><em>Text</em></p>';
    const description = document.querySelector('p')!;

    hydrateAuthIntro(description);

    expect(description.querySelector('em')?.textContent).toBe('Text');
    expect(description.hasAttribute('data-auth-intro-ready')).toBe(false);
});
