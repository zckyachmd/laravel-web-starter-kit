import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { MemoryRouter } from 'react-router';
import { afterEach, beforeEach, expect, test, vi } from 'vitest';
import { AuthenticatorSetupPage } from './authenticator-setup-page';

const { post } = vi.hoisted(() => ({ post: vi.fn() }));

vi.mock('./security-api', () => ({
    securityClient: () => ({ POST: post }),
    securityWriteHeaders: () => ({ 'X-XSRF-TOKEN': 'fixture' }),
}));

const dialogPrototype = HTMLDialogElement.prototype;
const openDescriptor = Object.getOwnPropertyDescriptor(dialogPrototype, 'showModal');
const closeDescriptor = Object.getOwnPropertyDescriptor(dialogPrototype, 'close');

afterEach(() => {
    cleanup();
    if (openDescriptor) Object.defineProperty(dialogPrototype, 'showModal', openDescriptor);
    else Reflect.deleteProperty(dialogPrototype, 'showModal');
    if (closeDescriptor) Object.defineProperty(dialogPrototype, 'close', closeDescriptor);
    else Reflect.deleteProperty(dialogPrototype, 'close');
    post.mockReset();
});

beforeEach(() => {
    Object.defineProperty(dialogPrototype, 'showModal', { configurable: true, value(this: HTMLDialogElement) {
        this.setAttribute('open', '');
    } });
    Object.defineProperty(dialogPrototype, 'close', { configurable: true, value(this: HTMLDialogElement) {
        this.removeAttribute('open');
    } });
});

test('keeps activation unavailable until the user confirms storage and submits explicitly', async () => {
    post.mockResolvedValueOnce({
        data: { data: { step: 'recovery', setup: 'fixture', expires_in: 600, codes: ['EXAMPLE-ONLY'] } },
        response: { status: 200 },
    }).mockResolvedValueOnce({ response: { status: 409 } });

    render(<MemoryRouter initialEntries={['/account/security/authenticator/setup?step=code']}>
        <AuthenticatorSetupPage language="en" />
    </MemoryRouter>);

    await screen.findByRole('heading', { name: 'Save recovery codes' });
    const activate = screen.getByRole<HTMLButtonElement>('button', { name: 'Turn on 2FA' });
    const acknowledged = screen.getByRole('checkbox', { name: 'I saved my recovery codes somewhere safe.' });
    expect(activate.disabled).toBe(true);
    fireEvent.click(activate);
    expect(post).toHaveBeenCalledTimes(1);

    fireEvent.click(acknowledged);
    expect(activate.disabled).toBe(false);
    expect(post).toHaveBeenCalledTimes(1);
    fireEvent.submit(document.getElementById('authenticator-setup-activate')!);
    expect(post).toHaveBeenLastCalledWith('/api/v1/account/security/authenticator/activate', {
        body: { setup: 'fixture', stored: true }, headers: { 'X-XSRF-TOKEN': 'fixture' },
    });
    await screen.findByRole('alert');
    expect(screen.queryByText('EXAMPLE-ONLY')).toBeNull();
});


test('shows incorrect OTP directly under the input without a general failure banner', async () => {
    post.mockResolvedValueOnce({ data: { data: { step: 'code', setup: 'fixture', expires_in: 600 } }, response: { status: 200 } })
        .mockResolvedValueOnce({ response: { status: 422 } });

    render(<MemoryRouter initialEntries={['/account/security/authenticator/setup?step=code']}>
        <AuthenticatorSetupPage language="en" />
    </MemoryRouter>);

    const field = await screen.findByLabelText('6-digit code');
    fireEvent.change(field, { target: { value: '000000' } });
    fireEvent.submit(field.closest('form')!);

    const error = await screen.findByRole('alert');
    expect(error).toBe(field.parentElement?.nextElementSibling);
    expect(error.classList.contains('text-danger')).toBe(true);
    expect(error.classList.contains('ui-alert')).toBe(false);
    expect(field.getAttribute('aria-invalid')).toBe('true');
    expect(field.getAttribute('aria-describedby')?.split(' ')).toContain(error.id);
});
