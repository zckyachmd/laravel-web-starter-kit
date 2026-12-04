async function initializePage() {
    if (document.querySelector('[data-ui-select]')) {
        const { init } = await import('./components/select.js');
        init();
    }

    if (document.querySelector('[data-design-showcase]')) {
        const { init } = await import('./modules/design-showcase.js');
        init();
    }
}

initializePage().catch((error) => console.error('Page behavior failed to initialize.', error));
