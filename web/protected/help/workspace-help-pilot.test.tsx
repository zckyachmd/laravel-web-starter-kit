import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, expect, test, vi } from 'vitest';
import { mountWorkspaceHelpPilot, WorkspaceHelpPilot } from './workspace-help-pilot';

afterEach(cleanup);

test('renders help copy and shortcut instructions without grabbing focus', () => {
    const onReady = vi.fn();
    const instruction = 'Tekan Ctrl+K atau Command+K untuk membuka pencarian, lalu Escape untuk menutup.';
    render(<WorkspaceHelpPilot onReady={onReady} copy={{
        heading: 'Bantuan', cardHeading: 'Temukan halaman', description: instruction,
    }} />);
    expect(screen.getByRole('heading', { level: 1, name: 'Bantuan' })).toBeTruthy();
    expect(screen.getByRole('heading', { level: 2, name: 'Temukan halaman' })).toBeTruthy();
    expect(screen.getByText(instruction)).toBeTruthy();
    expect(document.activeElement).toBe(document.body);
    expect(onReady).toHaveBeenCalledTimes(1);
});

test('leaves the Blade help available if translation data is absent', () => {
    const wrapper = document.createElement('div');
    wrapper.innerHTML = '<div id="workspace-help-fallback">Bantuan dari server</div><div hidden></div>';
    const root = wrapper.lastElementChild as HTMLElement;
    mountWorkspaceHelpPilot(root);
    expect(wrapper.firstElementChild?.textContent).toBe('Bantuan dari server');
    expect(root.hidden).toBe(true);
});
