import { useEffect, useRef, useState } from 'react';
import { useLocation, useNavigate } from 'react-router';
import { Button, buttonVariants } from '../../shared/ui/button';
import { toast } from '../../shared/ui/sonner';
import { securityClient, securityWriteHeaders } from './security-api';
import './factor-confirmation-page.css';

const home = '/account/security';
const recovery = home + '/recovery-codes';
const copy = {
    en: {
        title: 'Recovery codes', description: 'Use one code if you can’t open your authenticator. Each code works once.',
        hidden: 'Hidden for your privacy', hint: 'Only reveal them when you need to save them again.', reveal: 'Reveal codes',
        close: 'Close', cancel: 'Cancel', copy: 'Copy codes', download: 'Download codes', copied: 'Recovery codes copied.',
        copyError: 'Could not copy the codes. You can still download them.',
        replace: 'Replace all codes', confirmTitle: 'Replace all recovery codes?',
        warning: 'Your old codes stop working immediately. Keep the new codes somewhere safe.',
        replaced: 'Codes replaced. Reveal the new set when you’re ready.',
        failed: 'This request could not be completed. Try again.',
    },
    id: {
        title: 'Kode pemulihan', description: 'Pakai satu kode jika tidak bisa membuka autentikator. Setiap kode hanya bisa digunakan sekali.',
        hidden: 'Disembunyikan demi privasi', hint: 'Tampilkan hanya saat kamu ingin menyimpannya ulang.', reveal: 'Tampilkan kode',
        close: 'Tutup', cancel: 'Batal', copy: 'Salin kode', download: 'Unduh kode', copied: 'Kode pemulihan disalin.',
        copyError: 'Kode belum bisa disalin. Kamu masih bisa mengunduhnya.',
        replace: 'Ganti semua kode', confirmTitle: 'Ganti semua kode pemulihan?',
        warning: 'Kode lama langsung tidak berlaku. Simpan kode baru di tempat yang aman.',
        replaced: 'Kode sudah diganti. Tampilkan kode baru saat kamu siap.',
        failed: 'Permintaan belum bisa diselesaikan. Coba lagi.',
    },
};

export function RecoveryPage({ language, replacing }: { language: 'id' | 'en'; replacing: boolean }) {
    const t = copy[language];
    const returnUrl = replacing ? recovery : home;
    const [codes, setCodes] = useState<string[]>();
    const [pending, setPending] = useState(false);
    const [failed, setFailed] = useState(false);
    const navigate = useNavigate();
    const replaced = useLocation().state?.recoveryReplaced === true;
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
        const hide = () => setCodes(undefined);
        const restore = (event: PageTransitionEvent) => { if (event.persisted) window.location.reload(); };
        window.addEventListener('pagehide', hide);
        window.addEventListener('pageshow', restore);
        return () => {
            window.removeEventListener('pagehide', hide);
            window.removeEventListener('pageshow', restore);
        };
    }, []);

    async function submit() {
        if (pending) return;
        setPending(true);
        setFailed(false);
        try {
            const client = securityClient();
            const headers = securityWriteHeaders();
            if (replacing) {
                const { response } = await client.POST('/api/v1/account/security/recovery/replace', { headers, body: { confirmed: true } });
                if (response.status === 204) {
                    setCodes(undefined);
                    toast.success(t.replaced);
                    void navigate(recovery, { replace: true, state: { recoveryReplaced: true } });
                } else if ([401, 419, 423].includes(response.status)) window.location.reload();
                else setFailed(true);
            } else {
                const { data, response } = await client.POST('/api/v1/account/security/recovery/reveal', { headers });
                if (data?.data.codes) {
                    setCodes(data.data.codes);
                    panel.current?.focus({ preventScroll: true });
                }
                else if ([401, 419, 423].includes(response.status)) window.location.reload();
                else setFailed(true);
            }
        } catch { setFailed(true); }
        finally { setPending(false); }
    }

    async function copyCodes() {
        if (!codes) return;
        try { await navigator.clipboard.writeText(codes.join('\n')); toast.success(t.copied); }
        catch { toast.error(t.copyError); }
    }

    function downloadCodes() {
        if (!codes) return;
        const url = URL.createObjectURL(new Blob([codes.join('\n') + '\n'], { type: 'text/plain' }));
        const link = document.createElement('a');
        link.href = url;
        link.download = 'recovery-codes.txt';
        link.click();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    const confirm = replacing;
    const outline = buttonVariants('outline') + ' ui-button--lg';
    return <dialog ref={dialog} className="ds-native-overlay factor-confirmation" data-variant={confirm ? 'confirm' : 'modal'}
        data-size={confirm ? undefined : 'lg'} aria-labelledby="recovery-react-title" aria-describedby="recovery-react-description"
        onCancel={(event) => { event.preventDefault(); if (!pending) window.location.assign(returnUrl); }}>
        <div ref={panel} className="ds-overlay-panel" aria-busy={pending} data-account-security-dialog data-factor-confirmation-panel tabIndex={-1}>
            <header className="ds-overlay-header">
                <h2 id="recovery-react-title" className="ui-heading ui-heading--section">{confirm ? t.confirmTitle : t.title}</h2>
            </header>
            <div className="ds-overlay-body grid gap-group">
                <p id="recovery-react-description" className="ui-text ui-text--muted">{confirm ? t.warning : t.description}</p>
                {failed && <p role="alert" className="ui-alert ui-alert--danger">{t.failed}</p>}
                {!confirm && (codes ? <>
                    <ul className="grid grid-cols-2 gap-action rounded-control border border-border p-group font-mono text-sm" aria-label={t.title}>
                        {codes.map((code) => <li className="break-all" key={code}>{code}</li>)}
                    </ul>
                    <div className="grid grid-cols-2 gap-action">
                        <Button variant="outline" className="ui-button--lg" onClick={() => void copyCodes()}>{t.copy}</Button>
                        <Button variant="outline" className="ui-button--lg" onClick={downloadCodes}>{t.download}</Button>
                    </div>
                </> : <div className="grid gap-field rounded-control border border-border p-group">
                    <h3 className="ui-heading ui-heading--label">{t.hidden}</h3>
                    <p className="ui-text ui-text--sm ui-text--muted">{replaced ? t.replaced : t.hint}</p>
                </div>)}
            </div>
            <footer className="ds-overlay-footer">
                <a className={outline} href={returnUrl} aria-disabled={pending || undefined} onClick={(event) => { if (pending) event.preventDefault(); }}>{confirm ? t.cancel : t.close}</a>
                {confirm ? <button type="button" className="ui-button ui-button--destructive ui-button--lg" disabled={pending} onClick={() => void submit()}>{t.replace}</button>
                    : codes ? <a className={buttonVariants('ghost') + ' ui-button--lg'} href={recovery + '/replace'}>{t.replace}</a>
                        : <Button className="ui-button--lg" disabled={pending} onClick={() => void submit()}>{t.reveal}</Button>}
            </footer>
        </div>
    </dialog>;
}
