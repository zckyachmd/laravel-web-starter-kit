import createClient from 'openapi-fetch';
import { useEffect, useId, useRef, useState, type FormEvent } from 'react';
import { Button } from '../../shared/ui/button';
import { PasswordInput } from '../../shared/ui/input';
import type { operations, paths } from '../../shared/api/generated/account-v1';
import type { OwnProfile } from './profile-api';
import { TextProfileField } from './profile-edit-fields';

type Mutation = operations['updateOwnProfile'];
type SavedProfile = Mutation['responses'][200]['content']['application/json']['data'];
type Errors = Mutation['responses'][422]['content']['application/json']['errors'];

const labels = {
    en: {
        name: 'Full name', username: 'Username', email: 'Email address', password: 'Current password',
        usernameHint: '3–32 characters: letters, numbers, dots, _ or -. Start with a letter or number.',
        passwordHint: 'Required to confirm these changes.',
        edit: 'Edit profile', back: 'Back to profile', details: 'Update your name and sign-in identity.',
        nameGroup: 'Personal information', nameHint: 'Use the name shown on your account.',
        identity: 'Sign-in details', identityHint: 'Use either one to sign in.', emailHint: 'You can also sign in with this email address.', emailVerificationHint: 'If email verification is on, you’ll need to verify the new address.',
        confirmIdentity: 'Confirm identity',
        cancel: 'Cancel edit', save: 'Save profile', saving: 'Saving profile…', saved: 'Profile updated.',
        expired: 'Your session has expired. Sign in again before retrying.',
        refresh: 'Reload the page to refresh your session before retrying.',
        forbidden: 'This account cannot update the profile right now.',
        unavailable: 'Profile editing is unavailable right now.',
        limited: 'Too many attempts. Wait a minute before trying again.',
        conflict: 'Use the standard profile form to continue.',
        standard: 'Open the standard profile form',
        emailEdit: 'Review the email address and edit it directly before saving.',
        failed: 'Could not save your profile. Check your profile before trying again.',
    },
    id: {
        name: 'Nama lengkap', username: 'Nama pengguna', email: 'Alamat email', password: 'Kata sandi saat ini',
        usernameHint: '3–32 karakter: huruf, angka, titik, _ atau -. Awali dengan huruf atau angka.',
        passwordHint: 'Diperlukan untuk mengonfirmasi perubahan.',
        edit: 'Edit profil', back: 'Kembali ke profil', details: 'Perbarui nama dan informasi masuk.',
        nameGroup: 'Profil', nameHint: 'Nama tampil di workspace.',
        identity: 'Informasi masuk', identityHint: 'Pakai salah satu untuk masuk.', emailHint: 'Alamat ini juga bisa dipakai untuk masuk.', emailVerificationHint: 'Jika verifikasi email aktif, alamat baru perlu diverifikasi.',
        confirmIdentity: 'Konfirmasi identitas',
        cancel: 'Batal edit', save: 'Simpan profil', saving: 'Menyimpan profil…', saved: 'Profil diperbarui.',
        expired: 'Sesi berakhir. Masuk kembali sebelum mencoba lagi.',
        refresh: 'Muat ulang halaman untuk memperbarui sesi sebelum mencoba lagi.',
        forbidden: 'Akun ini belum bisa memperbarui profil saat ini.',
        unavailable: 'Edit profil sedang tidak tersedia.',
        limited: 'Terlalu banyak percobaan. Tunggu satu menit sebelum mencoba lagi.',
        conflict: 'Gunakan formulir profil standar untuk melanjutkan.',
        standard: 'Buka formulir profil standar',
        emailEdit: 'Periksa dan edit alamat email secara langsung sebelum menyimpan.',
        failed: 'Profil gagal disimpan. Periksa profil sebelum mencoba lagi.',
    },
} as const;

const failureMessages = {
    401: 'expired', 403: 'forbidden', 404: 'unavailable', 405: 'unavailable',
    409: 'conflict', 419: 'refresh', 429: 'limited',
} as const satisfies Partial<Record<keyof Mutation['responses'], keyof typeof labels.en>>;

type Failure = typeof failureMessages[keyof typeof failureMessages] | 'failed';
type Feedback = { kind: 'saving' | 'saved' } | { kind: 'error'; message?: Failure; errors?: Errors };

type ProfileEditorProps = {
    profile: Pick<OwnProfile, 'name' | 'username' | 'email' | 'email_verification'>;
    language: keyof typeof labels;
    onCancel: () => void;
    onSaved: (profile: SavedProfile) => void;
};

export function ProfileEditor({ profile, language, onCancel, onSaved }: ProfileEditorProps) {
    const copy = labels[language];
    const passwordId = useId();
    const formRef = useRef<HTMLFormElement>(null);
    const submitting = useRef(false);
    const [feedback, setFeedback] = useState<Feedback>();
    const [email, setEmail] = useState(profile.email);
    const [emailNeedsReview, setEmailNeedsReview] = useState(false);
    const errors = feedback?.kind === 'error' ? feedback.errors : undefined;
    const saving = feedback?.kind === 'saving';
    const emailError = errors?.email?.[0];
    const passwordError = errors?.current_password?.[0];

    useEffect(() => {
        if (feedback?.kind !== 'error') return;
        const form = formRef.current;
        (form?.querySelector<HTMLElement>('input[aria-invalid="true"]')
            ?? form?.querySelector<HTMLElement>('[data-profile-edit-error]'))?.focus();
    }, [feedback]);

    async function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (submitting.current) return;

        const form = event.currentTarget;
        const fields = new FormData(form);
        if (fields.get('email') !== email) {
            setEmailNeedsReview(true);
            setFeedback({ kind: 'error', errors: { email: [copy.emailEdit] } });
            return;
        }
        const password = form.elements.namedItem('current_password') as HTMLInputElement;
        const body = {
            name: String(fields.get('name') ?? ''),
            username: String(fields.get('username') ?? ''),
            ...(email.trim().toLowerCase() === profile.email.trim().toLowerCase() ? {} : { email }),
            current_password: password.value,
        };
        password.value = '';
        submitting.current = true;
        setFeedback({ kind: 'saving' });

        let saved: SavedProfile | undefined;
        try {
            const csrf = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1];
            if (!csrf) {
                setFeedback({ kind: 'error', message: 'refresh' });
                return;
            }
            const { data, error, response } = await createClient<paths>({
                baseUrl: window.location.origin,
                credentials: 'same-origin',
                cache: 'no-store',
                redirect: 'error',
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf) },
            }).PATCH('/api/v1/account/profile', { body });

            if (data?.data) {
                saved = data.data;
                setFeedback({ kind: 'saved' });
            } else if (response.status === 422 && error?.code === 'validation_failed' && 'errors' in error) {
                const invalid = error.errors;
                const hasFieldError = invalid.name?.[0] || invalid.username?.[0] || invalid.email?.[0] || invalid.current_password?.[0];
                setFeedback({ kind: 'error', message: hasFieldError ? undefined : 'failed', errors: invalid });
            } else {
                const message = failureMessages[response.status as keyof typeof failureMessages] ?? 'failed';
                setFeedback({ kind: 'error', message });
            }
        } catch {
            setFeedback({ kind: 'error', message: 'failed' });
        } finally {
            submitting.current = false;
        }

        if (saved) {
            (form.elements.namedItem('name') as HTMLInputElement).value = saved.name;
            (form.elements.namedItem('username') as HTMLInputElement).value = saved.username;
            setEmail(saved.email);
            onSaved(saved);
        }
    }

    return (
        <div className="mx-auto grid w-full max-w-[58.25rem]" data-account-profile data-account-profile-edit-page>
            <header className="grid justify-items-start text-start" data-profile-heading>
                <Button variant="ghost" className="ui-button--back" onClick={onCancel}>
                    <svg className="ui-icon ui-button__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6" /></svg>
                    <span className="ui-button__back-label">{copy.back}</span>
                </Button>
                <h1 className="ui-heading ui-heading--display account-profile-title">{copy.edit}</h1>
                <p className="ui-text ui-text--base ui-text--muted">{copy.details}</p>
            </header>
            <form ref={formRef} onSubmit={submit} method="post" className="profile-editor ds-card account-profile-edit-card grid min-w-0">
            <div role="status" className="ui-text">
                {saving ? copy.saving : feedback?.kind === 'saved' ? copy.saved : null}
            </div>
            {feedback?.kind === 'error' && feedback.message && (
                <div data-profile-edit-error tabIndex={-1} className="ui-alert ui-alert--danger" role="alert">
                    <p>{copy[feedback.message]}</p>
                    {feedback.message === 'conflict' && <a href="/account/profile/edit?legacy=1" className="ds-text-link">{copy.standard}</a>}
                </div>
            )}
            <fieldset disabled={saving} className="account-profile-fields grid min-w-0 border-0">
                <section className="account-profile-group" aria-labelledby="profile-editor-name-group">
                    <div className="account-profile-group-label grid min-w-0 gap-field">
                        <h3 id="profile-editor-name-group" className="ui-heading ui-heading--label">{copy.nameGroup}</h3>
                        <p className="ui-text ui-text--sm ui-text--muted">{copy.nameHint}</p>
                    </div>
                    <TextProfileField name="name" label={copy.name} value={profile.name}
                        desktopHint={false} error={errors?.name?.[0]} />
                </section>
                <section className="account-profile-group account-profile-group--sign-in" aria-labelledby="profile-editor-identity-group">
                    <div className="account-profile-group-label grid min-w-0 gap-field">
                        <h3 id="profile-editor-identity-group" className="ui-heading ui-heading--label">{copy.identity}</h3>
                        <p className="ui-text ui-text--sm ui-text--muted account-profile-desktop-hint">{copy.identityHint}</p>
                    </div>
                    <div className="account-profile-sign-in-fields grid min-w-0">
                        <TextProfileField name="username" label={copy.username} value={profile.username ?? ''}
                            hint={copy.usernameHint} desktopHint={false} error={errors?.username?.[0]} />
                        <div className="account-profile-field grid min-w-0 gap-field">
                            <label className="ui-label" htmlFor="profile-editor-email">{copy.email}</label>
                            <input id="profile-editor-email" name="email" type="email" autoComplete="email" maxLength={254}
                                value={email} onChange={(event) => {
                                    setEmail(event.currentTarget.value);
                                    if (emailNeedsReview) {
                                        setEmailNeedsReview(false);
                                        setFeedback(undefined);
                                    }
                                }} required className="ui-input ui-input--lg"
                                aria-invalid={emailError ? true : undefined}
                                aria-describedby={emailError ? 'profile-editor-email-error' : 'profile-editor-email-hint'} />
                            {emailError ? <small id="profile-editor-email-error" className="text-danger">{emailError}</small>
                                : <p id="profile-editor-email-hint" className="ui-text ui-text--sm ui-text--muted">{profile.email_verification === 'not_required' ? copy.emailHint : copy.emailVerificationHint}</p>}
                        </div>
                    </div>
                </section>
                <section className="account-profile-group account-profile-group--confirm" aria-labelledby="profile-editor-confirm-group">
                    <h3 id="profile-editor-confirm-group" className="ui-heading ui-heading--label">{copy.confirmIdentity}</h3>
                    <div className="account-profile-field grid min-w-0 gap-field">
                        <label className="ui-label" htmlFor={passwordId}>{copy.password}</label>
                        <PasswordInput language={language} id={passwordId} name="current_password" size="lg" autoComplete="current-password"
                            required disabled={saving} aria-invalid={Boolean(passwordError)}
                            aria-describedby={passwordError ? passwordId + '-error' : passwordId + '-hint'} />
                        {passwordError ? <small id={passwordId + '-error'} className="text-danger">{passwordError}</small>
                            : <p id={passwordId + '-hint'} className="ui-text ui-text--sm ui-text--muted">{copy.passwordHint}</p>}
                    </div>
                </section>
            </fieldset>
            <div className="profile-editor__actions flex flex-wrap justify-end" data-profile-actions>
                <Button variant="outline" className="ui-button--lg" disabled={saving} onClick={onCancel}>{copy.cancel}</Button>
                <Button type="submit" className="ui-button--lg" disabled={saving}>{copy.save}</Button>
            </div>
            </form>
        </div>
    );
}
