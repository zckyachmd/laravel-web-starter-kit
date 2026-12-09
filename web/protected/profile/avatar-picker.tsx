import { useEffect, useRef, useState, type FormEvent } from 'react';
import type { paths } from '../../shared/api/generated/avatar-v1';
import { Button } from '../../shared/ui/button';
import './avatar-picker.css';

type Avatar = NonNullable<paths['/api/v1/account/avatar']['post']['responses'][200]['content']['application/json']['data']['avatar_url']> | null;
type Copy = {
    title: string; current: string; description: string; file: string; hint: string; save: string; saving: string;
    remove: string; confirmTitle: string; confirmNote: string; cancel: string; updated: string;
    removed: string; correct: string; expired: string; forbidden: string; unavailable: string;
    limited: string; refresh: string; failed: string;
};

const copy = {
    en: {
        title: 'Manage photo',
        current: 'Current profile photo', description: 'Choose a profile photo. Only you can access the original image.',
        file: 'Profile photo', hint: 'JPG, PNG or WebP. Up to 2 MB, 64–2,048 pixels per side.',
        save: 'Save photo', saving: 'Saving photo…', remove: 'Remove photo', confirmTitle: 'Remove your profile photo?',
        confirmNote: 'Your initials will appear instead. To use this photo again, you’ll need to upload it.',
        cancel: 'Cancel', updated: 'Profile photo updated.', removed: 'Profile photo removed.',
        correct: 'Choose a valid JPG, PNG or WebP photo within the stated size and dimensions.',
        expired: 'Your session ended. Sign in again before trying.', forbidden: 'This account cannot change its photo right now.',
        unavailable: 'Photo management is unavailable.', limited: 'Too many attempts. Wait a minute and try again.',
        refresh: 'Refresh the page to renew your session before trying again.', failed: 'The photo could not be saved. Check the current photo before trying again.',
    },
    id: {
        title: 'Kelola foto',
        current: 'Foto profil saat ini', description: 'Pilih foto profil. Hanya kamu yang bisa mengakses gambar aslinya.',
        file: 'Foto profil', hint: 'JPG, PNG, atau WebP. Maks. 2 MB, 64–2.048 piksel per sisi.',
        save: 'Simpan foto', saving: 'Menyimpan foto…', remove: 'Hapus foto', confirmTitle: 'Hapus foto profil?',
        confirmNote: 'Inisialmu akan tampil sebagai gantinya. Untuk menggunakan foto ini lagi, unggah ulang fotonya.',
        cancel: 'Batal', updated: 'Foto profil diperbarui.', removed: 'Foto profil dihapus.',
        correct: 'Pilih foto JPG, PNG, atau WebP dengan ukuran dan dimensi sesuai ketentuan.',
        expired: 'Sesi berakhir. Masuk kembali sebelum mencoba.', forbidden: 'Akun ini belum bisa mengubah foto saat ini.',
        unavailable: 'Pengelolaan foto tidak tersedia.', limited: 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.',
        refresh: 'Muat ulang halaman untuk memperbarui sesi sebelum mencoba lagi.', failed: 'Foto gagal disimpan. Periksa foto saat ini sebelum mencoba lagi.',
    },
} satisfies Record<'en' | 'id', Copy>;

type Props = { language: 'en' | 'id'; name: string; avatar: Avatar; onChanged: (avatar: Avatar) => void; isOpen?: boolean; onOpenChange?: (open: boolean) => void };

function showAvatarDialog(panel: HTMLDialogElement) {
    panel.showModal();
    panel.querySelector<HTMLElement>('[data-avatar-dialog-panel]')?.focus();
}

export function AvatarPicker({ language, name, avatar, onChanged, isOpen, onOpenChange }: Props) {
    const text = copy[language];
    const dialog = useRef<HTMLDialogElement>(null);
    const [confirming, setConfirming] = useState(false);
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState('');
    const [file, setFile] = useState<File>();
    const initials = name.trim().split(/\s+/).slice(0, 2).map((part) => Array.from(part)[0] ?? '').join('').toUpperCase();

    useEffect(() => {
        const panel = dialog.current;
        if (isOpen && panel && !panel.open) {
            showAvatarDialog(panel);
        } else if (isOpen === false && panel?.open) {
            panel.close();
        }
    }, [isOpen]);

    async function request(method: 'POST' | 'DELETE', body?: FormData): Promise<Avatar | undefined> {
        const csrf = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1];
        if (!csrf) { setMessage(text.refresh); return; }
        setBusy(true);
        try {
            const response = await fetch('/api/v1/account/avatar', {
                method, credentials: 'same-origin', cache: 'no-store', redirect: 'error',
                headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf) }, body,
            });
            if (!response.ok) {
                setMessage(response.status === 401 ? text.expired : response.status === 403 ? text.forbidden
                    : response.status === 404 || response.status === 405 ? text.unavailable
                        : response.status === 419 ? text.refresh : response.status === 422 ? text.correct
                            : response.status === 429 ? text.limited : text.failed);
                return;
            }
            const result = await response.json() as paths['/api/v1/account/avatar']['post']['responses'][200]['content']['application/json'];
            onChanged(result.data.avatar_url);
            setMessage(method === 'POST' ? text.updated : text.removed);
            setConfirming(false);
            setFile(undefined);
            return result.data.avatar_url;
        } catch {
            setMessage(text.failed);
        } finally {
            setBusy(false);
        }
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!file || busy) return;
        const body = new FormData();
        body.set('photo', file);
        void request('POST', body);
    }

    function open() {
        setMessage('');
        setConfirming(false);
        if (onOpenChange) onOpenChange(true);
        else if (dialog.current) showAvatarDialog(dialog.current);
    }

    return <>
        <Button variant="outline" className="ui-button--lg" onClick={open}>{text.title}</Button>
        <dialog ref={dialog} className="ds-native-overlay avatar-picker" data-variant={confirming ? 'confirm' : 'modal'}
            onClose={() => { if (isOpen) onOpenChange?.(false); }}
            onCancel={(event) => { if (busy) event.preventDefault(); }}
            aria-labelledby="avatar-picker-title" aria-describedby="avatar-picker-description">
            <div className="ds-overlay-panel" data-avatar-dialog-panel tabIndex={-1}>
            <div className="ds-overlay-header"><h2 id="avatar-picker-title" className="ui-heading ui-heading--subsection">{confirming ? text.confirmTitle : text.title}</h2>
                <Button variant="ghost" className="ui-button--icon ui-button--sm"
                    aria-label={language === 'id' ? 'Tutup dialog' : 'Close dialog'} disabled={busy}
                    onClick={() => dialog.current?.close()}>
                    <svg className="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
                </Button>
            </div>
            <div className="ds-overlay-body grid gap-group">
                <p id="avatar-picker-description" className="ui-text ui-text--sm ui-text--muted">{confirming ? text.confirmNote : text.description}</p>
                {!confirming && <>
                    <div className="flex flex-wrap items-center gap-group">
                        <span role="img" aria-label={name} className="ui-avatar ui-avatar--lg"><span aria-hidden="true">{initials}</span>
                            {avatar && <img src={avatar} alt="" aria-hidden="true" />}</span>
                        <div className="grid gap-field"><h3 className="ui-heading ui-heading--label">{text.current}</h3>
                            {avatar && <Button variant="ghost" className="text-danger" disabled={busy} onClick={() => setConfirming(true)}>{text.remove}</Button>}</div>
                    </div>
                    <form id="avatar-picker-form" className="grid gap-field" onSubmit={submit}>
                        <label className="ui-label" htmlFor="avatar-picker-file">{text.file}</label>
                        <input id="avatar-picker-file" name="photo" type="file" className="ui-input ui-input--lg ui-file-input" accept="image/jpeg,image/png,image/webp" required
                            aria-describedby="avatar-picker-hint" disabled={busy} onChange={(event) => setFile(event.currentTarget.files?.[0])} />
                        <p id="avatar-picker-hint" className="ui-text ui-text--sm ui-text--muted">{text.hint}</p>
                    </form>
                </>}
                {message && <p role="status" aria-live="polite" className="ui-text">{message}</p>}
            </div>
            <footer className="ds-overlay-footer flex flex-wrap justify-end gap-action">
                <Button variant="outline" className="ui-button--lg" disabled={busy} onClick={() => confirming ? setConfirming(false) : dialog.current?.close()}>{text.cancel}</Button>
                {confirming
                    ? <Button variant="outline" className="ui-button--lg" disabled={busy} onClick={() => void request('DELETE')}>{text.remove}</Button>
                    : <Button type="submit" form="avatar-picker-form" className="ui-button--lg" disabled={busy || !file}>{busy ? text.saving : text.save}</Button>}
            </footer>
            </div>
        </dialog>
    </>;
}
