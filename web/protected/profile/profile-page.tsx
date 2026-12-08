import { useEffect, useState } from 'react';
import { Button } from '../../shared/ui/button';
import { getOwnProfile, type OwnProfile } from './profile-api';
import { ProfileFacts } from './profile-facts';
import './profile-page.css';

const labels = {
    id: {
        account: 'Akun', heading: 'Profil', description: 'Lihat informasi akun dan status verifikasi emailmu.',
        name: 'Nama', username: 'Nama pengguna', email: 'Email', missing: 'Belum diatur',
        verified: 'Terverifikasi', unverified: 'Belum terverifikasi', not_required: 'Verifikasi tidak diperlukan',
        loading: 'Memuat profil…', expired: 'Sesi berakhir. Masuk kembali untuk melihat profil.',
        denied: 'Profil tidak tersedia untuk akun ini.', error: 'Profil belum bisa dimuat.',
        retry: 'Coba lagi', signIn: 'Masuk kembali', manage: 'Kelola profil', dashboard: 'Dasbor',
    },
    en: {
        account: 'Account', heading: 'Profile', description: 'View your account information and email verification status.',
        name: 'Name', username: 'Username', email: 'Email', missing: 'Not set',
        verified: 'Verified', unverified: 'Not verified', not_required: 'Verification not required',
        loading: 'Loading profile…', expired: 'Your session ended. Sign in to view your profile.',
        denied: 'Profile is unavailable for this account.', error: 'Could not load your profile.',
        retry: 'Try again', signIn: 'Sign in again', manage: 'Manage profile', dashboard: 'Dashboard',
    },
} as const;

type Result = { kind: 'loading' | 'expired' | 'denied' | 'error' } | { kind: 'ready'; profile: OwnProfile };

const tones = { verified: 'success', unverified: 'warning', not_required: 'outline' } as const;

export function ProfilePage({ language }: { language: 'id' | 'en' }) {
    const copy = labels[language];
    const [result, setResult] = useState<Result>({ kind: 'loading' });
    const [attempt, setAttempt] = useState(0);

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

    return (
        <main className="profile-route" aria-labelledby="profile-title">
            <nav className="profile-route__nav" aria-label={copy.account}>
                <a href="/dashboard">{copy.dashboard}</a>
                <span aria-current="page">{copy.heading}</span>
            </nav>
            <header>
                <h1 id="profile-title">{copy.heading}</h1>
                <p>{copy.description}</p>
            </header>
            <section className="profile-route__card" aria-label={copy.heading}>
                {result.kind === 'ready' ? (
                    <>
                        <h2>{result.profile.name}</h2>
                        <ProfileFacts copy={{
                            nameLabel: copy.name, name: result.profile.name,
                            usernameLabel: copy.username, username: result.profile.username ?? copy.missing,
                            emailLabel: copy.email, email: result.profile.email,
                            verificationLabel: copy[result.profile.email_verification],
                            verificationTone: tones[result.profile.email_verification],
                        }} />
                        <a className="ui-button ui-button--outline profile-route__action" href="/account/profile">{copy.manage}</a>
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
        </main>
    );
}
