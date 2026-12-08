import { init as initShell } from './admin/shell.js';

initShell();

if (document.querySelector('[data-shell-brand-image]')) {
    import('./admin/brand-mark.js').then(({ init }) => init());
}
