import { createRoot } from 'react-dom/client';
import { RouterProvider } from 'react-router';
import { createUsersRouter } from './router';
import { ReactToaster } from './shared/ui/sonner';

const profile = document.getElementById('profile-facts-pilot');

if (profile) {
    void import('./protected/profile/profile-facts')
        .then(({ mountProfileFacts }) => mountProfileFacts(profile))
        .catch(() => { /* Keep the server-rendered profile facts visible. */ });
}

const profileEditFields = document.querySelectorAll<HTMLElement>('[data-profile-edit-field]');

if (profileEditFields.length) {
    void import('./protected/profile/profile-edit-fields')
        .then(({ mountProfileEditField }) => profileEditFields.forEach(mountProfileEditField))
        .catch(() => { /* Keep the native edit fields if the React module cannot load. */ });
}

const root = document.getElementById('users-pilot');

if (root) {
    const locale = document.documentElement.lang === 'id' ? 'id' : 'en';
    const router = createUsersRouter({
        locale,
        timeZone: root.dataset.timeZone || 'UTC',
        apiBaseUrl: root.dataset.apiBaseUrl || undefined,
    });

    createRoot(root).render(
        <>
            <RouterProvider router={router} />
            <ReactToaster label={locale === 'id' ? 'Notifikasi' : 'Notifications'}
                closeLabel={locale === 'id' ? 'Tutup notifikasi' : 'Close notification'} />
        </>,
    );
}

const dashboard = document.getElementById('dashboard-pilot');

if (dashboard) {
    void import('./protected/dashboard/dashboard-pilot')
        .then(({ mountDashboardPilot }) => mountDashboardPilot(dashboard))
        .catch(() => { /* The rendered Blade dashboard remains available. */ });
}

const workspaceHelp = document.getElementById('workspace-help-pilot');

if (workspaceHelp) {
    void import('./protected/help/workspace-help-pilot')
        .then(({ mountWorkspaceHelpPilot }) => mountWorkspaceHelpPilot(workspaceHelp))
        .catch(() => { /* Keep the server-rendered help visible. */ });
}

const authIntro = document.querySelectorAll<HTMLElement>('[data-auth-intro]');

if (authIntro.length) {
    void import('./shared/auth/intro')
        .then(({ hydrateAuthIntro }) => authIntro.forEach(hydrateAuthIntro))
        .catch(() => { /* Server-rendered copy remains readable if the module cannot load. */ });
}

const authFields = document.querySelectorAll<HTMLElement>('[data-auth-text-field]');

if (authFields.length) {
    void import('./shared/auth/text-field')
        .then(({ mountAuthTextField }) => authFields.forEach(mountAuthTextField))
        .catch(() => { /* The native identity inputs remain available. */ });
}

const authSubmit = document.querySelector<HTMLElement>('[data-auth-submit]');

if (authSubmit) {
    void import('./shared/auth/submit')
        .then(({ mountAuthSubmit }) => mountAuthSubmit(authSubmit))
        .catch(() => { /* Keep the native submit button. */ });
}
