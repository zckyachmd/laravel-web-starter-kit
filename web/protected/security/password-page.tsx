import { useState, type FormEvent } from 'react';
import { Link } from 'react-router';
import type { paths } from '../../shared/api/generated/account-v1';
import { Button } from '../../shared/ui/button';
import { PasswordInput } from '../../shared/ui/input';
import { toast } from '../../shared/ui/sonner';
import { AccountNavigation } from '../profile/account-navigation';
import { PasswordIntro } from './password-pilot';
import { securityClient, securityWriteHeaders } from './security-api';

const copy = {
    en: { account: 'Account settings', intro: 'Manage your profile, preferences, and account security.', profile: 'Profile', preferences: 'Preferences', security: 'Security',
        title: 'Change password', description: 'Enter your current password, then choose a new one.', current_password: 'Current password', password: 'New password', password_confirmation: 'Confirm password',
        hint: 'Choose a strong, unique password.', cancel: 'Cancel', save: 'Save', saved: 'Your password has been changed.', validation: 'Check the following fields.', failure: 'Could not change your password. Try again.' },
    id: { account: 'Pengaturan akun', intro: 'Kelola profil, preferensi, dan keamanan akunmu.', profile: 'Profil', preferences: 'Preferensi', security: 'Keamanan',
        title: 'Ganti kata sandi', description: 'Masukkan kata sandi saat ini, lalu pilih kata sandi baru.', current_password: 'Kata sandi saat ini', password: 'Kata sandi baru', password_confirmation: 'Konfirmasi kata sandi',
        hint: 'Gunakan kata sandi yang kuat dan unik.', cancel: 'Batal', save: 'Simpan', saved: 'Kata sandi berhasil diganti.', validation: 'Periksa isian berikut.', failure: 'Kata sandi belum bisa diganti. Coba lagi.' },
};

type PasswordFields = paths['/user/password']['put']['requestBody']['content']['application/json'];
const fields = ['current_password', 'password', 'password_confirmation'] as const;

export function PasswordPage({ language }: { language: 'en' | 'id' }) {
    const t = copy[language];
    const [errors, setErrors] = useState<Record<string, string[]>>({});
    const [feedback, setFeedback] = useState('');
    const [pending, setPending] = useState(false);

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (pending) return;

        const form = event.currentTarget;
        const data = new FormData(form);
        const body: PasswordFields = {
            current_password: String(data.get('current_password') ?? ''),
            password: String(data.get('password') ?? ''),
            password_confirmation: String(data.get('password_confirmation') ?? ''),
        };
        setErrors({});
        setFeedback('');
        setPending(true);
        form.reset();

        try {
            const { response, error } = await securityClient().PUT('/user/password', { body, headers: securityWriteHeaders() });
            if (response.ok) {
                toast.success(t.saved);
            } else if (response.status === 422 && error?.errors) {
                setErrors(error.errors);
                setFeedback(t.validation);
                const first = fields.find((field) => error.errors[field]?.length);
                if (first) form.querySelector<HTMLInputElement>('#security-' + first)?.focus();
            } else {
                if (response.status === 401 || response.status === 419) {
                    window.location.reload();
                    return;
                }
                setFeedback(t.failure);
            }
        } catch {
            setFeedback(t.failure);
        } finally {
            setPending(false);
        }
    }

    return <div className="profile-route">
        <div className="profile-route__account mx-auto grid w-full max-w-[61.75rem] gap-group" data-account-layout>
            <header className="grid justify-items-start gap-field text-start">
                <h1 className="ui-heading ui-heading--display">{t.account}</h1>
                <p className="ui-text ui-text--base ui-text--muted">{t.intro}</p>
            </header>
            <AccountNavigation title={t.account} profile={t.profile} preferences={t.preferences} security={t.security} showSecurity
                active="security" profileUrl="/account/profile" preferencesUrl="/account/preferences" />
            <section className="ds-card grid gap-group">
                <PasswordIntro title={t.title} description={t.description} />
                {feedback && <p className="ui-alert ui-alert--danger" role="alert">{feedback}</p>}
                <form className="auth-form w-full max-w-xl" onSubmit={submit} aria-busy={pending}>
                    {fields.map((field) => {
                        const id = 'security-' + field;
                        const error = errors[field]?.[0];
                        const hints = [field === 'password' ? id + '-hint' : '', error ? id + '-error' : ''].filter(Boolean).join(' ');
                        return <div className="grid gap-field" key={field}>
                            <label className="ui-label" htmlFor={id}>{t[field]}</label>
                            <PasswordInput id={id} name={field} language={language} size="lg" required
                                autoComplete={field === 'current_password' ? 'current-password' : 'new-password'}
                                aria-describedby={hints || undefined} aria-invalid={Boolean(error)} />
                            {field === 'password' && <p id={id + '-hint'} className="ui-text ui-text--sm ui-text--muted">{t.hint}</p>}
                            {error && <p id={id + '-error'} className="ui-text ui-text--sm text-danger">{error}</p>}
                        </div>;
                    })}
                    <div className="account-password-actions">
                        <Link reloadDocument to="/account/security" className="ui-button ui-button--outline ui-button--lg">{t.cancel}</Link>
                        <Button type="submit" className="ui-button--lg" disabled={pending}>{t.save}</Button>
                    </div>
                </form>
            </section>
        </div>
    </div>;
}
