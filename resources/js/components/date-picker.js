const dateLength = 10;
const dayCount = (date) => civilDate(date.getUTCFullYear(), date.getUTCMonth() + 1, 0).getUTCDate();
const dateKey = (date) => date.toISOString().slice(0, dateLength);
const monthKey = (date) => dateKey(date).slice(0, 7);

function civilDate(year, month, day) {
    const date = new Date(0);
    date.setUTCFullYear(year, month, day);
    return date;
}

function parse(date) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) return null;
    const [year, month, day] = date.split('-').map(Number);
    if (year < 1) return null;
    const value = civilDate(year, month - 1, day);
    return dateKey(value) === date ? value : null;
}

function shiftDay(date, offset) {
    return civilDate(date.getUTCFullYear(), date.getUTCMonth(), date.getUTCDate() + offset);
}

function shiftMonth(date, offset) {
    const month = civilDate(date.getUTCFullYear(), date.getUTCMonth() + offset, 1);
    return civilDate(month.getUTCFullYear(), month.getUTCMonth(), Math.min(date.getUTCDate(), dayCount(month)));
}

function localToday() {
    const now = new Date();
    return civilDate(now.getFullYear(), now.getMonth(), now.getDate());
}

function initialize(control) {
    const input = control.querySelector('[data-ui-date-native]');
    const trigger = control.querySelector('[data-ui-date-launch]');
    const dialog = control.querySelector('[data-ui-date-dialog]');
    if (!input || !trigger || !dialog || typeof dialog.showModal !== 'function') return;

    const label = document.getElementById(input.id + '-picker-label');
    const summary = trigger.querySelector('[data-ui-date-value]');
    const feedback = dialog.querySelector('[data-ui-date-feedback]');
    const invalid = control.querySelector('[data-ui-date-invalid]');
    const month = dialog.querySelector('[data-ui-date-month]');
    const week = dialog.querySelector('[data-ui-date-week]');
    const days = dialog.querySelector('[data-ui-date-days]');
    const prev = dialog.querySelector('[data-ui-date-prev]');
    const next = dialog.querySelector('[data-ui-date-next]');
    const todayButton = dialog.querySelector('[data-ui-date-today]');
    const time = dialog.querySelector('[data-ui-date-time]');
    const locale = document.documentElement.lang || 'en';
    const describes = input.getAttribute('aria-describedby') || '';
    const monthFormat = new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric', timeZone: 'UTC' });
    const dayFormat = new Intl.DateTimeFormat(locale, { dateStyle: 'full', timeZone: 'UTC' });
    const shortFormat = new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeZone: 'UTC' });
    const weekNarrow = new Intl.DateTimeFormat(locale, { weekday: 'narrow', timeZone: 'UTC' });
    const weekFull = new Intl.DateTimeFormat(locale, { weekday: 'long', timeZone: 'UTC' });
    const dayNumber = new Intl.NumberFormat(locale, { useGrouping: false });
    const weekOffset = 1; // Monday. The headings and keyboard row boundaries share this ordering.
    const probe = input.cloneNode();
    probe.removeAttribute('name');
    probe.removeAttribute('form');
    probe.removeAttribute('id');
    const earliest = input.min.slice(0, dateLength) || '0001-01-01';
    const latest = input.max.slice(0, dateLength) || '9999-12-31';
    let selected;
    let view;
    let today;
    let cursor;
    let cleared;

    function describeError(message = '') {
        invalid.hidden = !message;
        invalid.textContent = message;
        const messageIds = [describes, message ? invalid.id : ''].filter(Boolean).join(' ');
        if (messageIds) trigger.setAttribute('aria-describedby', messageIds);
        else trigger.removeAttribute('aria-describedby');
        if (message || input.getAttribute('aria-invalid') === 'true') trigger.setAttribute('aria-invalid', 'true');
        else trigger.removeAttribute('aria-invalid');
    }

    function showValue() {
        const day = parse(input.value.slice(0, dateLength));
        const clock = input.value.split('T')[1];
        summary.textContent = day ? [shortFormat.format(day), clock].filter(Boolean).join(' · ') : trigger.dataset.emptyLabel;
    }

    function within(key) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(key) || key < earliest || key > latest) return false;
        if (time) return true; // DateTime boundaries within that day are checked against the full value at Apply.
        probe.value = key;
        return probe.validity.valid;
    }

    function cursorButton() {
        return days.querySelector('button[tabindex="0"]');
    }

    function render(focusDay = false) {
        month.textContent = monthFormat.format(view);
        prev.disabled = monthKey(view) <= earliest.slice(0, 7);
        next.disabled = monthKey(view) >= latest.slice(0, 7);
        todayButton.disabled = !within(dateKey(today));

        const first = civilDate(view.getUTCFullYear(), view.getUTCMonth(), 1);
        const prefix = (first.getUTCDay() - weekOffset + 7) % 7;
        const count = dayCount(view);
        const target = cursor && within(dateKey(cursor)) && monthKey(cursor) === monthKey(view)
            ? dateKey(cursor) : null;
        const fragment = document.createDocumentFragment();
        let firstEnabled;
        let current;
        for (let row = 0; row < Math.ceil((prefix + count) / 7); row += 1) {
            const line = document.createElement('tr');
            for (let column = 0; column < 7; column += 1) {
                const index = row * 7 + column - prefix + 1;
                const cell = document.createElement('td');
                if (index >= 1 && index <= count) {
                    const date = shiftDay(first, index - 1);
                    const key = dateKey(date);
                    const isSelected = selected && dateKey(selected) === key;
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.uiDateDay = key;
                    button.textContent = dayNumber.format(index);
                    button.setAttribute('aria-label', dayFormat.format(date));
                    button.tabIndex = -1;
                    button.disabled = !within(key);
                    if (key === dateKey(today)) button.setAttribute('aria-current', 'date');
                    cell.setAttribute('aria-selected', String(Boolean(isSelected)));
                    if (isSelected) button.setAttribute('data-selected', '');
                    if (!button.disabled && !firstEnabled) firstEnabled = button;
                    if (key === target) current = button;
                    cell.append(button);
                }
                line.append(cell);
            }
            fragment.append(line);
        }
        const tabbable = current || firstEnabled;
        if (tabbable) {
            tabbable.tabIndex = 0;
            cursor = parse(tabbable.dataset.uiDateDay);
        }
        days.replaceChildren(fragment);
        if (focusDay) (cursorButton() || dialog.querySelector('[data-ui-date-cancel]')).focus();
    }

    function choose(date) {
        selected = date;
        cursor = date;
        view = date;
        cleared = false;
        feedback.textContent = '';
        render(true);
    }

    function position() {
        dialog.style.removeProperty('inset');
        dialog.style.removeProperty('margin');
        if (window.innerWidth < 640) return;
        const anchor = trigger.getBoundingClientRect();
        const popup = dialog.getBoundingClientRect();
        const below = anchor.bottom + 8;
        const above = anchor.top - popup.height - 8;
        const top = below + popup.height <= window.innerHeight - 8 ? below : above;
        if (top < 8) return;
        const leading = getComputedStyle(trigger).direction === 'rtl' ? anchor.right - popup.width : anchor.left;
        const left = Math.min(Math.max(8, leading), window.innerWidth - popup.width - 8);
        dialog.style.inset = top + 'px auto auto ' + left + 'px';
        dialog.style.margin = '0';
    }

    function changeMonth(offset) {
        const nextView = shiftMonth(view, offset);
        const key = monthKey(nextView);
        if (key < earliest.slice(0, 7) || key > latest.slice(0, 7)) return;
        view = nextView;
        cursor = nextView;
        render();
        position();
    }

    for (let index = 0; index < 7; index += 1) {
        const day = civilDate(2024, 0, 7 + weekOffset + index);
        const cell = document.createElement('th');
        cell.scope = 'col';
        cell.textContent = weekNarrow.format(day);
        cell.setAttribute('aria-label', weekFull.format(day));
        week.append(cell);
    }

    trigger.addEventListener('click', () => {
        if (input.matches(':disabled') || input.readOnly || dialog.open) return;
        today = localToday();
        selected = parse(input.value.slice(0, dateLength));
        const key = dateKey(today);
        const startingDay = key < earliest ? parse(earliest) : key > latest ? parse(latest) : today;
        view = selected || startingDay || today;
        cursor = view;
        cleared = false;
        if (time) time.value = input.value.split('T')[1] || '';
        feedback.textContent = '';
        try {
            dialog.showModal();
        } catch {
            control.removeAttribute('data-ui-date-enhanced');
            input.removeAttribute('aria-hidden');
            input.removeAttribute('tabindex');
            if (label) label.htmlFor = input.id;
            trigger.hidden = true;
            input.focus();
            return;
        }
        render(true);
        position();
    });
    prev.addEventListener('click', () => changeMonth(-1));
    next.addEventListener('click', () => changeMonth(1));
    todayButton.addEventListener('click', () => choose(today));
    days.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-ui-date-day]');
        if (button && !button.disabled) choose(parse(button.dataset.uiDateDay));
    });
    days.addEventListener('keydown', (event) => {
        const key = event.target.dataset.uiDateDay;
        if (!key) return;
        const date = parse(key);
        const rtl = getComputedStyle(dialog).direction === 'rtl';
        const cellIndex = (date.getUTCDay() - weekOffset + 7) % 7;
        const dayOffsets = { Left: rtl ? 1 : -1, Right: rtl ? -1 : 1, Up: -7, Down: 7 };
        let candidate;
        if (event.key.startsWith('Arrow') && event.key.slice(5) in dayOffsets) candidate = shiftDay(date, dayOffsets[event.key.slice(5)]);
        else if (event.key === 'PageUp' || event.key === 'PageDown') candidate = shiftMonth(date, (event.key === 'PageUp' ? -1 : 1) * (event.shiftKey ? 12 : 1));
        else if (event.key === 'Home' || event.key === 'End') candidate = shiftDay(date, event.key === 'Home' ? -cellIndex : 6 - cellIndex);
        if (!candidate) return;
        event.preventDefault();
        if (!within(dateKey(candidate))) return;
        cursor = candidate;
        view = candidate;
        render(true);
        position();
    });

    dialog.querySelector('[data-ui-date-clear]')?.addEventListener('click', () => {
        selected = null;
        cleared = true;
        if (time) time.value = '';
        feedback.textContent = '';
        render();
    });
    dialog.querySelector('[data-ui-date-cancel]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-ui-date-apply]').addEventListener('click', () => {
        if (!selected && !cleared) {
            feedback.textContent = feedback.dataset.chooseDay;
            return;
        }
        if (selected && time && !time.value) {
            feedback.textContent = feedback.dataset.chooseTime;
            time.focus();
            return;
        }
        probe.value = selected ? dateKey(selected) + (time ? 'T' + time.value : '') : '';
        if (!probe.validity.valid) {
            feedback.textContent = probe.validationMessage;
            return;
        }
        if (input.value !== probe.value) {
            input.value = probe.value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        dialog.close();
    });
    dialog.addEventListener('close', () => trigger.focus({ preventScroll: true }));

    input.addEventListener('input', () => {
        showValue();
        describeError();
    });
    input.addEventListener('invalid', (event) => {
        if (!control.hasAttribute('data-ui-date-enhanced')) return;
        event.preventDefault();
        describeError(input.validationMessage);
        if (!document.activeElement?.matches('[data-ui-date-launch][aria-invalid="true"]')) trigger.focus();
    });
    input.form?.addEventListener('reset', () => requestAnimationFrame(() => {
        showValue();
        describeError();
    }));

    showValue();
    describeError();
    control.setAttribute('data-ui-date-enhanced', '');
    input.setAttribute('aria-hidden', 'true');
    input.tabIndex = -1;
    if (label) label.htmlFor = trigger.id;
    trigger.hidden = false;
}

export function init() {
    for (const control of document.querySelectorAll('.ui-date-picker__control')) initialize(control);
}
