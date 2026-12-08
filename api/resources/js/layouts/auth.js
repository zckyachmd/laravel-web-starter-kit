import { initAppearance } from '../components/appearance.js';

const preferences = document.querySelector('[data-auth-preferences]');
if (preferences) {
    initAppearance(preferences);
    const language = preferences.querySelector('[data-auth-language]');
    const summary = language?.querySelector('summary');

    document.addEventListener('click', (event) => {
        if (language?.open && !language.contains(event.target)) language.open = false;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !language?.open) return;
        language.open = false;
        if (language.contains(document.activeElement)) summary.focus();
    });
}
