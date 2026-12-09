import { act } from '@testing-library/react';
import { afterEach, expect, it } from 'vitest';
import { mountVerifyEmail } from './verify-email';

const state = {
    notice: 'Periksa folder spam.',
    errors: [],
    errorHeading: 'Periksa kembali.',
    csrf: 'fixture-csrf',
    resend: { path: '/email/verification-notification', label: 'Kirim ulang tautan' },
    logout: { path: '/logout', label: 'Keluar' },
};

function setup(raw = JSON.stringify(state)) {
    document.body.innerHTML = '<div data-auth-verify-email-fallback><button>Native notice</button></div>'
        + '<div data-auth-verify-email-react hidden></div><script type="application/json"></script>';
    const fallback = document.querySelector<HTMLElement>('[data-auth-verify-email-fallback]')!;
    const target = document.querySelector<HTMLElement>('[data-auth-verify-email-react]')!;
    const script = document.querySelector('script')!;
    script.textContent = raw;

    return { fallback, target, script, mount: () => act(() => mountVerifyEmail(target, fallback, script)) };
}

afterEach(() => document.body.replaceChildren());

it('renders the actual POST controls solely from explicit page data, not fallback HTML', () => {
    const { fallback, target, script, mount } = setup();
    mount();

    expect(fallback.isConnected).toBe(false);
    expect(script.isConnected).toBe(false);
    expect(target.hidden).toBe(false);
    expect(Array.from(target.querySelectorAll('form'), (form) => [
        new URL(form.action).pathname, form.method, new FormData(form).get('_token'), form.querySelector('button')?.textContent,
    ])).toEqual([
        ['/email/verification-notification', 'post', 'fixture-csrf', 'Kirim ulang tautan'],
        ['/logout', 'post', 'fixture-csrf', 'Keluar'],
    ]);
    expect(target.querySelector('[role=status]')?.textContent).toBe(state.notice);
});

it('preserves one blue notice after resend and owns server errors as separate plain text', () => {
    const notice = 'Tautan verifikasi baru sudah dikirim. Periksa folder spam.';
    const errors = ['Coba lagi. <strong>bukan HTML</strong>', 'Terjadi kesalahan.'];
    const { target, mount } = setup(JSON.stringify({ ...state, notice, errors }));
    mount();

    expect(Array.from(target.querySelectorAll('[role=status].ui-alert--info'), (alert) => alert.textContent)).toEqual([notice]);
    expect(Array.from(target.querySelectorAll('[role=alert].ui-alert--danger li'), (item) => item.textContent)).toEqual(errors);
    expect(target.querySelector('[role=alert] strong')).toBeNull();
});

it('does not replace the native notice when keyboard focus has already entered its controls', () => {
    const { fallback, target, mount } = setup();
    const button = fallback.querySelector('button')!;
    button.focus();
    mount();

    expect(fallback.isConnected).toBe(true);
    expect(target.hidden).toBe(true);
    expect(document.activeElement).toBe(button);
});

it.each([
    '{', JSON.stringify(null), JSON.stringify({ ...state, csrf: '' }), JSON.stringify({ ...state, errors: '<html>' }),
    JSON.stringify({ ...state, resend: { ...state.resend, path: '//other.example/submit' } }),
    JSON.stringify({ ...state, logout: { ...state.logout, path: '/\\other.example/logout' } }),
])('keeps the native page when the handoff is unusable: %s', (raw) => {
    const { fallback, target, mount } = setup(raw);
    mount();

    expect(fallback.isConnected).toBe(true);
    expect(target.hidden).toBe(true);
    expect(target.querySelector('form')).toBeNull();
});
