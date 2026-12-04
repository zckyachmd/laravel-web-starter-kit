const breakpoint = '(max-width: 63.9375rem)';

export function init() {
    const root = document.querySelector('[data-app-shell]');
    if (!root) return;

    const drawer = root.querySelector('#workspace-navigation');
    const command = root.querySelector('#workspace-command');
    const collapse = root.querySelector('[data-shell-collapse]');
    const search = command.querySelector('[data-shell-search]');
    const empty = command.querySelector('[data-shell-empty]');
    const items = [...command.querySelectorAll('li')];
    const mobile = window.matchMedia(breakpoint);
    const openers = new WeakMap();
    const supportsDialog = typeof drawer.showModal === 'function';

    root.dataset.shellReady = '';
    collapse.hidden = false;
    collapse.addEventListener('click', () => {
        const collapsed = root.toggleAttribute('data-shell-collapsed');
        collapse.setAttribute('aria-expanded', String(!collapsed));
    });

    function updateResults() {
        const terms = search.value.trim().toLocaleLowerCase().split(/\s+/);
        let visibleCount = 0;
        for (const item of items) {
            const label = item.textContent.toLocaleLowerCase();
            item.hidden = !terms.every((term) => label.includes(term));
            if (!item.hidden) visibleCount++;
        }
        empty.hidden = visibleCount !== 0;
    }

    function activeLinks() {
        return items.filter((item) => !item.hidden).map((item) => item.querySelector('a'));
    }

    function openDialog(dialog, opener) {
        if (dialog.open) return;
        openers.set(dialog, opener);
        if (dialog === command) {
            search.value = '';
            updateResults();
        }
        dialog.showModal();
    }

    if (supportsDialog) {
        root.dataset.shellDialogReady = '';
        const triggers = [...root.querySelectorAll('[data-shell-open]')];
        for (const trigger of triggers) {
            trigger.hidden = false;
            trigger.addEventListener('click', () => {
                const dialog = trigger.dataset.shellOpen === drawer.id ? drawer : command;
                openDialog(dialog, trigger);
            });
        }

        for (const dialog of [drawer, command]) {
            dialog.addEventListener('close', () => {
                const opener = openers.get(dialog);
                if (opener instanceof HTMLElement && opener.getClientRects().length) opener.focus();
                else if (dialog === drawer && !mobile.matches) collapse.focus();
            });
        }
        mobile.addEventListener('change', () => {
            if (!mobile.matches && drawer.open) drawer.close();
        });
        search.addEventListener('input', updateResults);
        command.addEventListener('keydown', (event) => {
            if (!['ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) return;
            const links = activeLinks();
            if (!links.length) return;
            const index = links.indexOf(document.activeElement);
            if (document.activeElement === search && event.key === 'Enter') {
                event.preventDefault();
                links[0].click();
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                if (document.activeElement !== search && index < 0) return;
                const target = index < 0 ? (event.key === 'ArrowDown' ? 0 : links.length - 1) : index + (event.key === 'ArrowDown' ? 1 : -1);
                event.preventDefault();
                (links[target] ?? search).focus();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (!(event.metaKey || event.ctrlKey) || event.altKey || event.shiftKey || event.key.toLowerCase() !== 'k' || drawer.open) return;
            event.preventDefault();
            if (command.open) command.close();
            else openDialog(command, document.activeElement);
        });
    }

    const appearance = root.querySelector('[data-preview-appearance-control]');
    if (appearance && root.hasAttribute('data-app-shell-preview')) {
        const documentRoot = document.documentElement;
        const reset = root.querySelector('[data-preview-appearance-reset]');
        const set = (value) => {
            if (!['system', 'light', 'dark'].includes(value)) return;
            documentRoot.dataset.theme = value;
            appearance.value = value;
            try {
                window.localStorage.setItem('starter-kit:appearance', value);
            } catch {
                // Current document still uses the selected appearance.
            }
        };
        appearance.value = documentRoot.dataset.theme ?? 'system';
        appearance.addEventListener('change', () => set(appearance.value));
        reset.addEventListener('click', () => {
            appearance.value = 'system';
            appearance.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    for (const utility of root.querySelectorAll('.app-shell-utility')) {
        utility.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !utility.open) return;
            event.stopPropagation();
            utility.open = false;
            utility.querySelector('summary').focus();
        });
    }
}
