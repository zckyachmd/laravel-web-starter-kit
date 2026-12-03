async function initializePageModules() {
    if (document.querySelector('[data-ui-select]')) {
        const { init } = await import('./modules/select.js');
        init();
    }

    if (document.querySelector('[data-design-showcase]')) {
        const { init } = await import('./modules/design-showcase.js');
        init();
    }
}

initializePageModules().catch((error) => console.error('Page module failed to initialize.', error));
