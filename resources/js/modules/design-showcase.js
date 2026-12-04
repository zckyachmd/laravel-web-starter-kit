const preferences = {
    appearance: 'theme',
    density: 'density',
    accent: 'accent',
    palette: 'palette',
};

export function init() {
    const root = document.querySelector('[data-design-showcase]');
    if (!root) return;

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
