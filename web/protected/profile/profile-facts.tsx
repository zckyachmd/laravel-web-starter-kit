import createClient from 'openapi-fetch';
import { useLayoutEffect } from 'react';
import { mountPilotContent } from '../../shared/pilot-content';
import type { paths } from '../../shared/api/generated/account-v1';
import { Badge } from '../../shared/ui/badge';

type VerificationTone = 'success' | 'warning' | 'outline';
type ProfileFactsCopy = {
    nameLabel: string;
    name: string;
    usernameLabel: string;
    username: string;
    emailLabel: string;
    email: string;
    verificationLabel: string;
    verificationTone: VerificationTone;
};

export function ProfileFacts({ copy, onReady }: { copy: ProfileFactsCopy; onReady: () => void }) {
    useLayoutEffect(onReady, [onReady]);

    return (
        <dl className="grid gap-group border-t border-border pt-group sm:grid-cols-2">
            <div className="grid min-w-0 gap-field wrap-anywhere">
                <dt className="text-sm text-muted-foreground">{copy.nameLabel}</dt>
                <dd className="font-medium">{copy.name}</dd>
            </div>
            <div className="grid min-w-0 gap-field wrap-anywhere">
                <dt className="text-sm text-muted-foreground">{copy.usernameLabel}</dt>
                <dd className="font-medium">{copy.username}</dd>
            </div>
            <div className="grid min-w-0 gap-field wrap-anywhere sm:col-span-2">
                <dt className="text-sm text-muted-foreground">{copy.emailLabel}</dt>
                <dd className="flex flex-wrap items-center gap-field">
                    <span className="min-w-0 font-medium wrap-anywhere">{copy.email}</span>
                    <Badge variant={copy.verificationTone}>{copy.verificationLabel}</Badge>
                </dd>
            </div>
        </dl>
    );
}

export async function mountProfileFacts(element: HTMLElement) {
    const { nameLabel, usernameLabel, usernameEmpty, emailLabel, verifiedLabel, unverifiedLabel, notRequiredLabel } = element.dataset;
    if (!nameLabel || !usernameLabel || !usernameEmpty || !emailLabel || !verifiedLabel || !unverifiedLabel || !notRequiredLabel) return;

    const client = createClient<paths>({
        baseUrl: window.location.origin,
        credentials: 'same-origin',
        cache: 'no-store',
        redirect: 'error',
        headers: { Accept: 'application/json' },
    });

    const { data } = await client.GET('/api/v1/account/profile');
    if (!data?.data || !element.isConnected) return;

    const profile = data.data;
    const states = {
        verified: [verifiedLabel, 'success'],
        unverified: [unverifiedLabel, 'warning'],
        not_required: [notRequiredLabel, 'outline'],
    } as const;
    const state = states[profile.email_verification];
    if (!state) return;

    mountPilotContent(element, 'profile-facts-fallback', (onReady) => (
        <ProfileFacts copy={{
            nameLabel, name: profile.name,
            usernameLabel, username: profile.username ?? usernameEmpty,
            emailLabel, email: profile.email,
            verificationLabel: state[0], verificationTone: state[1],
        }} onReady={onReady} />
    ));
}
