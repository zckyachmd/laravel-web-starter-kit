import { useEffect, useRef, useState } from 'react';
import type { paths } from '../../shared/api/generated/account-v1';
import { buttonVariants } from '../../shared/ui/button';
import { securityClient } from './security-api';
import './factor-confirmation-page.css';

const endpoint = '/api/v1/account/security/confirmation';
const back = '/account/security';
type Confirmation = paths[typeof endpoint]['get']['responses'][200]['content']['application/json']['data'];
type Factor = Confirmation['factor'];

const copy = {
    en: {
        cancel: 'Cancel', loading: 'Checking security settings…', unavailable: 'This security method is no longer available.',
        remove: 'Remove', removeTitle: 'Remove this passkey?',
        removeNote: (name: string) => `“${name}” can no longer be used to sign in to this account. Other sign-in methods remain available.`,
        disable: 'Turn off two-factor authentication', disableTitle: 'Turn off two-factor authentication?',
        disableNote: 'Password sign-in will no longer require a code. Your old recovery codes will no longer work.',
    },
    id: {
        cancel: 'Batal', loading: 'Memeriksa pengaturan keamanan…', unavailable: 'Metode keamanan ini sudah tidak tersedia.',
        remove: 'Hapus', removeTitle: 'Hapus passkey ini?',
        removeNote: (name: string) => `“${name}” tidak bisa dipakai lagi untuk masuk ke akun ini. Metode masuk lain tetap tersedia.`,
        disable: 'Nonaktifkan verifikasi dua langkah', disableTitle: 'Matikan verifikasi dua langkah?',
        disableNote: 'Masuk dengan kata sandi tidak lagi meminta kode autentikator. Kode pemulihan lama tidak bisa dipakai.',
    },
};

export function FactorConfirmationPage({ language, factor, passkeyId, csrfToken }: {
    language: 'en' | 'id'; factor: Factor; passkeyId?: string; csrfToken?: string;
}) {
    const t = copy[language];
    const [data, setData] = useState<Confirmation>();
    const [unavailable, setUnavailable] = useState(false);
    const dialog = useRef<HTMLDialogElement>(null);
    const panel = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const controller = new AbortController();
        void securityClient().GET(endpoint, { params: { query: { factor, passkey_id: passkeyId } }, signal: controller.signal })
            .then(({ data: result, response }) => {
                if (controller.signal.aborted) return;
                if (result?.data?.factor === factor && /^\/[^/\\]/.test(result.data.action) && !result.data.action.includes('\\')) setData(result.data);
                else if ([401, 423].includes(response.status)) window.location.reload();
                else setUnavailable(true);
            }).catch(() => { if (!controller.signal.aborted) setUnavailable(true); });
        return () => controller.abort();
    }, [factor, passkeyId]);

    useEffect(() => {
        const element = dialog.current;
        if (!data || !element || element.open) return;
        element.showModal();
        panel.current?.focus({ preventScroll: true });
        return () => element.close();
    }, [data]);

    if (!data) return <div className="ds-card">
        <p role={unavailable ? 'alert' : 'status'}>{unavailable ? t.unavailable : t.loading}</p>
        {unavailable && <a className={buttonVariants('outline')} href={back}>{t.cancel}</a>}
    </div>;

    const passkey = data.factor === 'passkey';
    return <dialog ref={dialog} className="ds-native-overlay factor-confirmation" data-variant="confirm"
        aria-labelledby="factor-confirm-title" aria-describedby="factor-confirm-description"
        onCancel={(event) => { event.preventDefault(); window.location.assign(back); }}>
        <div ref={panel} className="ds-overlay-panel" data-account-security-dialog data-factor-confirmation-panel tabIndex={-1}>
            <header className="ds-overlay-header">
                <h2 id="factor-confirm-title" className="ui-heading ui-heading--section">{passkey ? t.removeTitle : t.disableTitle}</h2>
            </header>
            <div className="ds-overlay-body">
                <p id="factor-confirm-description" className="ui-text">{passkey ? t.removeNote(data.name ?? '') : t.disableNote}</p>
            </div>
            <footer className="ds-overlay-footer">
                <a className={buttonVariants('outline') + ' ui-button--lg'} href={back}>{t.cancel}</a>
                <form method="post" action={data.action}>
                    <input type="hidden" name="_token" value={csrfToken ?? ''} />
                    <input type="hidden" name="_method" value="DELETE" />
                    <input type="hidden" name="confirmed" value="1" />
                    <button type="submit" className="ui-button ui-button--destructive ui-button--lg" disabled={!csrfToken}>{passkey ? t.remove : t.disable}</button>
                </form>
            </footer>
        </div>
    </dialog>;
}
