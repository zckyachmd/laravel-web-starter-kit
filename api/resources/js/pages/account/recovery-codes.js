import { dismissToast, showToast } from '../../components/toast.js';

for (const section of document.querySelectorAll('[data-recovery-list]')) {
    const copy = section.querySelector('[data-recovery-copy]');
    const download = section.querySelector('[data-recovery-download]');
    const status = section.querySelector('[data-recovery-status]');
    const values = section.querySelector('[data-recovery-values]');
    const caption = section.querySelector('figcaption');
    const feedback = [...section.querySelectorAll('[data-ui-toast]')];

    function notify(attribute, opener) {
        const notice = feedback.find((toast) => toast.hasAttribute(attribute));
        for (const toast of feedback) {
            if (toast !== notice) dismissToast(toast);
        }
        showToast(notice, opener);
    }

    addEventListener('pagehide', () => {
        values?.replaceChildren();
        if (copy) copy.hidden = true;
        if (download) download.hidden = true;
        if (status) status.hidden = false;
    }, { once: true });

    const text = () => [...values.querySelectorAll('code')].map((code) => code.textContent).join('\n');

    if (copy && navigator.clipboard?.writeText) {
        if (caption) copy.prepend(values.querySelector('code'));
        copy.hidden = false;
        copy.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(text());
                notify('data-recovery-copied', copy);
            } catch {
                if (caption && values.querySelector('code')) {
                    const range = document.createRange();
                    range.selectNodeContents(values.querySelector('code'));
                    window.getSelection()?.removeAllRanges();
                    window.getSelection()?.addRange(range);
                }
                notify('data-recovery-copy-failed', copy);
            }
        });
    }

    if (download) {
        download.hidden = false;
        download.addEventListener('click', () => {
            const url = URL.createObjectURL(new Blob([text() + '\n'], { type: 'text/plain;charset=utf-8' }));
            const anchor = document.createElement('a');
            anchor.href = url;
            anchor.download = 'recovery-codes.txt';
            anchor.click();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
            notify('data-recovery-download-started', download);
        });
    }
}

const zoom = document.querySelector('[data-authenticator-zoom]');
if (zoom) {
    const figure = zoom.closest('figure');
    zoom.addEventListener('click', () => {
        zoom.setAttribute('aria-pressed', String(figure.toggleAttribute('data-authenticator-enlarged')));
        zoom.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    });
    zoom.hidden = false;
}

const enrollment = document.querySelector('[data-authenticator-activation]');
const activate = document.querySelector('[data-authenticator-activate]');
if (enrollment && activate) {
    const stored = enrollment.elements.namedItem('stored');
    if (stored instanceof HTMLInputElement) {
        const sync = () => { activate.disabled = !stored.checked; };
        stored.addEventListener('change', sync);
        sync();
    }
}

addEventListener('pagehide', () => {
    for (const content of document.querySelectorAll('[data-authenticator-sensitive]')) {
        content.replaceChildren();
    }
}, { once: true });
