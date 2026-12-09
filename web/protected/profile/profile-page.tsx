import { AvatarPicker } from './avatar-picker';
import { useEffect, useState } from 'react';
import { toast } from '../../shared/ui/sonner';
import { Button } from '../../shared/ui/button';
import { getOwnProfile, type OwnProfile } from './profile-api';
import { AccountNavigation } from './account-navigation';
import { ProfileFacts } from './profile-facts';
import { ProfileEditor } from './profile-editor';
import './profile-page.css';

const labels = {
    id: {
        account: 'Pengaturan akun', heading: 'Profil', description: 'Kelola profil, preferensi, dan keamanan akunmu.',
        preferences: 'Preferensi', security: 'Keamanan', edit: 'Edit profil', photo: 'Kelola foto',
        name: 'Nama lengkap', username: 'Nama pengguna', email: 'Alamat email', missing: 'Belum diatur',
        verified: 'Terverifikasi', unverified: 'Belum terverifikasi', not_required: 'Verifikasi tidak diperlukan',
        loading: 'Memuat profil…', expired: 'Sesi berakhir. Masuk kembali untuk melihat profil.',
        denied: 'Profil tidak tersedia untuk akun ini.', error: 'Profil belum bisa dimuat.',
        saved: 'Profil diperbarui.', retry: 'Coba lagi', signIn: 'Masuk kembali',
    },
    en: {
        account: 'Account settings', heading: 'Profile', description: 'Manage your profile, preferences, and account security.',
        preferences: 'Preferences', security: 'Security', edit: 'Edit profile', photo: 'Manage photo',
        name: 'Full name', username: 'Username', email: 'Email address', missing: 'Not set',
        verified: 'Verified', unverified: 'Not verified', not_required: 'Verification not required',
        loading: 'Loading profile…', expired: 'Your session ended. Sign in to view your profile.',
        denied: 'Profile is unavailable for this account.', error: 'Could not load your profile.',
        saved: 'Profile updated.', retry: 'Try again', signIn: 'Sign in again',
    },
} as const;

type Result = { kind: 'loading' | 'expired' | 'denied' | 'error' } | { kind: 'ready'; profile: OwnProfile };

const tones = { verified: 'success', unverified: 'warning', not_required: 'outline' } as const;

function ProfileAvatar({ name, path }: { name: string; path: string | null }) {
    const [failedPath, setFailedPath] = useState<string | null>(null);
    const initials = name.trim().split(/\s+/).slice(0, 2).map((word) => Array.from(word)[0] ?? '').join('').toUpperCase();
    const src = path?.startsWith('/') && !path.startsWith('//') && !path.includes('\\') && path !== failedPath ? path : null;

    return (
        <span role="img" aria-label={name} className="ui-avatar ui-avatar--lg" data-account-profile-photo>
            <span aria-hidden="true">{initials}</span>
            {src && <img src={src} alt="" aria-hidden="true" onError={() => setFailedPath(src)} />}
        </span>
    );
}

export function ProfilePage({ language, editing: routeEditing, photoOpen, onEditingChange, onPhotoOpenChange, onProfileChanged }: {
    language: 'id' | 'en'; editing?: boolean; photoOpen?: boolean;
    onEditingChange?: (editing: boolean) => void; onPhotoOpenChange?: (open: boolean) => void;
    onProfileChanged?: () => void;
}) {
    const copy = labels[language];
    const [result, setResult] = useState<Result>({ kind: 'loading' });
    const [attempt, setAttempt] = useState(0);
    const [editing, setEditing] = useState(false);

    useEffect(() => {
        const request = new AbortController();
        void getOwnProfile(request.signal).then(({ data, response }) => {
            if (request.signal.aborted) return;
            if (data?.data) setResult({ kind: 'ready', profile: data.data });
            else if (response.status === 401) setResult({ kind: 'expired' });
            else if (response.status === 403 || response.status === 404) setResult({ kind: 'denied' });
            else setResult({ kind: 'error' });
        }).catch(() => {
            if (!request.signal.aborted) setResult({ kind: 'error' });
        });

        return () => request.abort();
    }, [attempt]);

    function changeEditing(value: boolean) {
        setEditing(value);
        onEditingChange?.(value);
    }

    if ((routeEditing ?? editing) && result.kind === 'ready' && result.profile.can_edit_profile) {
        return <ProfileEditor profile={result.profile} language={language}
            onCancel={() => changeEditing(false)}
            onSaved={(saved) => {
                if (saved.verification_url?.startsWith('/') && !saved.verification_url.startsWith('//') && !saved.verification_url.includes('\\')) {
                    window.location.assign(saved.verification_url);
                    return;
                }
                changeEditing(false);
                toast.success(copy.saved);
                onProfileChanged?.();
                if (saved.email !== result.profile.email) {
                    setResult({ kind: 'loading' });
                    setAttempt((value) => value + 1);
                } else {
                    setResult({ kind: 'ready', profile: { ...result.profile, name: saved.name, username: saved.username } });
                }
            }} />;
    }

    return (
        <div className="profile-route" aria-labelledby="profile-title">
            <div className="profile-route__account mx-auto grid w-full max-w-[61.75rem] gap-group" data-account-layout>
                <header className="grid justify-items-start gap-field text-start">
                    <h1 className="ui-heading ui-heading--display" id="profile-title">{copy.account}</h1>
                    <p className="ui-text ui-text--base ui-text--muted">{copy.description}</p>
                </header>
                <AccountNavigation title={copy.account} profile={copy.heading} preferences={copy.preferences}
                    security={copy.security} showSecurity={result.kind === 'ready' && result.profile.has_security_page} />
                <section className="ds-card profile-route__card"
                    aria-label={copy.heading} data-account-profile>
                {result.kind === 'ready' ? (
                    <>
                        <div className="profile-route__summary flex flex-wrap items-start justify-between gap-group">
                            <div className="flex min-w-0 items-center gap-group">
                                <ProfileAvatar name={result.profile.name} path={result.profile.avatar_url} />
                                <div className="grid min-w-0 gap-field wrap-anywhere">
                                    <h2 className="ui-heading ui-heading--subsection">{result.profile.name}</h2>
                                    {result.profile.username && <p className="ui-text ui-text--sm ui-text--muted">@{result.profile.username}</p>}
                                </div>
                            </div>
                            <div className="flex flex-wrap items-center gap-action" data-account-profile-actions>
                                {result.profile.can_edit_profile && (
                                    <Button variant="primary" className="ui-button--lg" onClick={() => changeEditing(true)}>{copy.edit}</Button>
                                )}
                                <AvatarPicker language={language} isOpen={photoOpen} onOpenChange={onPhotoOpenChange} name={result.profile.name} avatar={result.profile.avatar_url}
                                    onChanged={(avatar_url) => {
                                        setResult((current) => current.kind === 'ready'
                                            ? { ...current, profile: { ...current.profile, avatar_url } }
                                            : current);
                                        onProfileChanged?.();
                                    }} />
                            </div>
                        </div>
                        <ProfileFacts copy={{
                            nameLabel: copy.name, name: result.profile.name,
                            usernameLabel: copy.username, username: result.profile.username ?? copy.missing,
                            emailLabel: copy.email, email: result.profile.email,
                            verificationLabel: copy[result.profile.email_verification],
                            verificationTone: tones[result.profile.email_verification],
                        }} />
                    </>
                ) : (
                    <>
                        <p role="status">{copy[result.kind]}</p>
                        {result.kind === 'expired' && <a href="/login">{copy.signIn}</a>}
                        {result.kind === 'error' && (
                            <Button variant="outline" onClick={() => {
                                setResult({ kind: 'loading' });
                                setAttempt((value) => value + 1);
                            }}>{copy.retry}</Button>
                        )}
                    </>
                )}
                </section>
            </div>
        </div>
    );
}
