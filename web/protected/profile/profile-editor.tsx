import createClient from 'openapi-fetch';
import { useEffect, useId, useRef, useState, type FormEvent } from 'react';
import { Button } from '../../shared/ui/button';
import type { operations, paths } from '../../shared/api/generated/account-v1';
import type { OwnProfile } from './profile-api';
import { TextProfileField } from './profile-edit-fields';

type Mutation = operations['updateOwnProfile'];
type SavedProfile = Mutation['responses'][200]['content']['application/json']['data'];
type Errors = Mutation['responses'][422]['content']['application/json']['errors'];

const labels = {
    en: {
        name: 'Full name', username: 'Username', email: 'Email', password: 'Current password',
        usernameHint: '3–32 characters: letters, numbers, dots, _ or -. Start with a letter or number.',
        passwordHint: 'Required to confirm these changes.',
        edit: 'Edit profile', back: 'Back to profile', details: 'Update your name and sign-in identity.',
        nameGroup: 'Personal information', nameHint: 'Use the name shown on your account.',
        identity: 'Sign-in identity', emailHint: 'Email is managed through the standard profile flow.',
        confirmIdentity: 'Confirm identity',
        cancel: 'Cancel edit', save: 'Save profile', saving: 'Saving profile…', saved: 'Profile updated.',
        correct: 'Check the highlighted fields and try again.',
        expired: 'Your session has expired. Sign in again before retrying.',
        refresh: 'Reload the page to refresh your session before retrying.',
        forbidden: 'This account cannot update the profile right now.',
        unavailable: 'Profile editing is unavailable right now.',
        limited: 'Too many attempts. Wait a minute before trying again.',
        conflict: 'Use the standard profile form to update this account.',
        standard: 'Open the standard profile form',
        failed: 'Could not save your profile. Check your profile before trying again.',
    },
    id: {
        name: 'Nama lengkap', username: 'Nama pengguna', email: 'Email', password: 'Kata sandi saat ini',
        usernameHint: '3–32 karakter: huruf, angka, titik, _ atau -. Awali dengan huruf atau angka.',
        passwordHint: 'Diperlukan untuk mengonfirmasi perubahan.',
        edit: 'Edit profil', back: 'Kembali ke profil', details: 'Perbarui nama dan identitas masuk.',
        nameGroup: 'Informasi pribadi', nameHint: 'Gunakan nama yang ditampilkan pada akunmu.',
        identity: 'Identitas masuk', emailHint: 'Email dikelola melalui formulir profil standar.',
        confirmIdentity: 'Konfirmasi identitas',
        cancel: 'Batal edit', save: 'Simpan profil', saving: 'Menyimpan profil…', saved: 'Profil diperbarui.',
        correct: 'Periksa kolom yang ditandai lalu coba lagi.',
        expired: 'Sesi berakhir. Masuk kembali sebelum mencoba lagi.',
        refresh: 'Muat ulang halaman untuk memperbarui sesi sebelum mencoba lagi.',
        forbidden: 'Akun ini belum bisa memperbarui profil saat ini.',
        unavailable: 'Edit profil sedang tidak tersedia.',
        limited: 'Terlalu banyak percobaan. Tunggu satu menit sebelum mencoba lagi.',
        conflict: 'Gunakan formulir profil standar untuk memperbarui akun ini.',
        standard: 'Buka formulir profil standar',
        failed: 'Profil gagal disimpan. Periksa profil sebelum mencoba lagi.',
    },
} as const;

const failureMessages = {
    401: 'expired', 403: 'forbidden', 404: 'unavailable', 405: 'unavailable',
    409: 'conflict', 419: 'refresh', 429: 'limited',
} as const satisfies Partial<Record<keyof Mutation['responses'], keyof typeof labels.en>>;

type Failure = typeof failureMessages[keyof typeof failureMessages] | 'failed' | 'correct';
type Feedback = { kind: 'saving' | 'saved' } | { kind: 'error'; message: Failure; errors?: Errors };

type ProfileEditorProps = {
    profile: Pick<OwnProfile, 'name' | 'username' | 'email'>;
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
    const errors = feedback?.kind === 'error' ? feedback.errors : undefined;
    const saving = feedback?.kind === 'saving';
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
        const password = form.elements.namedItem('current_password') as HTMLInputElement;
        const body = {
            name: String(fields.get('name') ?? ''),
            username: String(fields.get('username') ?? ''),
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
                const hasFieldError = invalid.name || invalid.username || invalid.current_password;
                setFeedback({ kind: 'error', message: hasFieldError ? 'correct' : 'failed', errors: invalid });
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
            onSaved(saved);
        }
    }

    return (
        <form ref={formRef} onSubmit={submit} method="post" className="profile-editor grid min-w-0">
            <div role="status" className="ui-text">
                {saving ? copy.saving : feedback?.kind === 'saved' ? copy.saved : null}
            </div>
            <header className="profile-editor__header grid gap-field">
                <Button variant="ghost" className="profile-editor__back" onClick={onCancel}>{copy.back}</Button>
                <h2 className="ui-heading ui-heading--subsection">{copy.edit}</h2>
                <p className="ui-text ui-text--sm ui-text--muted">{copy.details}</p>
            </header>
            {feedback?.kind === 'error' && (
                <div data-profile-edit-error tabIndex={-1} className="ui-alert ui-alert--danger">
                    <p>{copy[feedback.message]}</p>
                    {feedback.message === 'conflict' && <a href="/account/profile/edit" className="underline">{copy.standard}</a>}
                </div>
            )}
            <fieldset disabled={saving} className="profile-editor__fields grid min-w-0">
                <section className="profile-editor__group" aria-labelledby="profile-editor-name-group">
                    <div className="grid min-w-0 gap-field">
                        <h3 id="profile-editor-name-group" className="ui-heading ui-heading--label">{copy.nameGroup}</h3>
                        <p className="ui-text ui-text--sm ui-text--muted">{copy.nameHint}</p>
                    </div>
                    <TextProfileField name="name" label={copy.name} value={profile.name}
                        desktopHint={false} error={errors?.name?.[0]} />
                </section>
                <section className="profile-editor__group profile-editor__group--identity" aria-labelledby="profile-editor-identity-group">
                    <div className="grid min-w-0 gap-field">
                        <h3 id="profile-editor-identity-group" className="ui-heading ui-heading--label">{copy.identity}</h3>
                    </div>
                    <div className="profile-editor__identity grid min-w-0">
                        <TextProfileField name="username" label={copy.username} value={profile.username ?? ''}
                            hint={copy.usernameHint} desktopHint={false} error={errors?.username?.[0]} />
                        <div className="account-profile-field grid min-w-0 gap-field">
                            <label className="ui-label" htmlFor="profile-editor-email">{copy.email}</label>
                            <input id="profile-editor-email" type="email" autoComplete="email" value={profile.email}
                                readOnly className="ui-input ui-input--lg" aria-describedby="profile-editor-email-hint" />
                            <p id="profile-editor-email-hint" className="ui-text ui-text--sm ui-text--muted">{copy.emailHint}</p>
                        </div>
                    </div>
                </section>
                <section className="profile-editor__group profile-editor__group--confirm" aria-labelledby="profile-editor-confirm-group">
                    <h3 id="profile-editor-confirm-group" className="ui-heading ui-heading--label">{copy.confirmIdentity}</h3>
                    <div className="account-profile-field grid min-w-0 gap-field">
                        <label className="ui-label" htmlFor={passwordId}>{copy.password}</label>
                        <input id={passwordId} name="current_password" type="password" autoComplete="current-password"
                            required className="ui-input ui-input--lg" aria-invalid={Boolean(passwordError)}
                            aria-describedby={passwordError ? passwordId + '-error' : passwordId + '-hint'} />
                        <p id={passwordId + '-hint'} className="ui-text ui-text--sm ui-text--muted">{copy.passwordHint}</p>
                        {passwordError && <small id={passwordId + '-error'} className="text-danger">{passwordError}</small>}
                    </div>
                </section>
            </fieldset>
            <div className="profile-editor__actions flex flex-wrap justify-end gap-action">
                <Button variant="outline" className="ui-button--lg" disabled={saving} onClick={onCancel}>{copy.cancel}</Button>
                <Button type="submit" className="ui-button--lg" disabled={saving}>{copy.save}</Button>
            </div>
        </form>
    );
}
