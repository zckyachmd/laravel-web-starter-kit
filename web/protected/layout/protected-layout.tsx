import { useEffect, useRef, useState, type KeyboardEvent as ReactKeyboardEvent, type ReactNode } from 'react';
import { WorkspaceLink } from './workspace-link';
import { Button } from '../../shared/ui/button';
import type { components } from '../../shared/api/generated/account-v1';
import './protected-layout.css';

const copy = {
    en: {
        workspace: 'Workspace', skip: 'Skip to content', navigation: 'Workspace navigation', open: 'Open workspace navigation',
        toggle: 'Toggle sidebar', close: 'Close', version: 'Version', search: 'Search workspace', searchLabel: 'Search navigation', resultsLabel: 'Search results', navigationGroup: 'Navigation', preferencesGroup: 'Preferences', noResults: 'No results.',
        account: 'Account', signedIn: 'Signed in', appearance: 'Toggle appearance', themeFailed: 'Theme could not be saved. Try again.',
        logout: 'Sign out', cancel: 'Cancel', logoutTitle: 'Sign out of this account?', logoutNote: 'You will need to sign in again to return to your account.',
    },
    id: {
        workspace: 'Workspace', skip: 'Lewati ke konten', navigation: 'Navigasi ruang kerja', open: 'Buka navigasi ruang kerja',
        toggle: 'Ciutkan atau perluas sidebar', close: 'Tutup', version: 'Versi', search: 'Cari halaman atau aksi', searchLabel: 'Cari navigasi', resultsLabel: 'Hasil pencarian', navigationGroup: 'Navigasi', preferencesGroup: 'Preferensi', noResults: 'Tidak ada hasil.',
        account: 'Akun', signedIn: 'Sudah masuk', appearance: 'Ubah tampilan', themeFailed: 'Tema belum tersimpan. Coba lagi.',
        logout: 'Keluar', cancel: 'Batal', logoutTitle: 'Keluar dari akun ini?', logoutNote: 'Kamu perlu masuk kembali untuk menggunakan akun ini.',
    },
} as const;

const icons: Record<string, string> = {
    bell: 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4',
    layers: 'm12 3 9 4.5-9 4.5-9-4.5L12 3Zm-9 9 9 4.5 9-4.5m-18 4.5 9 4.5 9-4.5',
    grid: 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
    info: 'M12 11v5m0-8h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    panel: 'M5 5h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2ZM9 5v14',
    menu: 'M4 6h16M4 12h16M4 18h16', close: 'm6 6 12 12M18 6 6 18', chevron: 'm10 6 6 6-6 6', chevronDown: 'm6 9 6 6 6-6',
    users: 'M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M14 3.13a4 4 0 0 1 0 7.75M14 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
    user: 'M20 21a8 8 0 0 0-16 0m12-14a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
    shield: 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Zm-3-11 2 2 4-4',
    sliders: 'M4 21v-7m0-4V3m8 18v-9m0-4V3m8 18v-5m0-4V3M2 14h4m4-6h4m4 8h4',
    sun: 'M12 3v2m0 14v2m9-9h-2M5 12H3m15.36 6.36-1.42-1.42M7.05 7.05 5.64 5.64m12.72 0-1.41 1.41M7.05 16.95l-1.41 1.41M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
    moon: 'M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z',
    logout: 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9',
};

function Icon({ name, className = '' }: { name: string; className?: string }) {
    return <svg className={`ui-icon ${className}`} viewBox="0 0 24 24" width="24" height="24" fill="none"
        stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false">
        {name === 'search' ? <><circle cx="10.5" cy="10.5" r="5.75" /><path d="m15 15 4 4" /></>
            : <path d={icons[name] ?? icons.info} />}
    </svg>;
}

type Link = components['schemas']['ShellLink'];
type Group = { label: string; links: Link[] };
type Bootstrap = components['schemas']['ProfileShell'];
type Props = {
    language: keyof typeof copy; brand?: string; title: string; shellUrl: string; version?: string; revision?: number; pathname?: string; children: ReactNode | ((shell: Bootstrap | null) => ReactNode);
};

function Navigation({ label, groups, pathname }: { label: string; groups: Group[]; pathname: string }) {
    return <nav aria-label={label} className="app-shell-nav">{groups.map((group) => (
        <div className="app-shell-nav__group" key={group.label}>
            <p className="app-shell-nav__heading">{group.label}</p>
            <ul>{group.links.map((link) => <li key={link.url}>
                <WorkspaceLink className="app-shell-nav__link" href={link.url} title={link.label}
                    aria-current={link.url === pathname ? 'page' : undefined}><Icon name={link.icon} /><span>{link.label}</span></WorkspaceLink>
            </li>)}</ul>
        </div>
    ))}</nav>;
}

export function ProtectedLayout({ language, brand, title, shellUrl, version, revision = 0, pathname = window.location.pathname, children }: Props) {
    const label = copy[language];
    const brandName = brand || label.workspace;
    const [collapsed, setCollapsed] = useState(() => { try { return localStorage.getItem('starter-kit:sidebar') === 'collapsed'; } catch { return false; } });
    const [shell, setShell] = useState<Bootstrap | null>(null);
    const [failedAvatar, setFailedAvatar] = useState<string | null>(null);
    const accountMenu = useRef<HTMLDetailsElement>(null);
    const [query, setQuery] = useState('');
    const [themeError, setThemeError] = useState(false);
    const [themePending, setThemePending] = useState(false);
    const [appearance, setAppearance] = useState<'system' | 'light' | 'dark'>(() =>
        document.documentElement.dataset.theme === 'light' || document.documentElement.dataset.theme === 'dark'
            ? document.documentElement.dataset.theme : 'system');
    const drawer = useRef<HTMLDialogElement>(null);
    const command = useRef<HTMLDialogElement>(null);
    const openButton = useRef<HTMLButtonElement>(null);
    const collapseButton = useRef<HTMLButtonElement>(null);
    const dialogReady = typeof HTMLDialogElement !== 'undefined' && typeof HTMLDialogElement.prototype.showModal === 'function';

    useEffect(() => {
        if (!shellUrl) return;
        const controller = new AbortController();
        fetch(shellUrl, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: controller.signal })
            .then((response) => { if (!response.ok) throw new Error('Shell unavailable'); return response.json() as Promise<{ data: Bootstrap }>; })
            .then(({ data }) => {
                if (controller.signal.aborted) return;
                setShell(data);
                setAppearance(data.appearance.value);
                document.documentElement.dataset.theme = data.appearance.value;
                document.documentElement.dataset.accountTheme = '';
                document.documentElement.dataset.accountThemeUrl = data.appearance.url;
                document.cookie = `starter_kit_appearance=${data.appearance.value}; Path=/; Max-Age=31536000; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
            }).catch(() => undefined);
        return () => controller.abort();
    }, [shellUrl, revision]);

    useEffect(() => {
        const navigationDialog = drawer.current;
        const palette = command.current;
        if (!navigationDialog || typeof navigationDialog.showModal !== 'function') return;
        const dialog = navigationDialog;
        const desktop = window.matchMedia('(min-width: 64rem)');
        function closeOnDesktop(event: MediaQueryListEvent) {
            if (event.matches && dialog.open) dialog.close();
        }
        desktop.addEventListener('change', closeOnDesktop);
        const shortcuts = (event: KeyboardEvent) => {
            if ((!event.metaKey && !event.ctrlKey) || event.altKey || event.shiftKey ||
                event.key.toLowerCase() !== 'k' || !palette || dialog.open || !shell ||
                document.getElementById('workspace-sign-out')?.matches('[open]')) return;
            event.preventDefault();
            if (palette.open) palette.close();
            else palette.showModal();
        };
        window.addEventListener('keydown', shortcuts);
        return () => { desktop.removeEventListener('change', closeOnDesktop); window.removeEventListener('keydown', shortcuts); };
    }, [shell]);

    useEffect(() => {
        const update = () => { try { setCollapsed(localStorage.getItem('starter-kit:sidebar') === 'collapsed'); } catch { /* Storage may be unavailable. */ } };
        window.addEventListener('account-sidebar-change', update);
        return () => window.removeEventListener('account-sidebar-change', update);
    }, []);

    useEffect(() => {
        drawer.current?.close();
        command.current?.close();
        if (accountMenu.current) accountMenu.current.open = false;
        setQuery('');
    }, [pathname]);

    const groups = shell?.navigation ?? [];
    const brandContent = <><span className="app-shell-brand__mark"><Icon name="layers" /></span><span className="app-shell-brand__name"><strong>{brandName}</strong></span></>;
    const navigation = <Navigation label={label.navigation} groups={groups} pathname={pathname} />;
    const dark = appearance === 'dark' || (appearance === 'system' && window.matchMedia?.('(prefers-color-scheme: dark)').matches);
    const search = query.trim().toLocaleLowerCase(language);
    const results = (shell?.commands ?? []).filter((link) => search
        ? link.label.toLocaleLowerCase(language).includes(search)
        : link.meta === groups[0]?.label);
    const matchesAppearance = label.appearance.toLocaleLowerCase(language).includes(search);

    function navigateCommand(event: ReactKeyboardEvent<HTMLDialogElement>) {
        if (event.nativeEvent.isComposing || !['ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) return;
        const field = event.currentTarget.querySelector('input');
        const actions = [...event.currentTarget.querySelectorAll<HTMLElement>('.app-shell-command__result')];
        const active = document.activeElement;
        const index = actions.findIndex((action) => action === active);
        if (!actions.length || (active !== field && index < 0)) return;
        if (event.key === 'Enter') {
            if (active === field) { event.preventDefault(); actions[0].click(); }
            return;
        }
        event.preventDefault();
        const next = event.key === 'ArrowDown' ? index + 1 : index < 0 ? actions.length - 1 : index - 1;
        (actions[next] ?? field)?.focus();
    }

    async function toggleAppearance() {
        if (!shell || themePending) return;
        const next = dark ? 'light' : 'dark';
        setThemePending(true); setThemeError(false);
        try {
            const response = await fetch(shell.appearance.url, {
                method: 'PATCH', credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': shell.csrf_token },
                body: JSON.stringify({ appearance: next }),
            });
            if (response.status !== 204) throw new Error('Theme save failed');
            setAppearance(next);
            document.documentElement.dataset.theme = next;
            document.cookie = `starter_kit_appearance=${next}; Path=/; Max-Age=31536000; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
        } catch { setThemeError(true); }
        finally { setThemePending(false); }
    }

    const appearanceControl = <Button variant="ghost" className="app-shell-appearance-toggle" aria-label={label.appearance}
        aria-pressed={dark} disabled={themePending} onClick={toggleAppearance}>
        <Icon name={dark ? 'moon' : 'sun'} /><span className="app-shell-utility__label" aria-hidden="true">{label.appearance}</span>
    </Button>;
    const notifications = language === 'id' ? 'Notifikasi' : 'Notifications';

    return <div className="app-shell protected-layout" data-collapsed={collapsed || undefined}
        data-shell-dialog-ready={dialogReady ? '' : undefined}>
        <a className="app-shell-skip" href="#workspace-content">{label.skip}</a>
        {!!groups.length && <aside className="app-shell-sidebar" id="workspace-sidebar">
            <WorkspaceLink href={shell?.navigation[0]?.links[0]?.url ?? '#workspace-content'} className="app-shell-brand" aria-label={brandName}>{brandContent}</WorkspaceLink>
            <div className="app-shell-sidebar__body">{navigation}</div>
        </aside>}
        <div className="app-shell-panel">
            <header className="app-shell-topbar"><div className="app-shell-topbar__start">
                {!!groups.length && <>
                    <span className="app-shell-collapse-slot"><Button ref={collapseButton} variant="ghost" className="ui-button--icon"
                        aria-label={label.toggle} aria-controls="workspace-sidebar" aria-expanded={!collapsed} onClick={() => { const next = !collapsed; setCollapsed(next); try { localStorage.setItem('starter-kit:sidebar', next ? 'collapsed' : 'expanded'); window.dispatchEvent(new Event('account-sidebar-change')); } catch { /* Storage may be unavailable. */ } }}><Icon name="panel" className="ui-button__icon" /></Button></span>
                    {dialogReady && <Button ref={openButton} variant="ghost" className="ui-button--icon" aria-label={label.open}
                        aria-haspopup="dialog" aria-controls="workspace-navigation" data-shell-open="workspace-navigation" onClick={() => drawer.current?.showModal()}><Icon name="menu" className="ui-button__icon" /></Button>}
                    <WorkspaceLink href={shell?.navigation[0]?.links[0]?.url ?? '#workspace-content'} className="app-shell-mobile-brand" aria-label={brandName}>{brandContent}</WorkspaceLink>
                    <p className="app-shell-topbar__crumb">{label.workspace}</p><Icon name="chevron" className="ui-icon--sm app-shell-topbar__crumb" />
                </>}
                <p className="app-shell-topbar__title">{title}</p>
            </div>
            {shell && <div className="app-shell-topbar__actions">
                <Button variant="secondary" className="app-shell-search-trigger" aria-label={label.search}
                    aria-haspopup="dialog" aria-controls="workspace-command" aria-keyshortcuts="Control+K Meta+K"
                    onClick={() => command.current?.showModal()}>
                    <Icon name="search" className="ui-button__icon" /><span>{label.search}</span>
                    <kbd className="ui-kbd" aria-hidden="true"><span>{/Mac|iPhone|iPad/i.test(navigator.platform) ? '⌘' : 'Ctrl'}</span><span>K</span></kbd>
                </Button>
                <div className="app-shell-topbar__utilities protected-layout__desktop-utilities">
                    <div className="app-shell-utilities">{appearanceControl}</div>
                </div>
                <details className="app-shell-utility app-shell-notification-menu" name="profile-topbar">
                    <summary aria-label={notifications}><Icon name="bell" /></summary>
                    <div className="app-shell-utility__surface">
                        <div className="app-shell-account-menu__identity app-shell-notification-menu__heading"><strong>{notifications}</strong></div>
                        <p className="app-shell-menu-note">{language === 'id' ? 'Belum ada notifikasi.' : 'No notifications yet.'}</p>
                    </div>
                </details>
                <details ref={accountMenu} className="app-shell-utility app-shell-account-menu" name="profile-topbar">
                    <summary aria-label={`${label.account}: ${shell.account.name}`}><span aria-hidden="true" className="ui-avatar ui-avatar--sm">
                        <span>{shell.account.initials}</span>
                        {shell.account.avatar && shell.account.avatar !== failedAvatar && <img src={shell.account.avatar}
                            alt="" onError={() => setFailedAvatar(shell.account.avatar)} />}
                    </span><strong className="app-shell-account-menu__name">{shell.account.name}</strong><Icon name="chevronDown" className="ui-icon--sm" /></summary>
                    <div className="app-shell-utility__surface"><div className="app-shell-account-menu__identity"><strong>{shell.account.name}</strong><small>{label.signedIn}</small></div>
                        {shell.account.links.map((link) => <WorkspaceLink className="app-shell-menu-row" key={link.url} href={link.url} aria-current={link.url === pathname ? 'page' : undefined}><Icon name={link.icon} />{link.label}</WorkspaceLink>)}
                        {shell.account.logout && <button className="app-shell-menu-row app-shell-account-menu__sign-out" type="button" onClick={() => (document.getElementById('workspace-sign-out') as HTMLDialogElement | null)?.showModal()}><Icon name="logout" />{label.logout}</button>}
                    </div>
                </details>
            </div>}
            </header>
            <main className="app-shell-content" id="workspace-content" tabIndex={-1}>{typeof children === 'function' ? children(shell) : children}</main>
            {themeError && <p role="status" className="protected-layout__status">{label.themeFailed}</p>}
            <footer className="app-shell-footer"><p>© {new Date().getFullYear()} {brandName}</p>
                {shell && <div className="app-shell-footer__links"><WorkspaceLink href={shell.navigation.at(-1)?.links[0]?.url}>{shell.navigation.at(-1)?.links[0]?.label}</WorkspaceLink>
                    {version && <span className="app-shell-footer__version"><span className="sr-only">{label.version} {version}</span><span aria-hidden="true">{/^\d/.test(version) ? `v${version}` : version}</span></span>}</div>}
            </footer>
        </div>
        {shell?.account.logout && <dialog id="workspace-sign-out" className="app-shell-dialog app-shell-account-dialog" aria-labelledby="workspace-sign-out-title">
            <h2 id="workspace-sign-out-title">{label.logoutTitle}</h2><p>{label.logoutNote}</p>
            <div className="app-shell-account-dialog__actions"><form method="dialog"><Button autoFocus type="submit" variant="secondary">{label.cancel}</Button></form>
                <form method="post" action={shell.account.logout}><input type="hidden" name="_token" value={shell.csrf_token} /><Button type="submit" variant="primary" className="app-shell-account-menu__sign-out"><Icon name="logout" />{label.logout}</Button></form>
            </div>
        </dialog>}
        {!!groups.length && <dialog ref={drawer} id="workspace-navigation" className="app-shell-dialog app-shell-drawer" aria-label={label.navigation}
            onClose={() => { if (document.activeElement?.id === 'workspace-content') return; if (openButton.current?.getClientRects().length) openButton.current.focus(); else collapseButton.current?.focus(); }}>
            <div className="app-shell-drawer__heading">{brandContent}<form method="dialog"><Button autoFocus type="submit" variant="ghost" className="ui-button--icon" aria-label={label.close}><Icon name="close" /></Button></form></div>
            <div className="app-shell-drawer__body">{navigation}
                {shell && <div className="app-shell-drawer__utilities">{appearanceControl}</div>}
            </div>
        </dialog>}
        {shell && <dialog ref={command} id="workspace-command" closedby="any" className="app-shell-dialog app-shell-command"
            aria-label={label.search} onKeyDown={navigateCommand} onClose={() => setQuery('')}>
            <div className="app-shell-command__header">
                <label className="sr-only" htmlFor="workspace-command-search">{label.searchLabel}</label>
                <div className="ds-search-control app-shell-command__field"><Icon name="search" className="ui-icon--lg" />
                    <input id="workspace-command-search" type="search" maxLength={100} autoComplete="off" autoFocus
                        placeholder={label.search + '…'} aria-controls="workspace-command-results"
                        value={query} onChange={(event) => setQuery(event.target.value)} />
                </div>
                <form method="dialog"><button className="app-shell-command__close" type="submit" aria-label={label.close}><Icon name="close" /></button></form>
            </div>
            <div id="workspace-command-results" className="app-shell-command__body" role="region" aria-label={label.resultsLabel}>
                {!!results.length && <div data-shell-command-group><h3>{label.navigationGroup}</h3>
                    <ul>{results.map((link) => <li key={link.url}>
                        <WorkspaceLink className="app-shell-command__result" href={link.url} onClick={() => command.current?.close()}>
                            <Icon name={link.icon} /><span>{link.label}</span><small aria-hidden="true">{link.meta}</small>
                        </WorkspaceLink>
                    </li>)}</ul>
                </div>}
                {matchesAppearance && <div data-shell-command-group><h3>{label.preferencesGroup}</h3>
                    <ul><li><button type="button" className="app-shell-command__result" aria-pressed={dark} disabled={themePending}
                        onClick={toggleAppearance}><Icon name={dark ? 'moon' : 'sun'} /><span>{label.appearance}</span></button></li></ul>
                </div>}
                {!results.length && !matchesAppearance && <p role="status">{label.noResults}</p>}
            </div>
        </dialog>}
    </div>;
}
