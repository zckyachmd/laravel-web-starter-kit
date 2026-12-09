import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Link, useLocation, useNavigate } from 'react-router';
import type { paths } from '../../shared/api/generated/account-v1';
import { Badge } from '../../shared/ui/badge';
import { Button } from '../../shared/ui/button';
import { toast } from '../../shared/ui/sonner';
import { DeviceSessionsList } from './device-sessions-list';
import { securityClient, securityWriteHeaders } from './security-api';

const path = '/account/security/sessions';
const endpoint = '/api/v1/account/security/sessions';
const confirmEndpoint = '/api/v1/account/security/sessions/confirm';

type Sessions = paths[typeof endpoint]['get']['responses'][200]['content']['application/json']['data'];
type RevokeBody = paths[typeof endpoint]['delete']['requestBody']['content']['application/json'];

type Language = 'en' | 'id';

const copy = {
    en: {
        title: 'Device sessions', description: 'See the browsers that are still signed in to your account.', back: 'Back to security', current: 'This device',
        stay: 'You will stay signed in on this device.', others: 'Other devices', endOthers: 'Sign out other devices', endOne: 'Sign out',
        endNamed: 'Sign out :device', active: 'Last active :time', empty: 'No other active devices.', pages: 'Device session pages',
        preview: 'Read-only preview. These are sample devices.', prev: 'Previous', next: 'Next', hint: 'Device names are estimated from browser information.', confirm: 'Sign out devices?',
        confirmOne: 'This device will need to sign in again. You will stay signed in here.',
        confirmOthers: 'Your other devices will need to sign in again. You will stay signed in here.',
        cancel: 'Cancel', loading: 'Loading device sessions…', failed: 'Could not load device sessions.', retry: 'Try again',
        missing: 'This session is no longer available.', confirmFailed: 'Nothing was changed. Try confirming again, or choose Cancel.',
        unchanged: 'No other devices signed out.', removed: (count: number) => count === 1 ? '1 device signed out.' : `${count} devices signed out.`,
    },
    id: {
        title: 'Sesi perangkat', description: 'Lihat browser yang masih masuk ke akunmu.', back: 'Kembali ke keamanan', current: 'Perangkat ini',
        stay: 'Sesi yang ini tidak akan ikut keluar.', others: 'Perangkat lain', endOthers: 'Keluarkan sesi lain', endOne: 'Keluarkan',
        endNamed: 'Keluarkan :device', active: 'Terakhir aktif :time', empty: 'Tidak ada perangkat aktif lainnya.', pages: 'Halaman sesi perangkat',
        preview: 'Pratinjau hanya baca. Perangkat ini hanya contoh.', prev: 'Sebelumnya', next: 'Berikutnya', hint: 'Nama perangkat hanya perkiraan dari informasi browser.', confirm: 'Keluarkan perangkat?',
        confirmOne: 'Perangkat yang dipilih harus masuk lagi. Kamu akan tetap masuk di sini.',
        confirmOthers: 'Perangkat lain harus masuk lagi. Kamu akan tetap masuk di sini.',
        cancel: 'Batal', loading: 'Memuat sesi perangkat…', failed: 'Sesi perangkat belum bisa dimuat.', retry: 'Coba lagi',
        missing: 'Sesi ini sudah tidak tersedia.', confirmFailed: 'Tidak ada perubahan. Coba konfirmasi lagi, atau pilih Batal.',
        unchanged: 'Tidak ada sesi lain yang dikeluarkan.', removed: (count: number) => `${count} perangkat dikeluarkan.`,
    },
};

export function SessionsPage({ language }: { language: Language }) {
    const location = useLocation();
    const readOnly = document.getElementById('workspace-app')?.hasAttribute('data-security-sessions-preview') ?? false;
    return <SessionsScreen key={location.pathname + location.search} language={language}
        confirming={!readOnly && location.pathname.endsWith('/confirm')} search={location.search} readOnly={readOnly} />;
}

function SessionsScreen({ language, confirming, search, readOnly }: { language: Language; confirming: boolean; search: string; readOnly: boolean }) {
    const t = copy[language];
    const navigate = useNavigate();
    const [data, setData] = useState<Sessions>();
    const [status, setStatus] = useState<'loading' | 'ready' | 'failed' | 'missing'>('loading');
    const [attempt, setAttempt] = useState(0);
    const [pending, setPending] = useState(false);
    const [mutationFailed, setMutationFailed] = useState(false);
    const dialog = useRef<HTMLDialogElement>(null);
    const params = new URLSearchParams(search);
    const reference = params.get('session');
    const scope = params.get('scope') === 'others' ? 'others' : undefined;

    useEffect(() => {
        const abort = new AbortController();
        const number = Number(new URLSearchParams(search).get('page'));
        const page = Number.isSafeInteger(number) && number > 0 ? number : undefined;
        const signal = abort.signal;
        const api = securityClient();
        const request = confirming
            ? api.GET(confirmEndpoint, { params: { query: { page, scope, session: reference ?? undefined } }, signal })
            : api.GET(endpoint, { params: { query: { page } }, signal });

        void request.then(({ data: result, response }) => {
            if (signal.aborted) return;
            if (result?.data) {
                setData(result.data);
                setStatus('ready');
            } else if (response.status === 401 || response.status === 423) {
                window.location.reload();
            } else {
                setStatus(response.status === 404 ? 'missing' : 'failed');
            }
        }).catch(() => {
            if (!signal.aborted) setStatus('failed');
        });
        return () => abort.abort();
    }, [attempt, confirming, reference, scope, search]);

    useEffect(() => {
        const element = dialog.current;
        if (!element || element.open) return;
        element.showModal();
        element.querySelector('a')?.focus();
        return () => element.close();
    }, [data]);

    async function revoke(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (readOnly || pending || (reference === null && scope !== 'others')) return;
        setPending(true);
        setMutationFailed(false);
        const body: RevokeBody = reference === null ? { scope: 'others', confirmed: true } : { session_reference: reference, confirmed: true };

        try {
            const { data: result, response } = await securityClient().DELETE(endpoint, { body, headers: securityWriteHeaders() });
            if (result?.data) {
                const removed = result.data.removed;
                if (removed) toast.success(t.removed(removed));
                else toast.info(t.unchanged);
                void navigate(path, { replace: true });
            } else if ([401, 419, 423].includes(response.status)) {
                window.location.reload();
            } else {
                setMutationFailed(true);
            }
        } catch {
            setMutationFailed(true);
        } finally {
            setPending(false);
        }
    }

    return <div className="profile-route">
        <div className="profile-route__account mx-auto grid w-full max-w-[61.75rem] gap-group">
            <Link reloadDocument to="/account/security" className="ui-button ui-button--back ui-button--md">
                <svg className="ui-icon ui-icon--md ui-button__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="m14 6-6 6 6 6" />
                </svg>
                <span className="ui-button__back-label">{t.back}</span>
            </Link>
            <header className="grid gap-field">
                <h1 className="ui-heading ui-heading--display">{t.title}</h1>
                <p className="ui-text ui-text--base ui-text--muted">{readOnly ? t.preview : t.description}</p>
            </header>
            {!data ? <div className="ds-card grid gap-action">
                <p role={status === 'loading' ? 'status' : 'alert'}>{status === 'loading' ? t.loading : status === 'missing' ? t.missing : t.failed}</p>
                {status === 'failed' && <Button variant="outline" onClick={() => { setStatus('loading'); setAttempt(attempt + 1); }}>{t.retry}</Button>}
                {status === 'missing' && confirming && <Link to={path} className="ui-button ui-button--outline">{t.cancel}</Link>}
            </div> : <>
                <section className="ds-card account-session-current" aria-labelledby="current-device-title">
                    <span className="account-security-feature__icon">
                        <svg viewBox="0 0 24 24" aria-hidden="true" className="ui-icon"><rect x="3" y="4" width="18" height="13" rx="2" /><path d="M8 21h8m-4-4v4" /></svg>
                    </span>
                    <div className="grid min-w-0 gap-field">
                        <h2 id="current-device-title" className="ui-heading ui-heading--label">{data.current_device}</h2>
                        <p className="ui-text ui-text--sm ui-text--muted">{t.stay}</p>
                    </div>
                    <Badge variant="success">{t.current}</Badge>
                </section>
                <section className="ds-card" aria-labelledby="other-devices-title">
                    <header className="account-session-header">
                        <h2 id="other-devices-title" className="ui-heading ui-heading--subsection">{t.others}</h2>
                        {!readOnly && data.has_others && <Link reloadDocument to={path + '/confirm?scope=others'} className="ui-button ui-button--outline ui-button--lg">{t.endOthers}</Link>}
                    </header>
                    <DeviceSessionsList showActions={!readOnly} data={data.sessions.length ? { rows: data.sessions.map((device) => ({
                        device: device.device,
                        active: t.active.replace(':time', () => device.active_at),
                        action: { href: path + '/confirm?' + new URLSearchParams({ session: device.reference }), label: t.endNamed.replace(':device', () => device.device), name: t.endOne },
                    })) } : { empty: t.empty }} />
                    {(data.previous_page !== null || data.next_page !== null) && <nav className="flex flex-wrap justify-end gap-action" aria-label={t.pages}>
                        {data.previous_page !== null && <Link className="ui-button ui-button--outline" to={path + '?page=' + data.previous_page}>{t.prev}</Link>}
                        {data.next_page !== null && <Link className="ui-button ui-button--outline" to={path + '?page=' + data.next_page}>{t.next}</Link>}
                    </nav>}
                </section>
                <p className="ui-text ui-text--sm ui-text--muted">{t.hint}</p>
            </>}
            {confirming && data && <dialog ref={dialog} className="ds-native-overlay" data-variant="confirm" aria-labelledby="confirm-device-session-title"
                aria-describedby="confirm-device-session-description" onCancel={(event) => { event.preventDefault(); if (!pending) void navigate(path, { replace: true }); }}>
                <header className="ds-overlay-header"><h2 id="confirm-device-session-title" className="ui-heading ui-heading--section">{t.confirm}</h2></header>
                <div className="ds-overlay-body">
                    <p id="confirm-device-session-description" className="ui-text ui-text--base ui-text--muted">{reference === null ? t.confirmOthers : t.confirmOne}</p>
                    {mutationFailed && <p className="ui-alert ui-alert--danger" role="alert">{t.confirmFailed}</p>}
                </div>
                <form className="ds-overlay-footer" onSubmit={revoke} aria-busy={pending}>
                    <Link to={path} replace className="ui-button ui-button--outline ui-button--lg">{t.cancel}</Link>
                    <button type="submit" disabled={pending} className="ui-button ui-button--destructive ui-button--lg">{reference === null ? t.endOthers : t.endOne}</button>
                </form>
            </dialog>}
        </div>
    </div>;
}
