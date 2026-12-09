import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Button, buttonVariants } from '../../shared/ui/button';
import { Input } from '../../shared/ui/input';
import { securityWriteHeaders } from './security-api';
import './factor-confirmation-page.css';

const home = '/account/security';
const copy = {
    en: {
        title: 'Add a passkey', name: 'Passkey name', placeholder: 'e.g. Personal laptop',
        description: 'Give this passkey a name you’ll recognize. Then follow your browser or device’s instructions to save it.',
        fallback: 'If you cancel or the prompt doesn’t appear, you can try again. Your existing sign-in methods still work.',
        cancel: 'Cancel', next: 'Continue on device', waiting: 'Follow the prompt to save your passkey.',
        invalid: 'Enter a name for this passkey.',
        cancelled: 'No passkey was added. Try again when your device is ready.',
        expired: 'Your session needs confirmation. Reopen setup to continue.',
        failed: 'Could not add the passkey. Try again.',
        unavailable: 'Passkeys aren’t available on this address.',
        unsupported: 'This browser doesn’t support passkey setup.',
        rate: 'Too many attempts. Wait a minute before trying again.',
    },
    id: {
        title: 'Tambahkan passkey', name: 'Nama passkey', placeholder: 'Contoh: Laptop pribadi',
        description: 'Beri nama yang mudah dikenali. Setelah lanjut, ikuti petunjuk browser atau perangkat untuk menyimpan passkey.',
        fallback: 'Kalau konfirmasi dibatalkan atau tidak muncul, coba lagi. Metode masuk lain tetap bisa dipakai.',
        cancel: 'Batal', next: 'Lanjut ke perangkat', waiting: 'Ikuti petunjuk untuk menyimpan passkey.',
        invalid: 'Isi nama passkey.',
        cancelled: 'Belum ada passkey yang ditambahkan. Coba lagi saat perangkat siap.',
        expired: 'Sesi perlu dikonfirmasi kembali. Buka ulang penyiapan untuk melanjutkan.',
        failed: 'Passkey belum bisa ditambahkan. Coba lagi.',
        unavailable: 'Passkey tidak tersedia di alamat ini.',
        unsupported: 'Browser ini tidak mendukung penyiapan passkey.',
        rate: 'Terlalu banyak percobaan. Tunggu satu menit sebelum mencoba lagi.',
    },
};

type Feedback = 'waiting' | 'cancelled' | 'expired' | 'failed' | 'unavailable' | 'unsupported' | 'rate';

export function PasskeySetupPage({ language, optionsUrl, storeUrl, originAllowed }: {
    language: 'en' | 'id'; optionsUrl: string; storeUrl: string; originAllowed: boolean;
}) {
    const t = copy[language];
    const dialog = useRef<HTMLDialogElement>(null);
    const panel = useRef<HTMLDivElement>(null);
    const attempt = useRef<AbortController | null>(null);
    const [pending, setPending] = useState(false);
    const [feedback, setFeedback] = useState<Feedback>();
    const [nameError, setNameError] = useState<string>();
    const available = window.isSecureContext && originAllowed && optionsUrl && storeUrl;
    const supported = typeof window.PublicKeyCredential?.parseCreationOptionsFromJSON === 'function'
        && typeof window.PublicKeyCredential?.prototype?.toJSON === 'function'
        && typeof navigator.credentials?.create === 'function';
    const status = !available ? 'unavailable' : !supported ? 'unsupported' : feedback;

    useEffect(() => {
        const element = dialog.current;
        if (!element || element.open) return;
        element.showModal();
        panel.current?.focus({ preventScroll: true });
        return () => {
            attempt.current?.abort();
            element.close();
        };
    }, []);

    async function register(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!available || !supported || attempt.current) return;
        const name = event.currentTarget.elements.namedItem('name');
        if (!(name instanceof HTMLInputElement)) return;
        const label = name.value.trim();
        if (!label) {
            setNameError(t.invalid);
            setFeedback(undefined);
            name.focus();
            return;
        }

        const controller = new AbortController();
        attempt.current = controller;
        setPending(true);
        setNameError(undefined);
        setFeedback('waiting');
        try {
            const headers = { Accept: 'application/json', ...securityWriteHeaders() };
            const options = { headers, credentials: 'same-origin', cache: 'no-store', redirect: 'error', signal: controller.signal } as const;
            const offered = await fetch(optionsUrl, options);
            if (handleStatus(offered)) return;
            const data: { options: PublicKeyCredentialCreationOptionsJSON } = await offered.json();
            const credential = await navigator.credentials.create({
                publicKey: PublicKeyCredential.parseCreationOptionsFromJSON(data.options),
                signal: controller.signal,
            });
            if (!(credential instanceof PublicKeyCredential)) {
                setFeedback('cancelled');
                return;
            }
            const response = await fetch(storeUrl, {
                ...options, method: 'POST', headers: { ...headers, 'Content-Type': 'application/json' },
                body: JSON.stringify({ name: label, credential: credential.toJSON() }),
            });
            if (response.status === 422) {
                const failure: { errors?: { name?: string[] } } = await response.json();
                const message = failure.errors?.name?.[0];
                if (message) {
                    setNameError(message);
                    setFeedback(undefined);
                    name.focus();
                    return;
                }
                throw new Error();
            }
            if (handleStatus(response)) return;
            const result: { status?: string; id?: string } = await response.json();
            if (result.status !== 'passkey-registered' || typeof result.id !== 'string') throw new Error();
            window.location.replace(home + '#passkeys-title');
        } catch (error) {
            if (controller.signal.aborted) return;
            const reason = error instanceof Error ? error.name : '';
            setFeedback(reason === 'NotAllowedError' || reason === 'AbortError' ? 'cancelled'
                : reason === 'SecurityError' ? 'unavailable' : 'failed');
        } finally {
            attempt.current = null;
            if (!controller.signal.aborted) setPending(false);
        }
    }

    function handleStatus(response: Response) {
        if (response.status === 429) setFeedback('rate');
        else if ([401, 419, 423].includes(response.status)) setFeedback('expired');
        else if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) throw new Error();
        else return false;
        return true;
    }

    return <dialog ref={dialog} className="ds-native-overlay factor-confirmation" data-variant="modal" data-size="lg"
        aria-labelledby="passkey-setup-title" aria-describedby="passkey-setup-description"
        onCancel={(event) => {
            event.preventDefault();
            if (!attempt.current) window.location.replace(home);
        }}>
        <div ref={panel} className="ds-overlay-panel" data-account-security-dialog data-factor-confirmation-panel tabIndex={-1}>
            <header className="ds-overlay-header">
                <h2 id="passkey-setup-title" className="ui-heading ui-heading--section">{t.title}</h2>
            </header>
            <div className="ds-overlay-body grid gap-group">
                <p className="ui-text ui-text--muted" id="passkey-setup-description">{t.description}</p>
                <form className="auth-form" id="react-account-passkey-registration" onSubmit={(event) => void register(event)}>
                    <div className="auth-field">
                        <label className="ui-label" htmlFor="react-passkey-name">{t.name}</label>
                        <Input id="react-passkey-name" name="name" required maxLength={100} autoComplete="off" readOnly={pending}
                            placeholder={t.placeholder} aria-invalid={nameError ? true : undefined}
                            aria-describedby={nameError ? 'react-passkey-name-error' : undefined}
                            onChange={() => setNameError(undefined)}
                            onInvalid={(event) => {
                                if (!event.currentTarget.validity.valueMissing) return;
                                event.preventDefault();
                                setNameError(t.invalid);
                                setFeedback(undefined);
                                event.currentTarget.focus();
                            }} />
                        {nameError && <p id="react-passkey-name-error" className="ui-text--sm text-danger" role="alert">{nameError}</p>}
                    </div>
                </form>
                {status === 'waiting' ? <p className="auth-factor-feedback" role="status">{t.waiting}</p>
                    : status && <p className="ui-alert ui-alert--danger" role="alert">{t[status]}</p>}
                <p className="ui-text ui-text--sm ui-text--muted">{t.fallback}</p>
            </div>
            <footer className="ds-overlay-footer">
                <a href={home} className={buttonVariants('outline') + ' ui-button--lg'} aria-disabled={pending || undefined}
                    onClick={(event) => { if (attempt.current) event.preventDefault(); }}>{t.cancel}</a>
                <Button type="submit" form="react-account-passkey-registration" className="ui-button--lg"
                    disabled={!available || !supported || pending}>{t.next}</Button>
            </footer>
        </div>
    </dialog>;
}
