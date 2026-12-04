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

export function init() {
    document.querySelectorAll('[data-table-bulk-form]').forEach(enhanceSelection);
    document.querySelectorAll('form[data-table-page-size]').forEach(enhancePageSize);
}
