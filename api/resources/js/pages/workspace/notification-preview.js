const storageKey = 'starter-kit:preview-notifications-read:v1';

export function init() {
    const menu = document.querySelector('[data-preview-notifications]');
    if (!menu) return;

    const summary = menu.querySelector('summary');
    const indicator = summary.querySelector('.app-shell-notification-menu__indicator');
    const heading = menu.querySelector('[data-notification-heading]');
    const status = menu.querySelector('[data-notification-status]');
    const markAll = menu.querySelector('[data-notification-mark-all]');
    const entries = [...menu.querySelectorAll('[data-notification-id]')];
    const read = new Set();
    try {
        const saved = JSON.parse(window.localStorage.getItem(storageKey) ?? '[]');
        if (Array.isArray(saved)) {
            for (const row of entries) {
                if (saved.includes(row.dataset.notificationId)) read.add(row.dataset.notificationId);
            }
        }
    } catch {
        // The preview still works in memory when browser storage is unavailable.
    }

    function render() {
        const unread = entries.length - read.size;
        for (const row of entries) {
            const seen = read.has(row.dataset.notificationId);
            row.querySelector('.app-shell-notification__unread').hidden = seen;
        }
        if (indicator) indicator.hidden = unread === 0;
        summary.setAttribute('aria-label', summary.dataset.notificationLabel
            + (unread ? ' · ' + menu.dataset.unreadMessage : ''));
        markAll.disabled = unread === 0;
    }

    function persist() {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify([...read]));
        } catch {
            // Keep the in-memory state if the browser cannot save it.
        }
    }

    markAll.addEventListener('click', () => {
        for (const row of entries) read.add(row.dataset.notificationId);
        persist();
        render();
        heading.focus({ preventScroll: true });
        status.textContent = menu.dataset.allReadMessage;
    });

    markAll.hidden = entries.length === 0;
    render();
}
