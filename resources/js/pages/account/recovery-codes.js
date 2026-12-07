for (const section of document.querySelectorAll('[data-recovery-list]')) {
    const copy = section.querySelector('[data-recovery-copy]');
    const download = section.querySelector('[data-recovery-download]');
    const status = section.querySelector('[data-recovery-status]');
    addEventListener('pagehide', () => {
        section.querySelector('[data-recovery-values]')?.replaceChildren();
        if (copy) copy.hidden = true;
        if (download) download.hidden = true;
        if (status) {
            status.hidden = false;
            status.textContent = section.dataset.revealCleared;
        }
    }, { once: true });

    const text = () => [...section.querySelectorAll('[data-recovery-values] code')]
        .map((code) => code.textContent).join('\n');

    if (copy && navigator.clipboard?.writeText) {
        copy.hidden = false;
        copy.addEventListener('click', async () => {
            status.hidden = false;
            try {
                await navigator.clipboard.writeText(text());
                status.textContent = section.dataset.copySuccess;
            } catch {
                status.textContent = section.dataset.copyFailure;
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
        });
    }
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
