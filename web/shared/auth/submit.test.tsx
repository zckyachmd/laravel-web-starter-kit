import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountAuthSubmit } from './submit';

function setup() {
    document.body.innerHTML = `<form action="/login" method="post">
        <input type="hidden" name="_token" value="fixture-token">
        <button type="submit" data-auth-submit-fallback>Masuk</button>
        <div data-auth-submit hidden></div>
    </form>`;
    return {
        form: document.querySelector('form')!,
        fallback: document.querySelector('button')!,
        target: document.querySelector<HTMLElement>('[data-auth-submit]')!,
    };
}

afterEach(() => document.body.replaceChildren());

it('commits one localized shared button that submits the original native form', () => {
    const { form, target } = setup();
    let nativeSubmitter: HTMLElement | null = null;
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        nativeSubmitter = (event as SubmitEvent).submitter;
    });

    act(() => mountAuthSubmit(target));

    const actions = form.querySelectorAll<HTMLButtonElement>('button[type=submit]');
    expect(actions).toHaveLength(1);
    expect(actions[0].textContent).toBe('Masuk');
    expect(actions[0].classList.contains('ui-button--primary')).toBe(true);
    expect(actions[0].classList.contains('ui-button--lg')).toBe(true);
    expect(target.hidden).toBe(false);
    expect(actions[0].form).toBe(form);
    expect(form.getAttribute('action')).toBe('/login');
    expect(new FormData(form).get('_token')).toBe('fixture-token');

    actions[0].click();

    expect(nativeSubmitter).toBe(actions[0]);
});

it('does not replace a focused submit control', () => {
    const { target, fallback } = setup();
    fallback.focus();

    act(() => mountAuthSubmit(target));

    expect(target.hidden).toBe(true);
    expect(document.activeElement).toBe(fallback);
});

it('does not replace a button with per-submit routing or runtime factor behavior', () => {
    const { target, fallback } = setup();
    fallback.setAttribute('formaction', '/different');
    act(() => mountAuthSubmit(target));
    expect(target.hidden).toBe(true);

    fallback.removeAttribute('formaction');
    fallback.setAttribute('data-password-fallback', '');
    act(() => mountAuthSubmit(target));
    expect(target.hidden).toBe(true);
});
