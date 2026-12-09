import { Combobox } from '@base-ui/react/combobox';
import createClient from 'openapi-fetch';
import { useEffect, useState, type FormEvent } from 'react';
import type { paths } from '../../shared/api/generated/account-v1';
import { Button } from '../../shared/ui/button';
import { Select } from '../../shared/ui/select';
import { toast } from '../../shared/ui/sonner';
import { AccountNavigation } from '../profile/account-navigation';
import '../profile/profile-page.css';
import { ThemeOptions } from './theme-options';
import './preferences-page.css';

const copy = {
    en: { account: 'Account settings', description: 'Manage your profile, preferences, and account security.', profile: 'Profile', preferences: 'Preferences', security: 'Security', section: 'Account preferences', scope: 'Saved to your account and used when you sign in on another device.', locale: 'Language', timezone: 'Time zone', current: 'Current time in', default: 'Default', theme: 'Theme', hint: 'System follows this device’s theme.', inherited: 'App default', light: 'Light', dark: 'Dark', system: 'System', save: 'Save preferences', reset: 'Use app defaults', saved: 'Preferences saved.', restored: 'App defaults restored.', device: 'This device', deviceScope: 'Density and sidebar apply only to this browser.', density: 'Density', comfortable: 'Comfortable', compact: 'Compact', sidebar: 'Sidebar', expanded: 'Sidebar expanded', collapsed: 'Sidebar collapsed', loading: 'Loading preferences…', error: 'Could not load preferences.', retry: 'Try again', failed: 'Preferences could not be saved. Try again.', signIn: 'Sign in again', signInTab: 'Sign in again (opens a new tab)', expired: 'Your session has expired. Your changes are still here; sign in again with the same account, then return to this tab and save.', empty: 'No time zones found.' },
    id: { account: 'Pengaturan akun', description: 'Kelola profil, preferensi, dan keamanan akunmu.', profile: 'Profil', preferences: 'Preferensi', security: 'Keamanan', section: 'Preferensi akun', scope: 'Tersimpan di akun dan ikut saat kamu masuk di perangkat lain.', locale: 'Bahasa', timezone: 'Zona waktu', current: 'Waktu saat ini di', default: 'Bawaan', theme: 'Tema', hint: 'Sistem mengikuti tema perangkat ini.', inherited: 'Tema bawaan aplikasi', light: 'Terang', dark: 'Gelap', system: 'Sistem', save: 'Simpan preferensi', reset: 'Gunakan bawaan aplikasi', saved: 'Preferensi disimpan.', restored: 'Bawaan aplikasi dipulihkan.', device: 'Perangkat ini', deviceScope: 'Kepadatan dan sidebar hanya berlaku di browser ini.', density: 'Kepadatan', comfortable: 'Nyaman', compact: 'Ringkas', sidebar: 'Sidebar', expanded: 'Sidebar terbuka', collapsed: 'Sidebar diciutkan', loading: 'Memuat preferensi…', error: 'Preferensi belum bisa dimuat.', retry: 'Coba lagi', failed: 'Preferensi belum tersimpan. Coba lagi.', signIn: 'Masuk kembali', signInTab: 'Masuk kembali (terbuka di tab baru)', expired: 'Sesi berakhir. Perubahanmu masih ada. Masuk kembali dengan akun yang sama, lalu kembali ke tab ini dan simpan.', empty: 'Zona waktu tidak ditemukan.' },
} as const;
type Preferences = paths['/api/v1/account/preferences']['get']['responses'][200]['content']['application/json']['data'];
type Update = paths['/api/v1/account/preferences']['put'];
type Values = Update['requestBody']['content']['application/json'];
type ValidationErrors = Update['responses'][422]['content']['application/json']['errors'];
const fields = ['locale', 'timezone', 'appearance'] as const;
type Field = typeof fields[number];
type FieldErrors = Partial<Record<Field, string>>;
const errorIds = { locale: 'preferences-locale-error', timezone: 'preferences-timezone-error', appearance: 'preferences-appearance-error' } as const;

function fieldErrors(errors: ValidationErrors): FieldErrors {
    const result: FieldErrors = {};
    for (const field of fields) {
        const message = errors[field]?.[0];
        if (typeof message === 'string' && message.trim()) result[field] = message;
    }
    return result;
}
const client = () => createClient<paths>({ baseUrl: window.location.origin, credentials: 'same-origin', cache: 'no-store', redirect: 'error', headers: { Accept: 'application/json' } });
function stored(key: string) { try { return localStorage.getItem(key); } catch { return null; } }
function store(key: string, value: string) { try { localStorage.setItem(key, value); } catch { /* Keep the current document usable. */ } }

export function PreferencesPage({ language, showSecurity = false }: { language: 'en' | 'id'; showSecurity?: boolean }) {
    const t = copy[language];
    const [data, setData] = useState<Preferences | null>(null);
    const [values, setValues] = useState<Values>({ locale: null, timezone: null, appearance: null });
    const [state, setState] = useState<'loading' | 'ready' | 'error' | 'expired'>('loading');
    const [attempt, setAttempt] = useState(0);
    const [pending, setPending] = useState(false);
    const [errors, setErrors] = useState<FieldErrors>({});
    const [failure, setFailure] = useState<'failed' | 'expired'>();
    const [focusError, setFocusError] = useState<Field | 'expired'>();
    const [density, setDensity] = useState(() => stored('starter-kit:density') === 'compact' ? 'compact' : 'comfortable');
    const [collapsed, setCollapsed] = useState(() => stored('starter-kit:sidebar') === 'collapsed');
    useEffect(() => { document.documentElement.dataset.density = density; }, [density]);
    useEffect(() => {
        try { const message = sessionStorage.getItem('preferences-saved'); if (message) { sessionStorage.removeItem('preferences-saved'); toast.success(message === 'reset' ? t.restored : t.saved); } } catch { /* Storage may be unavailable. */ }
    }, [t]);
    useEffect(() => {
        const controller = new AbortController();
        void client().GET('/api/v1/account/preferences', { signal: controller.signal }).then(({ data: response, response: http }) => {
            if (controller.signal.aborted) return;
            if (response?.data) { setData(response.data); setValues({ locale: response.data.locale, timezone: response.data.timezone, appearance: response.data.appearance }); setState('ready'); }
            else setState(http.status === 401 ? 'expired' : 'error');
        }).catch(() => { if (!controller.signal.aborted) setState('error'); });
        return () => controller.abort();
    }, [attempt]);
    useEffect(() => {
        if (!focusError) return;
        const id = focusError === 'appearance' ? 'preferences-appearance-' + (values.appearance ?? 'light')
            : focusError === 'expired' ? 'preferences-session-error' : 'preferences-' + focusError;
        document.getElementById(id)?.focus();
        setFocusError(undefined);
    }, [focusError, values.appearance]);

    function change<FieldName extends Field>(field: FieldName, value: Values[FieldName]) {
        setValues((previous) => ({ ...previous, [field]: value }));
        setErrors((previous) => ({ ...previous, [field]: undefined }));
    }

    function expired() {
        setFailure('expired');
        setFocusError('expired');
    }

    async function save(next: Values, reset = false) {
        if (pending) return;
        setPending(true);
        setErrors({});
        setFailure(undefined);
        try {
            const csrf = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1];
            if (!csrf) { expired(); return; }
            const { response, error } = await client().PUT('/api/v1/account/preferences', { body: next, headers: { 'X-XSRF-TOKEN': decodeURIComponent(csrf) } });
            if (response.status === 204) {
                try { sessionStorage.setItem('preferences-saved', reset ? 'reset' : 'saved'); } catch { /* Reload still applies preferences. */ }
                window.location.reload();
            } else if (response.status === 401 || response.status === 419) {
                expired();
            } else if (response.status === 422 && error?.code === 'validation_failed' && 'errors' in error && error.errors) {
                const invalid = fieldErrors(error.errors);
                const first = fields.find((field) => invalid[field]);
                if (first) {
                    setErrors(invalid);
                    setFocusError(first);
                } else setFailure('failed');
            } else setFailure('failed');
        } catch {
            setFailure('failed');
        } finally {
            setPending(false);
        }
    }
    useEffect(() => {
        const update = () => setCollapsed(stored('starter-kit:sidebar') === 'collapsed');
        window.addEventListener('account-sidebar-change', update);
        return () => window.removeEventListener('account-sidebar-change', update);
    }, []);
    const zone = values.timezone ?? data?.defaults.timezone ?? 'UTC';
    const now = new Date();
    const localDay = new Intl.DateTimeFormat('en-GB', { timeZone: zone, day: 'numeric' }).format(now);
    const localMonth = new Intl.DateTimeFormat(language, { timeZone: zone, month: 'short' }).format(now);
    const localTime = new Intl.DateTimeFormat(language, { timeZone: zone, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(now).replace('.', ':');
    return <div className="profile-route"><div className="profile-route__account mx-auto grid w-full max-w-[61.75rem] gap-group" data-account-layout>
        <header className="grid justify-items-start gap-field text-start"><h1 className="ui-heading ui-heading--display">{t.account}</h1><p className="ui-text ui-text--base ui-text--muted">{t.description}</p></header>
        <AccountNavigation title={t.account} profile={t.profile} preferences={t.preferences} security={t.security} showSecurity={showSecurity} active="preferences" />
        <section className="ds-card account-preferences-card" aria-label={t.preferences}>
        {state !== 'ready' || !data ? <div className="account-preferences-fields"><p role="status">{state === 'loading' ? t.loading : t.error}</p>{state === 'expired' ? <a href="/login">{t.signIn}</a> : state === 'error' && <Button variant="outline" onClick={() => { setState('loading'); setAttempt(attempt + 1); }}>{t.retry}</Button>}</div> : <>
        <form onSubmit={(event: FormEvent) => { event.preventDefault(); void save(values); }}>
            <div className="account-preferences-fields grid gap-group"><header className="grid gap-field"><h2 className="ui-heading ui-heading--subsection">{t.section}</h2><p className="ui-text ui-text--sm ui-text--muted">{t.scope}</p></header>
            {failure === 'expired' ? <div id="preferences-session-error" role="alert" className="ui-alert ui-alert--danger preferences-session-error" tabIndex={-1}>
                <p>{t.expired}</p>
                <a href="/login" target="_blank" rel="noopener noreferrer" className="underline">{t.signInTab}</a>
            </div> : failure && <p role="alert" className="ui-alert ui-alert--danger">{t.failed}</p>}
            <div className="grid gap-group sm:grid-cols-2"><div className="grid min-w-0 content-start gap-field"><label className="ui-label" htmlFor="preferences-locale">{t.locale}</label><Select id="preferences-locale" name="locale" className="ui-select--lg" value={values.locale ?? ''} allowEmpty placeholder={`${t.default} · ${data.defaults.locale === 'id' ? 'Bahasa Indonesia' : 'English'}`} options={[{ value: 'en', label: 'English' }, { value: 'id', label: 'Bahasa Indonesia' }]} aria-invalid={Boolean(errors.locale)} aria-describedby={errors.locale ? errorIds.locale : undefined}
                onValueChange={(locale) => change('locale', locale === 'en' || locale === 'id' ? locale : null)} />
                {errors.locale && <p id={errorIds.locale} className="ui-text--sm text-danger" role="alert">{errors.locale}</p>}</div>
            <div className="grid min-w-0 content-start gap-field"><label className="ui-label" htmlFor="preferences-timezone">{t.timezone}</label><Combobox.Root items={data.timezones} value={values.timezone} onValueChange={(timezone) => change('timezone', timezone)}>
                <div className="preferences-timezone-control">
                    <svg className="preferences-timezone-control__icon ui-icon ui-icon--sm" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6" /><path d="m16 16 4 4" /></svg>
                    <Combobox.Input id="preferences-timezone" className="ui-select react-select__trigger ui-select--lg" placeholder={`${t.default} · ${data.defaults.timezone}`} aria-invalid={Boolean(errors.timezone) || undefined}
                        aria-describedby={errors.timezone ? errorIds.timezone + ' preferences-timezone-clock' : 'preferences-timezone-clock'} />
                    <Combobox.Trigger className="preferences-timezone-control__trigger" aria-label={t.timezone}>
                        <svg className="ui-icon ui-icon--sm" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                    </Combobox.Trigger>
                </div>
                <Combobox.Portal><Combobox.Positioner className="react-select__positioner" sideOffset={4}><Combobox.Popup className="react-select__popup"><Combobox.Empty>{t.empty}</Combobox.Empty><Combobox.List className="react-select__listbox">{(item: string) => <Combobox.Item key={item} value={item} className="react-select__option">{item}</Combobox.Item>}</Combobox.List></Combobox.Popup></Combobox.Positioner></Combobox.Portal>
            </Combobox.Root>{errors.timezone && <p id={errorIds.timezone} className="ui-text--sm text-danger" role="alert">{errors.timezone}</p>}
                <p id="preferences-timezone-clock" className="ui-text ui-text--sm ui-text--muted">{t.current} {zone}: <time dateTime={now.toISOString()}>{localDay} {localMonth}, {localTime}</time></p></div></div>
            <fieldset className="grid min-w-0 gap-action" aria-invalid={Boolean(errors.appearance) || undefined}
                aria-describedby={errors.appearance ? errorIds.appearance + ' preferences-theme-hint' : 'preferences-theme-hint'}><legend className="mb-field font-semibold">{t.theme}</legend><p id="preferences-theme-hint" className="ui-text ui-text--sm ui-text--muted">{t.hint} {values.appearance === null && `${t.inherited}: ${t[data.defaults.appearance]}.`}</p><ThemeOptions options={(['light', 'dark', 'system'] as const).map((theme) => ({ value: theme, label: t[theme], checked: values.appearance === theme, invalid: Boolean(errors.appearance) }))}
                errorId={errorIds.appearance} onChange={(appearance) => change('appearance', appearance)} />
                {errors.appearance && <p id={errorIds.appearance} className="ui-text--sm text-danger" role="alert">{errors.appearance}</p>}</fieldset></div>
            <div className="account-preferences-actions"><Button variant="ghost" className="ui-button--lg" disabled={pending} onClick={() => void save({ locale: null, timezone: null, appearance: null }, true)}>{t.reset}</Button><Button type="submit" className="ui-button--lg" disabled={pending}>{t.save}</Button></div>
        </form><section className="account-device-settings" aria-labelledby="device-title"><header className="grid gap-field"><h2 id="device-title" className="ui-heading ui-heading--label">{t.device}</h2><p className="ui-text ui-text--sm ui-text--muted">{t.deviceScope}</p></header><div className="account-device-controls"><label className="sr-only" htmlFor="preferences-density">{t.density}</label><Select id="preferences-density" name="density" className="ui-select--lg" value={density} placeholder={t.density} options={[{ value: 'comfortable', label: t.comfortable }, { value: 'compact', label: t.compact }]} onValueChange={(value) => { setDensity(value); document.documentElement.dataset.density = value; store('starter-kit:density', value); }} /><Button variant="outline" className="ui-button--lg" aria-label={t.sidebar} aria-pressed={collapsed} onClick={() => { const next = !collapsed; setCollapsed(next); store('starter-kit:sidebar', next ? 'collapsed' : 'expanded'); window.dispatchEvent(new Event('account-sidebar-change')); }}>
                    <svg viewBox="0 0 24 24" className="ui-icon ui-icon--md ui-button__icon" aria-hidden="true" focusable="false">
                        <rect x="3" y="5" width="18" height="14" rx="2" />
                        <path d="M9 5v14" />
                    </svg>
                    <span>{collapsed ? t.collapsed : t.expanded}</span>
                </Button></div></section></>}
        </section></div></div>;
}
