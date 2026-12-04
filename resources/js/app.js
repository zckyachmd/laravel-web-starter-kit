async function initializePage() {
    const controls = [];
    if (document.querySelector('[data-ui-toast]')) {
        controls.push(import('./components/toast.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-ui-avatar-image]')) {
        controls.push(import('./components/avatar.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-ui-select]')) {
        controls.push(import('./components/select.js').then(({ init }) => init()));
    }
    if (document.querySelector('.ui-button')) {
        controls.push(import('./components/button-press.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-ui-password]')) {
        controls.push(import('./components/input-password.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-ui-tooltip]')) {
        controls.push(import('./components/tooltip.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-listing-menu]')) {
        controls.push(import('./components/action-menu.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-table-bulk-form], [data-table-page-size], [data-table-details-toggle], [data-table-compact-filters]')) {
        controls.push(import('./components/data-table.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-ui-time-input]')) {
        controls.push(import('./components/time-picker.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-ui-date-launch]')) {
        controls.push(import('./components/date-picker.js').then(({ init }) => init()));
    }
    if (document.querySelector('.ds-column-filter')) {
        controls.push(import('./components/column-filter.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-listing-overlay], [data-preview-overlay]')) {
        controls.push(import('./components/dialog.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-app-shell]')) {
        controls.push(import('./components/app-shell.js').then(({ init }) => init()));
    }
    if (document.querySelector('[data-app-shell] [data-listing-preview]')) {
        controls.push(import('./pages/design-system/listings-preview.js').then(({ init }) => init()));
    }
    await Promise.all(controls);

    if (document.querySelector('[data-design-showcase]')) {
        const { init } = await import('./pages/design-system/index.js');
        init();
    }
}

initializePage().catch((error) => console.error('Page behavior failed to initialize.', error));
