import { useEffect, useRef, useState, type FormEvent } from 'react';
import { useLocation, useNavigate } from 'react-router';
import type { paths } from '../../shared/api/generated/account-v1';
import { Button, buttonVariants } from '../../shared/ui/button';
import { Input } from '../../shared/ui/input';
import { toast } from '../../shared/ui/sonner';
import { securityClient, securityWriteHeaders } from './security-api';
import './factor-confirmation-page.css';
import './authenticator-setup-page.css';

type Setup = paths['/api/v1/account/security/authenticator/state']['post']['responses'][200]['content']['application/json']['data'];
type Step = Setup['step'];
type Intent = 'verify' | 'activate' | 'cancel';
const home = '/account/security';
const setupPath = home + '/authenticator/setup';
const stages = ['app', 'code', 'recovery'] as const;
const messages = {
    en: {
        setup: 'Set up authenticator', app: 'Connect your authenticator', code: 'Verify code', recovery: 'Save recovery codes',
        progress: ['Scan', 'Verify', 'Save'], complete: 'Complete', step: 'Two-factor authentication setup',
        scan: 'In your authenticator app, choose Add account, then scan this QR code.',
        qr: 'QR code for your authenticator app', enlarge: 'Enlarge QR code', shrink: 'Reduce QR code',
        sameDevice: 'Using this device? Enter this setup key instead.',
        copyKey: 'Copy setup key', copiedKey: 'Setup key copied.', help: 'Need an authenticator app?',
        apple: 'Built into iPhone, iPad, and Mac', mobile: 'Download for Android or iOS', newTab: '(opens in a new tab)',
        instruction: 'Enter the 6-digit code from your app. This step does not turn on two-factor authentication yet.',
        label: '6-digit code', back: 'Back to authenticator', next: 'Continue to code',
        save: 'Your code is verified. Save the recovery codes before turning on two-factor authentication.',
        codes: 'Recovery codes', copy: 'Copy codes', download: 'Download codes', copied: 'Recovery codes copied.',
        copiedError: 'Could not copy. You can select the text and copy it manually.',
        saved: 'I saved my recovery codes somewhere safe.', activate: 'Turn on 2FA', cancel: 'Cancel', close: 'Back to Security',
        loading: 'Loading setup…', failed: 'Could not complete the request. Try again.', retry: 'Try again',
        invalid: 'That code could not be verified. Try the latest 6-digit code from your app.',
        expired: 'This setup has expired or is no longer available. Start again from Security.',
        rate: 'Too many attempts. Wait a minute before trying again.',
        session: 'Your session needs confirmation. Reopen setup to continue.',
    },
    id: {
        setup: 'Siapkan autentikator', app: 'Hubungkan autentikator', code: 'Verifikasi kode', recovery: 'Simpan kode pemulihan',
        progress: ['Pindai', 'Verifikasi', 'Simpan'], complete: 'Selesai', step: 'Penyiapan verifikasi dua langkah',
        scan: 'Di aplikasi autentikator, pilih Tambah akun lalu pindai kode QR ini.',
        qr: 'Kode QR untuk aplikasi autentikator', enlarge: 'Perbesar kode QR', shrink: 'Perkecil kode QR',
        sameDevice: 'Pakai perangkat ini? Masukkan kunci penyiapan ini.',
        copyKey: 'Salin kunci penyiapan', copiedKey: 'Kunci penyiapan disalin.', help: 'Butuh aplikasi autentikator?',
        apple: 'Bawaan iPhone, iPad, dan Mac', mobile: 'Unduh untuk Android atau iOS', newTab: '(terbuka di tab baru)',
        instruction: 'Masukkan kode 6 digit dari aplikasi. Langkah ini belum mengaktifkan verifikasi dua langkah.',
        label: 'Kode 6 digit', back: 'Kembali ke autentikator', next: 'Lanjut ke kode',
        save: 'Kode sudah diverifikasi. Simpan kode pemulihan sebelum mengaktifkan verifikasi dua langkah.',
        codes: 'Kode pemulihan', copy: 'Salin kode', download: 'Unduh kode', copied: 'Kode pemulihan disalin.',
        copiedError: 'Tidak tersalin. Kamu bisa memilih teksnya lalu menyalin manual.',
        saved: 'Saya sudah menyimpan kode pemulihan di tempat aman.', activate: 'Aktifkan 2FA', cancel: 'Batal', close: 'Kembali ke Keamanan',
        loading: 'Memuat penyiapan…', failed: 'Permintaan belum bisa diselesaikan. Coba lagi.', retry: 'Coba lagi',
        invalid: 'Kode belum bisa diverifikasi. Coba kode 6 digit terbaru dari aplikasimu.',
        expired: 'Penyiapan kedaluwarsa atau sudah tidak tersedia. Mulai ulang dari Keamanan.',
        rate: 'Terlalu banyak percobaan. Tunggu satu menit sebelum mencoba lagi.',
        session: 'Sesi perlu dikonfirmasi kembali. Buka ulang penyiapan untuk melanjutkan.',
    },
};

function downloadCodes(codes: string[]) {
    const url = URL.createObjectURL(new Blob([codes.join('\n') + '\n'], { type: 'text/plain' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'recovery-codes.txt';
    link.click();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

export function AuthenticatorSetupPage({ language }: { language: 'en' | 'id' }) {
    const t = messages[language];
    const navigate = useNavigate();
    const searched = new URLSearchParams(useLocation().search).get('step');
    const requested: Step = searched === 'code' || searched === 'recovery' ? searched : 'app';
    const [setup, setSetup] = useState<Setup>();
    const [code, setCode] = useState('');
    const [caret, setCaret] = useState(0);
    const [stored, setStored] = useState(false);
    const [zoomed, setZoomed] = useState(false);
    const [loading, setLoading] = useState(true);
    const [pending, setPending] = useState(false);
    const [revision, setRevision] = useState(0);
    const [error, setError] = useState<'failed' | 'invalid' | 'expired' | 'rate' | 'session'>();
    const dialog = useRef<HTMLDialogElement>(null);
    const panel = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const element = dialog.current;
        if (!element || element.open) return;
        element.showModal();
        panel.current?.focus({ preventScroll: true });
        return () => element.close();
    }, []);

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError(undefined);
        async function load() {
            try {
                const { data, response } = await securityClient().POST('/api/v1/account/security/authenticator/state', {
                    headers: securityWriteHeaders(), body: { step: requested }, signal: controller.signal,
                });
                if (controller.signal.aborted) return;
                if (data?.data) {
                    setSetup(data.data);
                    panel.current?.focus({ preventScroll: true });
                } else {
                    setSetup(undefined);
                    setError(response.status === 404 ? 'expired' : response.status === 429 ? 'rate' : [401, 419, 423].includes(response.status) ? 'session' : 'failed');
                }
            } catch {
                if (!controller.signal.aborted) { setSetup(undefined); setError('failed'); }
            } finally {
                if (!controller.signal.aborted) setLoading(false);
            }
        }
        void load();
        return () => controller.abort();
    }, [requested, revision]);

    useEffect(() => {
        const hide = () => {
            dialog.current?.setAttribute('data-setup-hidden', '');
            setSetup(undefined);
            setCode('');
        };
        const restore = (event: PageTransitionEvent) => { if (event.persisted) window.location.reload(); };
        window.addEventListener('pagehide', hide);
        window.addEventListener('pageshow', restore);
        return () => {
            window.removeEventListener('pagehide', hide);
            window.removeEventListener('pageshow', restore);
        };
    }, []);

    useEffect(() => {
        if (!setup) return;
        const timer = window.setTimeout(() => {
            setSetup(undefined);
            setCode('');
            setError('expired');
        }, setup.expires_in * 1000);
        return () => window.clearTimeout(timer);
    }, [setup]);

    function move(step: Step) {
        setCode('');
        setCaret(0);
        setZoomed(false);
        setStored(false);
        if (requested === step) setRevision((value) => value + 1);
        else void navigate(step === 'app' ? setupPath : setupPath + '?step=' + step, { replace: true });
    }

    async function submit(intent: Intent, event?: FormEvent) {
        event?.preventDefault();
        if (pending || loading || !setup || (intent === 'activate' && !stored)) return;
        setPending(true);
        setError(undefined);
        try {
            const client = securityClient();
            const headers = securityWriteHeaders();
            const reference = { setup: setup.setup };
            const { response } = await (intent === 'verify'
                ? client.POST('/api/v1/account/security/authenticator/verify', { headers, body: { ...reference, code } })
                : intent === 'activate'
                    ? client.POST('/api/v1/account/security/authenticator/activate', { headers, body: { ...reference, stored: true } })
                    : client.POST('/api/v1/account/security/authenticator/cancel', { headers, body: reference }));
            if (response.status === 204) {
                if (intent === 'verify') move('recovery');
                else {
                    setSetup(undefined);
                    dialog.current?.setAttribute('data-setup-hidden', '');
                    window.location.replace(home);
                }
            } else if (response.status === 409 || response.status === 404) {
                setSetup(undefined);
                setCode('');
                setError('expired');
            } else if ([401, 419, 423].includes(response.status)) {
                setSetup(undefined);
                setCode('');
                setError('session');
            } else setError(response.status === 422 && intent === 'verify' ? 'invalid' : response.status === 429 ? 'rate' : 'failed');
        } catch { setError('failed'); }
        finally { setPending(false); }
    }

    async function copy(value: string, message: string) {
        try { await navigator.clipboard.writeText(value); toast.success(message); }
        catch { toast.error(t.copiedError); }
    }

    const stage = setup?.step;
    const busy = loading || pending;
    const isInvalid = error === 'invalid';
    const buttonLarge = 'ui-button--lg';
    const apps = [
        ['Passwords', t.apple, 'https://support.apple.com/guide/iphone/ipha6173c19f/ios'],
        ['Google Authenticator', t.mobile, 'https://support.google.com/accounts/answer/1066447'],
        ['Microsoft Authenticator', t.mobile, 'https://support.microsoft.com/authenticator/download-microsoft-authenticator'],
    ];

    return <dialog ref={dialog} className="ds-native-overlay factor-confirmation authenticator-setup" data-variant="modal" data-size="lg"
        aria-labelledby="authenticator-setup-title" aria-describedby={stage ? 'authenticator-setup-instructions' : undefined} onCancel={(event) => {
            event.preventDefault();
            if (busy) return;
            window.location.replace(home);
        }}>
        <div ref={panel} className="ds-overlay-panel" data-account-security-dialog data-factor-confirmation-panel tabIndex={-1}>
            <header className="ds-overlay-header">
                <h2 id="authenticator-setup-title" className="ui-heading ui-heading--section">{stage ? t[stage] : t.setup}</h2>
                {stage && <ol className="account-authenticator-steps" role="list" aria-label={t.step}>
                    {stages.map((item, index) => <li key={item} aria-current={item === stage ? 'step' : undefined}
                        data-step-complete={index < stages.indexOf(stage) ? true : undefined}>
                        {t.progress[index]}
                        {index < stages.indexOf(stage) && <span className="sr-only"> ({t.complete})</span>}
                    </li>)}
                </ol>}
            </header>
            <div className="ds-overlay-body grid gap-group" aria-busy={busy}>
                {loading && !setup && <p role="status" className="ui-text ui-text--muted">{t.loading}</p>}
                {error && !isInvalid && <p role="alert" className="ui-alert ui-alert--danger">{t[error]}</p>}
                {setup?.step === 'app' && <>
                    <p id="authenticator-setup-instructions" className="ui-text account-authenticator-intro">{t.scan}</p>
                    <figure className="account-authenticator-scan" data-authenticator-enlarged={zoomed || undefined}>
                        <div className="auth-factor-qr account-authenticator-scan__code" id="authenticator-setup-qr">
                            <img src={'data:image/svg+xml;base64,' + setup.qr} alt={t.qr} width={288} height={288} />
                        </div>
                        <Button variant="ghost" disabled={busy} aria-controls="authenticator-setup-qr" aria-pressed={zoomed} onClick={() => setZoomed((value) => !value)}>{zoomed ? t.shrink : t.enlarge}</Button>
                        <figcaption className="account-authenticator-key">
                            <p className="ui-text ui-text--sm ui-text--muted">{t.sameDevice}</p>
                            <Button variant="secondary" className={buttonLarge} disabled={busy} onClick={() => void copy(setup.secret, t.copiedKey)}>
                                <code className="break-all">{setup.secret}</code><span className="sr-only">. {t.copyKey}</span>
                            </Button>
                        </figcaption>
                    </figure>
                    <details className="account-authenticator-scan__help">
                        <summary>{t.help}</summary>
                        <ul className="account-authenticator-apps">
                            {apps.map(([label, platforms, href]) => <li key={href}>
                                <a className="account-authenticator-app" href={href} target="_blank" rel="noopener noreferrer">
                                    <span><strong>{label}</strong><small>{platforms}</small></span>
                                    <span aria-hidden="true">›</span><span className="sr-only">{t.newTab}</span>
                                </a>
                            </li>)}
                        </ul>
                    </details>
                </>}
                {stage === 'code' && <>
                    <p id="authenticator-setup-instructions" className="ui-text account-security-code-hint">{t.instruction}</p>
                    <form className="auth-form account-security-code-form" id="authenticator-setup-verify" onSubmit={(event) => void submit('verify', event)}>
                        <label className="ui-label" htmlFor="authenticator-setup-code">{t.label}</label>
                        <div className="auth-otp is-enhanced">
                            <div className="auth-otp__slots" aria-hidden="true">
                                {Array.from({ length: 6 }, (_, index) => <span key={index} className={index === Math.min(caret, 5) ? 'is-active' : undefined}>{code[index]}</span>)}
                            </div>
                            <Input id="authenticator-setup-code" name="code" type="text" autoComplete="one-time-code"
                                inputMode="numeric" maxLength={6} pattern="[0-9]{6}" disabled={busy} required spellCheck={false}
                                onInvalid={(event) => {
                                    event.preventDefault();
                                    setError('invalid');
                                    event.currentTarget.focus();
                                }}
                                aria-invalid={isInvalid || undefined}
                                aria-describedby={'authenticator-setup-instructions' + (isInvalid ? ' authenticator-setup-error' : '')}
                                value={code} onChange={(event) => {
                                    setCode(event.currentTarget.value.replace(/\D/g, ''));
                                    setCaret(event.currentTarget.selectionStart ?? 0);
                                    if (isInvalid) setError(undefined);
                                }} onSelect={(event) => setCaret(event.currentTarget.selectionStart ?? 0)} />
                        </div>
                        {isInvalid && <p id="authenticator-setup-error" className="ui-text--sm text-danger" role="alert">{t.invalid}</p>}
                    </form>
                    <Button variant="ghost" disabled={busy} className="authenticator-setup-back" onClick={() => move('app')}>{t.back}</Button>
                </>}
                {setup?.step === 'recovery' && <>
                    <p id="authenticator-setup-instructions" className="ui-text">{t.save}</p>
                    <ul className="authenticator-setup-codes rounded-control border border-border p-group font-mono text-sm" aria-label={t.codes}>
                        {setup.codes.map((value) => <li className="break-all" key={value}>{value}</li>)}
                    </ul>
                    <div className="authenticator-setup-actions">
                        <Button variant="outline" className={buttonLarge} disabled={busy} onClick={() => void copy(setup.codes.join('\n'), t.copied)}>{t.copy}</Button>
                        <Button variant="outline" className={buttonLarge} disabled={busy} onClick={() => downloadCodes(setup.codes)}>{t.download}</Button>
                    </div>
                    <form id="authenticator-setup-activate" onSubmit={(event) => void submit('activate', event)}>
                        <label className="account-security-acknowledgement flex min-h-11 items-center gap-action">
                            <input className="ui-choice ui-choice--checkbox" type="checkbox" name="stored" checked={stored} required disabled={busy}
                                onChange={(event) => setStored(event.currentTarget.checked)} />
                            <span>{t.saved}</span>
                        </label>
                    </form>
                </>}
            </div>
            <footer className="ds-overlay-footer">
                {setup ? <Button variant="outline" className={buttonLarge} disabled={busy} onClick={() => void submit('cancel')}>{t.cancel}</Button>
                    : <a href={home} className={buttonVariants('outline') + ' ' + buttonLarge}>{t.close}</a>}
                {stage === 'app' && <Button className={buttonLarge} disabled={busy} onClick={() => move('code')}>{t.next}</Button>}
                {stage === 'code' && <Button type="submit" form="authenticator-setup-verify" className={buttonLarge} disabled={busy}>{t.code}</Button>}
                {stage === 'recovery' && <Button type="submit" form="authenticator-setup-activate" className={buttonLarge} disabled={busy || !stored}>{t.activate}</Button>}
                {!stage && (error === 'failed' || error === 'rate') &&
                    <Button className={buttonLarge} disabled={busy} onClick={() => setRevision((value) => value + 1)}>{t.retry}</Button>}
                {!stage && error === 'session' && <a href={setupPath} className={buttonVariants('primary') + ' ' + buttonLarge}>{t.retry}</a>}
            </footer>
        </div>
    </dialog>;
}
