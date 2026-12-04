import { clockFormatEvent } from '../components/clock-format.js';

const preferences = {
    appearance: 'theme',
    density: 'density',
    accent: 'accent',
    palette: 'palette',
};

export function init() {
    const root = document.querySelector('[data-design-showcase]');
    if (!root) return;

    const entries = [...root.querySelectorAll('[data-catalog-entry]')];
    const openLinkedEntry = () => {
        const id = location.hash.slice(1);
        const entry = entries.find((candidate) => candidate.id === id);
        if (entry) entry.open = true;
    };
    openLinkedEntry();
    window.addEventListener('hashchange', openLinkedEntry);
    for (const entry of entries) {
        const copy = entry.querySelector('[data-catalog-copy]');
        const snippet = entry.querySelector('[data-catalog-snippet]');
        const status = entry.querySelector('[data-catalog-copy-status]');
        copy.hidden = false;
        copy.addEventListener('click', async () => {
            status.hidden = false;
            try {
                await navigator.clipboard.writeText(snippet.textContent);
                status.textContent = status.dataset.copied;
            } catch {
                const range = document.createRange();
                range.selectNodeContents(snippet);
                const selection = window.getSelection();
                selection?.removeAllRanges();
                selection?.addRange(range);
                status.textContent = status.dataset.selectManually;
            }
        });
    }

    const appearanceLink = root.querySelector('[data-preview-appearance]');
    const details = root.querySelector('#preview-preferences');
    appearanceLink?.addEventListener('click', () => {
        if (details) details.open = true;
    });

    const clockButtons = [...root.querySelectorAll('[data-clock-format]')];
    function syncClockButtons() {
        for (const button of clockButtons) {
            button.setAttribute('aria-pressed', String(button.dataset.clockFormat === document.documentElement.dataset.clock));
        }
    }

    syncClockButtons();
    for (const button of clockButtons) {
        button.addEventListener('click', () => {
            const format = button.dataset.clockFormat;
            if (format === document.documentElement.dataset.clock) return;
            document.documentElement.dataset.clock = format;
            syncClockButtons();
            document.dispatchEvent(new Event(clockFormatEvent));
            try {
                window.localStorage.setItem('starter-kit:clock', format);
            } catch {
                // The preview still works for this visit when browser storage is unavailable.
            }
        });
    }

    for (const [preference, attribute] of Object.entries(preferences)) {
        const select = root.querySelector(`[data-showcase-preference="${preference}"]`);
        if (!select) continue;

        select.value = document.documentElement.dataset[attribute] || select.options[0]?.value || '';
        select.dispatchEvent(new Event('change', { bubbles: true }));
        select.addEventListener('change', () => {
            if (![...select.options].some((option) => option.value === select.value)) return;

            document.documentElement.dataset[attribute] = select.value;
            try {
                window.localStorage.setItem(`starter-kit:${preference}`, select.value);
            } catch {
                // The preview still works for this visit when browser storage is unavailable.
            }
        });
    }
}
