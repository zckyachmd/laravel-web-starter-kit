import Alpine from 'alpinejs';

const choices = {
    appearance: ['system', 'light', 'dark'],
    density: ['comfortable', 'compact'],
    accent: ['zinc', 'blue', 'violet', 'green', 'amber'],
};

function readPreference(name, fallback) {
    try {
        const value = window.localStorage.getItem(`starter-kit:${name}`);

        return choices[name].includes(value) ? value : fallback;
    } catch {
        return fallback;
    }
}

function writePreference(name, value) {
    try {
        window.localStorage.setItem(`starter-kit:${name}`, value);
    } catch {
        // The showcase still works for this visit when browser storage is unavailable.
    }
}

Alpine.data('designShowcase', () => ({
    appearance: readPreference('appearance', 'system'),
    density: readPreference('density', 'comfortable'),
    accent: readPreference('accent', 'zinc'),

    init() {
        this.apply();
    },

    apply() {
        const root = document.documentElement;

        root.dataset.theme = this.appearance;
        root.dataset.density = this.density;
        root.dataset.accent = this.accent;
    },

    setAppearance(value) {
        if (!choices.appearance.includes(value)) return;

        this.appearance = value;
        writePreference('appearance', value);
        this.apply();
    },

    setDensity(value) {
        if (!choices.density.includes(value)) return;

        this.density = value;
        writePreference('density', value);
        this.apply();
    },

    setAccent(value) {
        if (!choices.accent.includes(value)) return;

        this.accent = value;
        writePreference('accent', value);
        this.apply();
    },
}));

Alpine.start();
