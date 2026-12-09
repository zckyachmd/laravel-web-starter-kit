import { lazy, Suspense, useEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { createBrowserRouter, matchPath, Outlet, RouterProvider, useLocation, useMatches, useNavigate, useOutletContext, useParams } from 'react-router';
import { DashboardPage } from './protected/dashboard/dashboard-page';
import { WorkspaceHelpPage } from './protected/help/workspace-help-page';
import { createUsersRoutes } from './protected/users/users-routes';
import { ProtectedLayout } from './protected/layout/protected-layout';
import { WorkspacePaths } from './protected/layout/workspace-link';
import { WorkspaceRouteError } from './protected/layout/workspace-route-error';
import { ReactToaster } from './shared/ui/sonner';

const ProfilePage = lazy(() => import('./protected/profile/profile-page').then(({ ProfilePage }) => ({ default: ProfilePage })));
const PreferencesPage = lazy(() => import('./protected/preferences/preferences-page').then(({ PreferencesPage }) => ({ default: PreferencesPage })));

const SessionsPage = lazy(() => import('./protected/security/sessions-page').then(({ SessionsPage }) => ({ default: SessionsPage })));
const PasswordPage = lazy(() => import('./protected/security/password-page').then(({ PasswordPage }) => ({ default: PasswordPage })));

const SecurityOverviewPage = lazy(() => import('./protected/security/security-overview-page').then(({ SecurityOverviewPage }) => ({ default: SecurityOverviewPage })));

const FactorConfirmationPage = lazy(() => import('./protected/security/factor-confirmation-page').then(({ FactorConfirmationPage }) => ({ default: FactorConfirmationPage })));

const RecoveryPage = lazy(() => import('./protected/security/recovery-page').then(({ RecoveryPage }) => ({ default: RecoveryPage })));

const AuthenticatorSetupPage = lazy(() => import('./protected/security/authenticator-setup-page').then(({ AuthenticatorSetupPage }) => ({ default: AuthenticatorSetupPage })));

const PasskeySetupPage = lazy(() => import('./protected/security/passkey-setup-page').then(({ PasskeySetupPage }) => ({ default: PasskeySetupPage })));

const root = document.getElementById('workspace-app');

if (root) {
    const language = document.documentElement.lang === 'id' ? 'id' : 'en';
    const { brand, shellUrl, version } = root.dataset;
    const accountTitle = language === 'id' ? 'Pengaturan akun' : 'Account settings';
    const loading = language === 'id' ? 'Memuat halaman…' : 'Loading page…';
    const profilePath = '/account/profile';
    const editPath = '/account/profile/edit';
    const photoPath = '/account/profile/photo/edit';
    const preferencesPath = '/account/preferences';
    const preferencesPilot = root.hasAttribute('data-preferences-pilot');
    const profilePilot = root.hasAttribute('data-profile-pilot');

    type WorkspaceContext = { showSecurity: boolean; timeZone?: string; csrfToken?: string; refreshShell: () => void; setComparisonEditing: (editing: boolean) => void };

    function AccountProfile() {
        const { pathname } = useLocation();
        const navigate = useNavigate();
        const { refreshShell } = useOutletContext<WorkspaceContext>();

        return <ProfilePage language={language} editing={pathname === editPath} photoOpen={pathname === photoPath}
            onEditingChange={(editing) => void navigate(editing ? editPath : profilePath)}
            onPhotoOpenChange={(open) => void navigate(open ? photoPath : profilePath, { replace: !open })}
            onProfileChanged={refreshShell} />;
    }

    function ProfileComparison() {
        const { refreshShell, setComparisonEditing } = useOutletContext<WorkspaceContext>();
        return <ProfilePage language={language} onEditingChange={setComparisonEditing} onProfileChanged={refreshShell} />;
    }

    function AccountPreferences() {
        const { showSecurity } = useOutletContext<WorkspaceContext>();
        return <PreferencesPage language={language} showSecurity={showSecurity} />;
    }

    function AccountSecurityOverview() {
        const { csrfToken, timeZone } = useOutletContext<WorkspaceContext>();
        return <SecurityOverviewPage language={language} csrfToken={csrfToken} timeZone={timeZone} notice={root?.dataset.securityNotice} />;
    }

    function AccountFactorConfirmation() {
        const { passkeyId } = useParams();
        const { csrfToken, timeZone } = useOutletContext<WorkspaceContext>();
        return <>
            <SecurityOverviewPage language={language} csrfToken={csrfToken} timeZone={timeZone} />
            <FactorConfirmationPage key={passkeyId ?? 'authenticator'} language={language} csrfToken={csrfToken}
                factor={passkeyId ? 'passkey' : 'authenticator'} passkeyId={passkeyId} />
        </>;
    }

    function AccountRecovery() {
        const { pathname } = useLocation();
        const { csrfToken, timeZone } = useOutletContext<WorkspaceContext>();
        return <>
            <SecurityOverviewPage language={language} csrfToken={csrfToken} timeZone={timeZone} />
            <RecoveryPage key={pathname} language={language} replacing={pathname.endsWith('/replace')} />
        </>;
    }

    function AccountAuthenticatorSetup() {
        const { csrfToken, timeZone } = useOutletContext<WorkspaceContext>();
        return <>
            <SecurityOverviewPage language={language} csrfToken={csrfToken} timeZone={timeZone} />
            <AuthenticatorSetupPage language={language} />
        </>;
    }

    function AccountPasskeySetup() {
        const { csrfToken, timeZone } = useOutletContext<WorkspaceContext>();
        return <>
            <SecurityOverviewPage language={language} csrfToken={csrfToken} timeZone={timeZone} />
            <PasskeySetupPage language={language} optionsUrl={root?.dataset.passkeyOptionsUrl ?? ''}
                storeUrl={root?.dataset.passkeyStoreUrl ?? ''} originAllowed={root?.dataset.passkeyOriginAllowed === 'true'} />
        </>;
    }

    const sessionsTitle = language === 'id' ? 'Sesi perangkat' : 'Device sessions';
    const routes = profilePilot ? [
        { path: profilePath + '/react', Component: ProfileComparison },
    ] : preferencesPilot ? [
        { path: preferencesPath + '/react', Component: AccountPreferences },
    ] : [
        ...(root.hasAttribute('data-security-passkey-setup') ? [
            { path: '/account/security/passkeys/new', Component: AccountPasskeySetup },
        ] : []),
        ...(root.hasAttribute('data-security-authenticator-setup') ? [
            { path: '/account/security/authenticator/setup', Component: AccountAuthenticatorSetup },
        ] : []),
        ...(root.hasAttribute('data-security-recovery') ? [
            { path: '/account/security/recovery-codes', Component: AccountRecovery },
            { path: '/account/security/recovery-codes/replace', Component: AccountRecovery },
        ] : []),
        ...(root.hasAttribute('data-security-factor-confirmation') ? [
            { path: '/account/security/authenticator/disable', Component: AccountFactorConfirmation },
            { path: '/account/security/passkeys/:passkeyId/remove', Component: AccountFactorConfirmation },
        ] : []),
        ...(root.hasAttribute('data-security-overview') ? [{ path: '/account/security', Component: AccountSecurityOverview }] : []),
        ...(root.hasAttribute('data-security-sessions') ? [
            { path: '/account/security/sessions', element: <SessionsPage language={language} />, handle: sessionsTitle },
            { path: '/account/security/sessions/confirm', element: <SessionsPage language={language} />, handle: sessionsTitle },
        ] : []),
        ...(root.hasAttribute('data-security-password') ? [
            { path: '/account/password', element: <PasswordPage language={language} /> },
        ] : []),
        { path: '/dashboard', element: <DashboardPage locale={language} />, handle: 'Dashboard' },
        { path: '/dashboard/help', element: <WorkspaceHelpPage locale={language} />, handle: language === 'id' ? 'Bantuan' : 'Help' },
        ...createUsersRoutes({ locale: language }),
        { path: profilePath, Component: AccountProfile },
        { path: editPath, Component: AccountProfile },
        { path: photoPath, Component: AccountProfile },
        { path: preferencesPath, Component: AccountPreferences },
    ];

    function Workspace() {
        const { pathname } = useLocation();
        const previousPath = useRef(pathname);
        const [revision, setRevision] = useState(0);
        const [comparisonEditing, setComparisonEditing] = useState(false);
        const routeTitle = useMatches().at(-1)?.handle;
        const title = typeof routeTitle === 'string' ? routeTitle : (pathname === editPath || comparisonEditing) ? language === 'id' ? 'Edit profil' : 'Edit profile' : accountTitle;

        useEffect(() => {
            document.getElementById('workspace-boot')?.remove();
            if (!preferencesPilot && !profilePilot) document.title = brand ? title + ' · ' + brand : title;
            if (pathname !== previousPath.current) {
                const content = document.getElementById('workspace-content');
                if (!content?.contains(document.activeElement)) content?.focus();
                window.scrollTo(0, 0);
                previousPath.current = pathname;
            }
        }, [pathname, title]);

        const toaster = <ReactToaster label={language === 'id' ? 'Notifikasi' : 'Notifications'}
            closeLabel={preferencesPilot ? (language === 'id' ? 'Tutup' : 'Close')
                : (language === 'id' ? 'Tutup notifikasi' : 'Close notification')} />;

        return <WorkspacePaths.Provider value={(url) => routes.some(({ path }) => path !== undefined && matchPath(path, url))}>
            <ProtectedLayout language={language} title={title} brand={brand} shellUrl={shellUrl ?? ''}
                version={version} revision={revision} pathname={pathname}>
                {(shell) => <>
                    <Suspense fallback={<p role="status">{loading}</p>}><Outlet context={{
                        timeZone: shell?.timezone,
                        csrfToken: shell?.csrf_token,
                        showSecurity: shell?.account.links.some((link) => link.url === '/account/security') ?? false,
                        setComparisonEditing,
                        refreshShell: () => setRevision((value) => value + 1),
                    } satisfies WorkspaceContext} /></Suspense>
                    {/* Keep the comparison page's original grid spacing. */}
                    {preferencesPilot && toaster}
                </>}
            </ProtectedLayout>
            {!preferencesPilot && !profilePilot && toaster}
        </WorkspacePaths.Provider>;
    }

    createRoot(root).render(<RouterProvider router={createBrowserRouter([{
        Component: Workspace,
        errorElement: <WorkspaceRouteError locale={language} standalone />,
        children: routes.map((route) => ({ ...route, errorElement: <WorkspaceRouteError locale={language} /> })),
    }])} />);
}
