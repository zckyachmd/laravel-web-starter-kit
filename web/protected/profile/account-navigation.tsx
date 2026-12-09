import type { ReactNode } from 'react';
import { WorkspaceLink } from '../layout/workspace-link';

function Icon({ children }: { children: ReactNode }) {
    return <svg className="ui-icon ui-icon--sm" viewBox="0 0 24 24" aria-hidden="true" focusable="false">{children}</svg>;
}

export function AccountNavigation({ title, profile, preferences, security, showSecurity, active = 'profile', profileUrl = '/account/profile', preferencesUrl = '/account/preferences' }: {
    title: string; profile: string; preferences: string; security: string; showSecurity: boolean;
    active?: 'profile' | 'preferences' | 'security'; profileUrl?: string; preferencesUrl?: string;
}) {
    return (
        <nav aria-label={title} className="account-section-nav" data-account-tabs>
            <WorkspaceLink href={profileUrl} aria-current={active === 'profile' ? 'page' : undefined}>
                <Icon><circle cx="12" cy="8" r="3" /><path d="M5 21v-2a7 7 0 0 1 14 0v2" /></Icon>{profile}
            </WorkspaceLink>
            <WorkspaceLink href={preferencesUrl} aria-current={active === 'preferences' ? 'page' : undefined}>
                <Icon><path d="M4 7h5m4 0h7M4 17h9m4 0h3M9 4v6m4 4v6" /></Icon>{preferences}
            </WorkspaceLink>
            {showSecurity && <WorkspaceLink href="/account/security" aria-current={active === 'security' ? 'page' : undefined}>
                <Icon><path d="M12 3 5 6v5c0 4 3 8 7 10 4-2 7-6 7-10V6zM9 12l2 2 4-4" /></Icon>{security}
            </WorkspaceLink>}
        </nav>
    );
}
