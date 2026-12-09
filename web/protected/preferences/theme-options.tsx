import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';

const themes = ['light', 'dark', 'system'] as const;
type Theme = typeof themes[number];
type Option = { value: Theme; label: string; checked: boolean; invalid: boolean };

function ThemeIcon({ value }: { value: Theme | 'check' }) {
    return (
        <svg viewBox="0 0 24 24" className={'ui-icon ui-icon--sm' + (value === 'check' ? ' account-theme-choice__check' : '')}
            aria-hidden="true" focusable="false">
            {value === 'light' && <>
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
            </>}
            {value === 'dark' && <path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z" />}
            {value === 'system' && <>
                <rect x="3" y="4" width="18" height="13" rx="2" />
                <path d="M8 21h8m-4-4v4" />
            </>}
            {value === 'check' && <path d="m5 12 4 4L19 6" />}
        </svg>
    );
}

export function ThemeOptions({ options, onChange, errorId }: { options: Option[]; onChange?: (theme: Theme) => void; errorId?: string }) {
    return (
        <div className="account-theme-options">
            {options.map(({ value, label, checked, invalid }) => (
                <label key={value} className="account-theme-choice" data-theme-choice={value}>
                    <input type="radio" id={'preferences-appearance-' + value} name="appearance" value={value}
                        className="sr-only ui-choice ui-choice--radio" checked={onChange ? checked : undefined}
                        defaultChecked={!onChange ? checked : undefined} onChange={onChange ? () => onChange(value) : undefined}
                        aria-invalid={invalid || undefined} aria-describedby={invalid ? errorId : undefined} />
                    <span className="account-theme-thumbnail" aria-hidden="true"><span /><span /></span>
                    <span className="account-theme-choice__label">
                        <ThemeIcon value={value} />
                        {label}
                        <ThemeIcon value="check" />
                    </span>
                </label>
            ))}
        </div>
    );
}

export function mountThemeOptions(element: HTMLElement) {
    const fallback = element.previousElementSibling;
    if (!fallback?.hasAttribute('data-preferences-theme-fallback') || fallback.contains(document.activeElement)) return;

    const options: Option[] = [];
    for (const value of themes) {
        const choice = fallback.querySelector('[data-theme-choice="' + value + '"]');
        const label = choice?.querySelector('.account-theme-choice__label')?.textContent?.trim();
        const input = choice?.querySelector<HTMLInputElement>('input[type=radio][name=appearance]');
        if (!input || !label || input.checked !== input.defaultChecked || input.value !== value) return;
        options.push({ value, label, checked: input.checked, invalid: input.getAttribute('aria-invalid') === 'true' });
    }

    const root = createRoot(element);
    flushSync(() => root.render(<ThemeOptions options={options} />));
    if (element.querySelectorAll('input[type=radio]').length !== themes.length) return;

    fallback.remove();
    element.classList.add('contents');
    element.hidden = false;
}
