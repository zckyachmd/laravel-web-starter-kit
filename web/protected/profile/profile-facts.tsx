import { useLayoutEffect } from 'react';
import { mountPilotContent } from '../../shared/pilot-content';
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

export function mountProfileFacts(element: HTMLElement) {
    const { nameLabel, name, usernameLabel, username, emailLabel, email, verificationLabel, verificationTone } = element.dataset;
    if (!nameLabel || name === undefined || !usernameLabel || username === undefined
        || !emailLabel || email === undefined || !verificationLabel
        || (verificationTone !== 'success' && verificationTone !== 'warning' && verificationTone !== 'outline')) return;

    mountPilotContent(element, 'profile-facts-fallback', (onReady) => (
        <ProfileFacts copy={{ nameLabel, name, usernameLabel, username, emailLabel, email, verificationLabel, verificationTone }}
            onReady={onReady} />
    ));
}
