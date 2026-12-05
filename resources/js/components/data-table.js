function enhanceSelection(table) {
    const header = table.querySelector('[data-table-select-all]');
    if (!header) return;

    const form = document.getElementById(table.dataset.tableBulkForm);
    const submit = form?.querySelector('[data-table-bulk-submit]');
    const counter = form?.querySelector('[data-table-selection-count]');
    const initialCounter = counter?.textContent;
    const choices = [...table.querySelectorAll('input[data-table-row-choice]')]
        .filter((choice) => form && choice.form === form && !choice.matches(':disabled'));

    function sync() {
        const count = choices.filter((choice) => choice.checked).length;
        header.checked = count > 0 && count === choices.length;
        header.indeterminate = count > 0 && count < choices.length;
        if (submit) submit.disabled = count === 0;
        if (counter) {
            counter.textContent = count > 0
                ? counter.dataset.countTemplate.replace(':count', String(count))
                : initialCounter;
        }
    }

    header.hidden = false;
    header.disabled = choices.length === 0;
    header.addEventListener('change', () => {
        for (const choice of choices) choice.checked = header.checked;
        sync();
    });
    for (const choice of choices) choice.addEventListener('change', sync);
    window.addEventListener('pageshow', sync);
    sync();
}

function enhancePageSize(form) {
    const select = form.querySelector('select[data-table-page-size-select]');
    const fallback = form.querySelector('[data-table-page-size-fallback]');
    if (!select || !fallback || typeof form.requestSubmit !== 'function') return;

    let initialValue = select.value;
    window.addEventListener('pageshow', () => { initialValue = select.value; });
    select.addEventListener('change', () => {
        if (select.value !== initialValue) form.requestSubmit();
    });
    fallback.hidden = true;
}

function enhanceDetails(button) {
    const region = button.closest('.ds-table-region');
    const row = document.getElementById(button.getAttribute('aria-controls'));
    const fallback = button.parentElement.querySelector('[data-table-details-fallback]');
    if (!region || !row?.matches('tr[data-table-details-row]') || !region.contains(row) || !fallback) return;

    const content = row.querySelector('.ds-table__detail-content');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let expanded = !row.hidden;
    let motion;

    function toggle(nextExpanded) {
        if (nextExpanded === expanded) return;
        const style = content ? getComputedStyle(content) : null;
        const startOpacity = motion ? Number.parseFloat(style.opacity) : (expanded ? 1 : 0);
        const time = style?.getPropertyValue('--motion-fast').trim() ?? '';
        const duration = Number.parseFloat(time) * (time.endsWith('ms') ? 1 : 1000);
        const easing = style?.getPropertyValue('--ease-standard-token').trim() || 'ease-out';

        motion?.cancel();
        motion = null;
        if (!nextExpanded && row.contains(document.activeElement)) button.focus();
        expanded = nextExpanded;
        button.setAttribute('aria-expanded', String(expanded));
        row.toggleAttribute('inert', !expanded);
        if (expanded) {
            row.hidden = false;
            row.removeAttribute('aria-hidden');
        } else {
            row.setAttribute('aria-hidden', 'true');
        }

        // Fade only the detail content; do not animate table geometry or surrounding rows.
        if (reduceMotion.matches || !content?.animate || !Number.isFinite(duration) || duration <= 0) {
            row.hidden = !expanded;
            return;
        }

        const transition = content.animate([{ opacity: startOpacity }, { opacity: expanded ? 1 : 0 }], {
            duration, easing, fill: 'both',
        });
        motion = transition;
        transition.finished.then(() => {
            if (motion !== transition) return;
            row.hidden = !expanded;
            motion = null;
            transition.cancel();
        }, () => {});
    }

    reduceMotion.addEventListener('change', () => {
        if (!reduceMotion.matches || !motion) return;
        motion.cancel();
        motion = null;
        row.hidden = !expanded;
    });

    button.hidden = false;
    fallback.hidden = true;
    button.addEventListener('click', () => toggle(!expanded));
    const dismiss = (event) => {
        if (event.key !== 'Escape' || !expanded || event.defaultPrevented) return;
        event.preventDefault();
        toggle(false);
    };
    button.addEventListener('keydown', dismiss);
    row.addEventListener('keydown', dismiss);
}

function enhanceCompactFilters(toolbar) {
    const toggle = toolbar.querySelector('[data-table-filter-toggle]');
    const search = toolbar.querySelector('.ds-table-toolbar__search input');
    const panels = toggle.getAttribute('aria-controls').split(' ').map((id) => document.getElementById(id));
    const mobile = window.matchMedia('(width < 40rem)');

    function setExpanded(expanded) {
        if (!expanded && panels.some((panel) => panel.contains(document.activeElement))) toggle.focus();
        toggle.setAttribute('aria-expanded', String(expanded));
        toolbar.toggleAttribute('data-table-filters-collapsed', !expanded);
    }

    function syncViewport() {
        if (!mobile.matches && document.activeElement === toggle) search?.focus();
        toggle.hidden = !mobile.matches;
        toolbar.toggleAttribute('data-table-filters-mobile', mobile.matches);
        setExpanded(!mobile.matches || panels.some((panel) => panel.contains(document.activeElement)));
    }

    toggle.addEventListener('click', () => setExpanded(toggle.getAttribute('aria-expanded') === 'false'));
    toolbar.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || event.defaultPrevented || !mobile.matches
            || toggle.getAttribute('aria-expanded') !== 'true'
            || (event.target !== toggle && !panels.some((panel) => panel.contains(event.target)))) return;

        event.preventDefault();
        setExpanded(false);
    });
    mobile.addEventListener('change', syncViewport);
    syncViewport();
}

export function init() {
    document.querySelectorAll('[data-table-compact-filters]').forEach(enhanceCompactFilters);
    document.querySelectorAll('[data-table-details-toggle]').forEach(enhanceDetails);
    document.querySelectorAll('[data-table-bulk-form]').forEach(enhanceSelection);
    document.querySelectorAll('form[data-table-page-size]').forEach(enhancePageSize);
}
