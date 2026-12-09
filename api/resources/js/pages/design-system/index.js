import { enhanceOverlay } from '../../components/dialog.js';
import { ready } from '../../app.js';
import { clockFormatEvent } from '../../components/clock-format.js';
import { init as initListingPreview } from '../workspace/listings-preview.js';

const preferences = {
    appearance: 'theme',
    density: 'density',
    accent: 'accent',
    palette: 'palette',
};

function fitSectionLinks(root, sections) {
    const topbar = root.querySelector('[data-preview-topbar]');
    const links = topbar?.querySelector('[data-preview-inline-sections]');
    const actions = topbar?.querySelector('[data-preview-header-actions]');
    const trigger = actions?.querySelector('[data-preview-sections-trigger]');
    if (!links || !trigger || !sections?.showPopover || typeof ResizeObserver === 'undefined') return;

    const desktop = matchMedia('(width >= 64rem)');
    const sync = () => {
        const wasInline = topbar.hasAttribute('data-preview-sections-inline');
        // In inline mode the menu leaves the row and gives its space to the links.
        const menuSpace = wasInline ? 0 : trigger.getBoundingClientRect().width + (parseFloat(getComputedStyle(actions).columnGap) || 0);
        const first = links.firstElementChild?.getBoundingClientRect();
        const last = links.lastElementChild?.getBoundingClientRect();
        const required = first && last ? Math.max(first.right, last.right) - Math.min(first.left, last.left) : Infinity;
        const fits = desktop.matches && Math.ceil(required) <= Math.floor(links.clientWidth + menuSpace);
        if (fits === wasInline || (fits && (sections.matches(':popover-open') || document.activeElement === trigger))) return;

        const focusedLink = links.contains(document.activeElement);
        topbar.toggleAttribute('data-preview-sections-inline', fits);
        if (!fits && focusedLink) trigger.focus({ preventScroll: true });
    };
    const observer = new ResizeObserver(sync);
    observer.observe(topbar);
    observer.observe(links);
    desktop.addEventListener('change', sync);
    document.fonts?.ready.then(sync);
    sections.addEventListener('toggle', sync);
    trigger.addEventListener('blur', sync);
    sync();
}

function init() {
    const root = document.querySelector('[data-design-showcase]');
    if (!root) return;
    if (root.querySelector('[data-listing-preview]')) initListingPreview();

    if (typeof document.createElement('dialog').showModal === 'function') {
        root.querySelectorAll('[data-preview-overlay]').forEach((opener) => {
            opener.addEventListener('click', (event) => {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                const template = document.getElementById('preview-overlay-' + opener.dataset.previewOverlay);
                if (!template) return;
                event.preventDefault();
                const panel = template.content.firstElementChild.cloneNode(true);
                panel.dataset.overlaySize = opener.dataset.previewSize || 'md';
                const sizeField = panel.querySelector('[name="preview_overlay_size"]');
                if (sizeField) sizeField.value = panel.dataset.overlaySize;
                template.after(panel);
                enhanceOverlay(panel, opener);
            });
        });
    }

    const toastDemo = root.querySelector('#toast-examples');
    for (const opener of toastDemo?.querySelectorAll('[data-toast-demo]') || []) {
        const toast = document.getElementById(opener.dataset.toastDemo);
        if (!toast) continue;
        const action = toast.querySelector('[data-toast-action]');
        if (action) action.hidden = false;
        opener.addEventListener('click', event => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            toast.dispatchEvent(new CustomEvent('ui:toast-show', { detail: { opener } }));
        });
    }
    toastDemo?.querySelector('[data-toast-demo-stack]')?.addEventListener('click', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        for (const toast of toastDemo.querySelectorAll('[data-toast-stack-sample]')) {
            toast.dispatchEvent(new CustomEvent('ui:toast-show', { detail: { opener: event.currentTarget } }));
        }
    });
    toastDemo?.addEventListener('ui:toast-action', () => {
        const result = toastDemo.querySelector('[data-toast-demo-result]');
        result.hidden = false;
        result.textContent = result.dataset.actionResult;
    });

    const sections = root.querySelector('[data-preview-sections]');
    fitSectionLinks(root, sections);
    sections?.addEventListener('click', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (event.target instanceof Element && event.target.closest('a[href^="#"]')) sections.hidePopover();
    });

    const header = root.querySelector('[data-preview-header]');
    if (header && typeof ResizeObserver !== 'undefined') {
        const alignAnchors = () => document.documentElement.style.setProperty('--preview-header-height', header.offsetHeight + 'px');
        alignAnchors();
        new ResizeObserver(alignAnchors).observe(header);
    }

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

ready.then(init);
