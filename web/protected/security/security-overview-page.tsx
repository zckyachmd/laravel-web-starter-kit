import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import type { paths } from '../../shared/api/generated/account-v1';
import { Badge } from '../../shared/ui/badge';
import { Button, buttonVariants } from '../../shared/ui/button';
import { toast } from '../../shared/ui/sonner';
import { AccountNavigation } from '../profile/account-navigation';
import { WorkspaceLink } from '../layout/workspace-link';
import { securityClient, securityWriteHeaders } from './security-api';

const endpoint = '/api/v1/account/security';
type Summary = paths[typeof endpoint]['get']['responses'][200]['content']['application/json']['data'];
type Passkey = Summary['passkeys'][number];
type Language = 'id' | 'en';

const copy = {
    en: {
        title: 'Account settings', intro: 'Manage your profile, preferences, and account security.', profile: 'Profile', preferences: 'Preferences', security: 'Security',
        password: 'Password', passwordHint: 'Enter your current password, then choose a new one.', change: 'Change password',
        totp: 'Two-factor authentication', totpHint: 'Use a code from your authenticator app when signing in with a password.',
        setup: 'Set up authenticator', active: 'Active', recovery: 'Recovery codes', recoveryHint: 'Use one code if you can’t open your authenticator. Each code works once.',
        viewCodes: 'View codes', disable: 'Turn off two-factor authentication', passkeys: 'Passkeys', passkeyHint: 'Use your device, password manager, or security key without typing a password.',
        add: 'Add passkey', empty: 'No passkeys added yet.', manage: 'Manage', unused: 'Never used', used: 'Last used', created: 'Added',
        name: 'Passkey name', save: 'Save name', remove: 'Remove', sessions: 'Device sessions', sessionHint: 'See the browsers that are still signed in to your account.',
        sessionAction: 'Manage sessions', loading: 'Loading security settings…', error: 'Could not load security settings.', retry: 'Try again',
        renameError: 'Could not save the name. Try again.', renamed: 'Passkey renamed.', registered: 'Passkey added.', deleted: 'Passkey removed.', disabled: 'Two-factor authentication is off.',
        enabled: 'Finish setup by verifying a code from your app.', confirmed: 'Two-factor authentication is on. Save your recovery codes.', newCodes: 'New recovery codes are ready. The old codes no longer work.',
    },
    id: {
        title: 'Pengaturan akun', intro: 'Kelola profil, preferensi, dan keamanan akunmu.', profile: 'Profil', preferences: 'Preferensi', security: 'Keamanan',
        password: 'Kata sandi', passwordHint: 'Masukkan kata sandi saat ini, lalu pilih kata sandi baru.', change: 'Ganti kata sandi',
        totp: 'Verifikasi dua langkah', totpHint: 'Gunakan kode dari aplikasi autentikator saat masuk dengan kata sandi.',
        setup: 'Siapkan autentikator', active: 'Aktif', recovery: 'Kode pemulihan', recoveryHint: 'Pakai satu kode jika tidak bisa membuka autentikator. Setiap kode hanya bisa digunakan sekali.',
        viewCodes: 'Lihat kode', disable: 'Nonaktifkan verifikasi dua langkah', passkeys: 'Passkey', passkeyHint: 'Gunakan perangkat, pengelola kata sandi, atau kunci keamanan tanpa mengetik kata sandi.',
        add: 'Tambahkan passkey', empty: 'Belum ada passkey yang ditambahkan.', manage: 'Kelola', unused: 'Belum pernah dipakai', used: 'Terakhir dipakai', created: 'Ditambahkan',
        name: 'Nama passkey', save: 'Simpan nama', remove: 'Hapus', sessions: 'Sesi perangkat', sessionHint: 'Lihat browser yang masih masuk ke akunmu.',
        sessionAction: 'Kelola sesi', loading: 'Memuat pengaturan keamanan…', error: 'Pengaturan keamanan belum bisa dimuat.', retry: 'Coba lagi',
        renameError: 'Nama belum bisa disimpan. Coba lagi.', renamed: 'Nama passkey diperbarui.', registered: 'Passkey ditambahkan.', deleted: 'Passkey dihapus.', disabled: 'Verifikasi dua langkah nonaktif.',
        enabled: 'Selesaikan pengaturan dengan memverifikasi kode dari aplikasi.', confirmed: 'Verifikasi dua langkah aktif. Simpan kode pemulihanmu.', newCodes: 'Kode pemulihan baru siap. Kode lama tidak berlaku lagi.',
    },
};

const icons = {
    lock: 'M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4m-4 4v2',
    shield: 'M12 3 5 6v5c0 4 3 8 7 10 4-2 7-6 7-10V6zM9 12l2 2 4-4',
    key: 'M21 3v6h-3v3h-3l-2 2a5 5 0 1 1-3-3l8-8zM8 16h.01',
    monitor: 'M3 4h18v13H3zm9 13v4m-4 0h8',
};

function Icon({ name }: { name: keyof typeof icons }) {
    return <span className="account-security-feature__icon"><svg className="ui-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d={icons[name]} /></svg></span>;
}

function Card({ id, icon, title, description, action, children }: {
    id: string; icon: keyof typeof icons; title: string; description: string; action: ReactNode; children?: ReactNode;
}) {
    return <section className="ds-card" aria-labelledby={id}>
        <div className="flex flex-wrap items-center justify-between gap-group">
            <div className="account-security-feature"><Icon name={icon} />
                <div className="grid min-w-0 gap-field">
                    <h2 id={id} className="ui-heading ui-heading--subsection">{title}</h2>
                    <p className="ui-text ui-text--sm ui-text--muted">{description}</p>
                </div>
            </div>
            {action}
        </div>
        {children}
    </section>;
}

function PasskeyRow({ passkey, language, timeZone, onRename }: {
    passkey: Passkey; language: Language; timeZone: string; onRename: (id: string, name: string) => void;
}) {
    const t = copy[language];
    const [error, setError] = useState('');
    const [actionError, setActionError] = useState(false);
    const [pending, setPending] = useState(false);
    const labelId = 'passkey-label-' + passkey.id;
    const date = new Intl.DateTimeFormat(language, { dateStyle: 'medium', timeStyle: 'short', timeZone });

    async function rename(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (pending) return;
        const field = event.currentTarget.elements.namedItem('name') as HTMLInputElement;
        const name = field.value.trim();
        setActionError(false);
        if (!name) { setError(t.renameError); field.focus(); return; }
        setPending(true);
        setError('');
        try {
            const { response, error: failure } = await securityClient().PATCH('/account/security/passkeys/{passkeyId}', {
                params: { path: { passkeyId: passkey.id } }, body: { name }, headers: securityWriteHeaders(),
            });
            if (response.status === 204) { onRename(passkey.id, name); toast.success(t.renamed); }
            else if ([401, 419, 423].includes(response.status)) window.location.reload();
            else if (response.status === 422 && failure?.errors?.name?.[0]) { setError(failure.errors.name[0]); field.focus(); }
            else setActionError(true);
        } catch { setActionError(true); }
        finally { setPending(false); }
    }

    return <li className="account-passkey-entry">
        <details>
            <summary className="account-passkey-entry__summary"><Icon name="key" />
                <span className="account-passkey-entry__identity">
                    <strong className="account-passkey-entry__name">{passkey.name}</strong>
                    <span className="account-passkey-entry__meta">{passkey.last_used_at ? <>
                        {t.used} · <time dateTime={passkey.last_used_at}>{date.format(new Date(passkey.last_used_at))}</time>
                    </> : t.unused}</span>
                </span>
                <span className="account-passkey-entry__manage">{t.manage} <svg className="ui-icon ui-icon--sm" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg></span>
            </summary>
            <div className="account-passkey-entry__body">
                {passkey.created_at && <p className="ui-text ui-text--sm ui-text--muted">{t.created} · <time dateTime={passkey.created_at}>{date.format(new Date(passkey.created_at))}</time></p>}
                <form className="auth-form" onSubmit={rename} aria-busy={pending}>
                    <div className="auth-field">
                        <label htmlFor={labelId} className="ui-label">{t.name}</label>
                        <input id={labelId} name="name" className="ui-input" defaultValue={passkey.name} required maxLength={100}
                            aria-invalid={error ? true : undefined} aria-describedby={error ? labelId + '-error' : undefined}
                            onChange={() => setError('')} onInvalid={(event) => {
                                if (!event.currentTarget.validity.valueMissing) return;
                                event.preventDefault();
                                setActionError(false);
                                setError(t.renameError);
                                event.currentTarget.focus();
                            }} />
                        {error && <p className="ui-text--sm text-danger" id={labelId + '-error'} role="alert">{error}</p>}
                    </div>
                    {actionError && <p className="ui-alert ui-alert--danger" role="alert">{t.renameError}</p>}
                    <div className="account-security-inline-actions">
                        <Button type="submit" className="ui-button--sm" disabled={pending}>{t.save}</Button>
                        <a className={buttonVariants('outline') + ' ui-button--sm'} aria-label={t.remove + ' ' + passkey.name}
                            href={'/account/security/passkeys/' + encodeURIComponent(passkey.id) + '/remove'}>{t.remove}</a>
                    </div>
                </form>
            </div>
        </details>
    </li>;
}

export function SecurityOverviewPage({ language, csrfToken, timeZone = 'UTC', notice }: {
    language: Language; csrfToken?: string; timeZone?: string; notice?: string;
}) {
    const t = copy[language];
    const [data, setData] = useState<Summary>();
    const [failed, setFailed] = useState(false);
    const [attempt, setAttempt] = useState(0);
    useEffect(() => {
        const controller = new AbortController();
        void securityClient().GET(endpoint, { signal: controller.signal }).then(({ data: result, response }) => {
            if (controller.signal.aborted) return;
            if (result?.data) setData(result.data);
            else if ([401, 423].includes(response.status)) window.location.reload();
            else setFailed(true);
        }).catch(() => { if (!controller.signal.aborted) setFailed(true); });
        return () => controller.abort();
    }, [attempt]);
    useEffect(() => {
        const messages = {
            'passkey-registered': t.registered, 'passkey-renamed': t.renamed, 'passkey-deleted': t.deleted,
            'two-factor-authentication-enabled': t.enabled, 'two-factor-authentication-confirmed': t.confirmed,
            'two-factor-authentication-disabled': t.disabled, 'recovery-codes-generated': t.newCodes,
        };
        if (notice && Object.hasOwn(messages, notice)) toast.success(messages[notice as keyof typeof messages], { id: 'security-notice' });
    }, [notice, t]);

    const outline = buttonVariants('outline') + ' ui-button--lg';
    return <div className="profile-route">
        <div className="profile-route__account mx-auto grid w-full max-w-[61.75rem] gap-group" data-account-layout>
            <header className="grid justify-items-start gap-field text-start">
                <h1 className="ui-heading ui-heading--display">{t.title}</h1><p className="ui-text ui-text--base ui-text--muted">{t.intro}</p>
            </header>
            <AccountNavigation title={t.title} profile={t.profile} preferences={t.preferences} security={t.security} showSecurity active="security" />
            {!data && <section className="ds-card">
                <p role={failed ? 'alert' : 'status'}>{failed ? t.error : t.loading}</p>
                {failed && <Button variant="outline" onClick={() => { setFailed(false); setAttempt(attempt + 1); }}>{t.retry}</Button>}
            </section>}
            {data?.password_update_available && <Card id="security-password" icon="lock" title={t.password} description={t.passwordHint}
                action={<WorkspaceLink href="/account/password" className={outline}>{t.change}</WorkspaceLink>} />}
            {data && data.authenticator_confirmed !== null && <Card id="security-totp" icon="shield" title={t.totp} description={t.totpHint}
                action={data.authenticator_confirmed ? <Badge variant="success">{t.active}</Badge> : <form method="post" action="/account/security/authenticator/setup">
                    <input type="hidden" name="_token" value={csrfToken ?? ''} />
                    <Button type="submit" variant="outline" className="ui-button--lg" disabled={!csrfToken}>{t.setup}</Button>
                </form>}>
                {data.authenticator_confirmed && <div className="flex flex-wrap items-center justify-between gap-group border-t border-border pt-group">
                    <div className="grid gap-field"><h3 className="ui-heading ui-heading--label">{t.recovery}</h3><p className="ui-text ui-text--sm ui-text--muted">{t.recoveryHint}</p></div>
                    <div className="flex flex-wrap gap-action"><a href="/account/security/recovery-codes" className={outline}>{t.viewCodes}</a>
                        <a href="/account/security/authenticator/disable" className={buttonVariants('ghost') + ' ui-button--lg'}>{t.disable}</a></div>
                </div>}
            </Card>}
            {data?.passkeys_available && <Card id="security-passkeys" icon="key" title={t.passkeys} description={t.passkeyHint}
                action={<a href="/account/security/passkeys/new" className={buttonVariants('primary') + ' ui-button--lg'}>{t.add}</a>}>
                {data.passkeys.length ? <ul className="account-passkey-list" role="list">
                    {data.passkeys.map((key) => <PasskeyRow key={key.id} passkey={key} language={language} timeZone={timeZone} onRename={(id, name) =>
                        setData((previous) => previous && { ...previous, passkeys: previous.passkeys.map((item) => item.id === id ? { ...item, name } : item) })} />)}
                </ul> : <p className="ui-text ui-text--sm ui-text--muted">{t.empty}</p>}
            </Card>}
            {data?.device_sessions_available && <Card id="security-sessions" icon="monitor" title={t.sessions} description={t.sessionHint}
                action={<WorkspaceLink href="/account/security/sessions" className={outline}>{t.sessionAction}</WorkspaceLink>} />}
        </div>
    </div>;
}
