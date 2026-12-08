import { enhanceSelect, refreshSelect } from './select.js';
import { observePanel, positionPanel } from './anchored-panel.js';
import { clockFormatEvent, formatClock, localClock } from './clock-format.js';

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

function localToday(now = new Date()) {
    return civilDate(now.getFullYear(), now.getMonth(), now.getDate());
}

function initialize(control) {
    const input = control.querySelector('[data-ui-date-native]');
    const trigger = control.querySelector('[data-ui-date-launch]');
    const dialog = control.querySelector('[data-ui-date-dialog]');
    if (!input || !trigger || !dialog || typeof dialog.showPopover !== 'function') return;

    const label = document.getElementById(input.id + '-picker-label');
    const summaryDate = trigger.querySelector('[data-ui-date-date-text]');
    const summaryTime = trigger.querySelector('[data-ui-date-time-text]');
    const feedback = dialog.querySelector('[data-ui-date-feedback]');
    const invalid = control.querySelector('[data-ui-date-invalid]');
    const month = dialog.querySelector('[data-ui-date-month]');
    const monthSelect = dialog.querySelector('[data-ui-date-month-select]');
    const year = dialog.querySelector('[data-ui-date-year]');
    const week = dialog.querySelector('[data-ui-date-week]');
    const days = dialog.querySelector('[data-ui-date-days]');
    const prev = dialog.querySelector('[data-ui-date-prev]');
    const next = dialog.querySelector('[data-ui-date-next]');
    const clearButton = dialog.querySelector('[data-ui-date-clear]');
    const applyButton = dialog.querySelector('[data-ui-date-apply]');
    const todayButton = dialog.querySelector('[data-ui-date-today]');
    const time = dialog.querySelector('[data-ui-date-time]');
    const scrollBody = dialog.querySelector('[data-ui-date-scroll]');
    const actions = dialog.querySelector('[data-ui-date-actions]');
    const isOpen = () => dialog.matches(':popover-open');
    const panelOptions = {
        overlapWhenCramped: true,
        allowBoundaryOverlapWhenCramped: true,
        minimumRoom: () => actions.scrollHeight + 2 * (days.querySelector('button')?.offsetHeight || 32) + 16,
        // The outer panel no longer scrolls, so measure its uncut content explicitly.
        contentHeight: () => scrollBody.scrollHeight + actions.scrollHeight
            + actions.offsetHeight - actions.clientHeight + dialog.offsetHeight - dialog.clientHeight,
        onAnchorHidden: () => { if (isOpen()) dialog.hidePopover(); },
    };
    function placeCalendar() {
        positionPanel(trigger, dialog, panelOptions);
        // Preserve a reachable calendar even when the footer buttons wrap at text zoom.
        const room = Number.parseFloat(dialog.style.maxBlockSize);
        actions.style.maxBlockSize = Number.isFinite(room) ? Math.max(1, Math.floor(room * 0.45)) + 'px' : '';
    }
    const currentClock = (current) => {
        const step = Number(time.step || 60);
        return localClock(current, {
            seconds: time.step === 'any' || step % 60 !== 0 || time.value.length > 5,
            fractional: step % 1 !== 0 || time.value.includes('.'),
        });
    };
    const locale = document.documentElement.lang || 'en';
    const describes = input.getAttribute('aria-describedby') || '';
    const monthFormat = new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric', timeZone: 'UTC' });
    const monthName = new Intl.DateTimeFormat(locale, { month: 'long', timeZone: 'UTC' });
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
    let stopTracking;
    const firstYear = Number(earliest.slice(0, 4));
    const lastYear = Number(latest.slice(0, 4));
    let yearBlock;
    const yearFormat = new Intl.NumberFormat(locale, { useGrouping: false });

    function renderYears(currentYear) {
        const block = Math.floor(currentYear / 20) * 20;
        const changed = block !== yearBlock;
        if (changed) {
            yearBlock = block;
            const first = Math.max(firstYear, block);
            const last = Math.min(lastYear, block + 19);
            const options = [];
            const range = (from, through) => yearFormat.format(from) + '–' + yearFormat.format(through);
            if (first > firstYear) {
                options.push(new Option(range(Math.max(firstYear, block - 20), first - 1), first - 1));
            }
            for (let value = first; value <= last; value += 1) {
                options.push(new Option(yearFormat.format(value), value));
            }
            if (last < lastYear) {
                options.push(new Option(range(last + 1, Math.min(lastYear, block + 39)), last + 1));
            }
            year.replaceChildren(...options);
        }
        year.value = currentYear;
        refreshSelect(year, changed);
    }
    for (let index = 0; index < 12; index += 1) {
        monthSelect.add(new Option(monthName.format(civilDate(2026, index, 1)), index));
    }
    enhanceSelect(monthSelect.closest('[data-ui-select]'));
    enhanceSelect(year.closest('[data-ui-select]'));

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
        summaryDate.textContent = day ? shortFormat.format(day) : trigger.dataset.emptyLabel;
        summaryTime.hidden = !day || !clock;
        summaryTime.textContent = day && clock ? ' · ' + formatClock(clock, { seconds: time.step === 'any' || Number(time.step || 60) % 60 !== 0 || clock.length > 5 }) : '';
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
        if (clearButton) clearButton.hidden = !input.value || cleared;
        renderYears(view.getUTCFullYear());
        monthSelect.value = view.getUTCMonth();
        for (const option of monthSelect.options) {
            const key = monthKey(civilDate(view.getUTCFullYear(), Number(option.value), 1));
            option.disabled = key < earliest.slice(0, 7) || key > latest.slice(0, 7);
        }
        refreshSelect(monthSelect);
        prev.disabled = monthKey(view) <= earliest.slice(0, 7);
        next.disabled = monthKey(view) >= latest.slice(0, 7);
        const instant = new Date();
        const key = dateKey(localToday(instant));
        if (time) probe.value = key + 'T' + currentClock(instant);
        todayButton.disabled = !within(key) || (time && !probe.validity.valid);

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
                const date = shiftDay(first, index - 1);
                const key = dateKey(date);
                const outsideMonth = index < 1 || index > count;
                const isSelected = selected && dateKey(selected) === key;
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.uiDateDay = key;
                button.textContent = dayNumber.format(date.getUTCDate());
                if (outsideMonth) button.dataset.outsideMonth = '';
                button.setAttribute('aria-label', dayFormat.format(date));
                button.tabIndex = -1;
                button.disabled = !within(key);
                if (key === dateKey(today)) button.setAttribute('aria-current', 'date');
                cell.setAttribute('aria-selected', String(Boolean(isSelected)));
                if (isSelected) button.setAttribute('data-selected', '');
                if (!outsideMonth && !button.disabled && !firstEnabled) firstEnabled = button;
                if (key === target) current = button;
                cell.append(button);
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

    function changeView(nextView) {
        const key = monthKey(nextView);
        view = key < earliest.slice(0, 7) ? parse(earliest)
            : key > latest.slice(0, 7) ? parse(latest) : nextView;
        cursor = view;
        render();
        placeCalendar();
    }

    for (let index = 0; index < 7; index += 1) {
        const day = civilDate(2024, 0, 7 + weekOffset + index);
        const cell = document.createElement('th');
        cell.scope = 'col';
        cell.textContent = weekNarrow.format(day);
        cell.setAttribute('aria-label', weekFull.format(day));
        week.append(cell);
    }

    function setDraftTime(value) {
        if (!time) return;
        time.value = value;
        time.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function close() {
        if (!isOpen()) return;
        dialog.hidePopover();
        trigger.setAttribute('aria-expanded', 'false');
        trigger.focus({ preventScroll: true });
    }

    trigger.addEventListener('click', (event) => {
        event.preventDefault();
        if (input.matches(':disabled') || input.readOnly) return;
        if (isOpen()) {
            close();
            return;
        }
        today = localToday();
        selected = parse(input.value.slice(0, dateLength));
        const key = dateKey(today);
        const startingDay = key < earliest ? parse(earliest) : key > latest ? parse(latest) : today;
        view = selected || startingDay || today;
        cursor = view;
        cleared = false;
        setDraftTime(input.value.split('T')[1] || '');
        feedback.textContent = '';
        try {
            dialog.hidden = false;
            dialog.showPopover({ source: trigger });
        } catch {
            dialog.hidden = true;
            control.removeAttribute('data-ui-date-enhanced');
            input.removeAttribute('aria-hidden');
            input.removeAttribute('tabindex');
            if (label) label.htmlFor = input.id;
            trigger.hidden = true;
            input.focus();
            return;
        }
        trigger.setAttribute('aria-expanded', 'true');
        render();
        stopTracking?.();
        stopTracking = observePanel(trigger, dialog, placeCalendar, panelOptions.onAnchorHidden);
        (cursorButton() || dialog.querySelector('[data-ui-date-cancel]')).focus();
    });
    prev.addEventListener('click', () => changeView(shiftMonth(view, -1)));
    next.addEventListener('click', () => changeView(shiftMonth(view, 1)));
    monthSelect.addEventListener('change', () => changeView(civilDate(view.getUTCFullYear(), Number(monthSelect.value), 1)));
    year.addEventListener('change', () => changeView(civilDate(Number(year.value), view.getUTCMonth(), 1)));
    todayButton.addEventListener('click', () => {
        const current = new Date();
        const day = localToday(current);
        const key = dateKey(day);
        if (!within(key)) return;
        if (time) {
            probe.value = key + 'T' + currentClock(current);
            if (!probe.validity.valid) return;
            setDraftTime(probe.value.split('T')[1]);
        }
        today = day;
        choose(day);
    });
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
        placeCalendar();
    });

    clearButton?.addEventListener('click', () => {
        selected = null;
        cleared = true;
        setDraftTime('');
        feedback.textContent = '';
        render();
        applyButton.focus({ preventScroll: true });
    });
    dialog.querySelector('[data-ui-date-cancel]').addEventListener('click', close);
    applyButton.addEventListener('click', () => {
        if (!selected && !cleared) {
            feedback.textContent = feedback.dataset.chooseDay;
            return;
        }
        if (selected && time && !time.value) {
            feedback.textContent = feedback.dataset.chooseTime;
            const clock = time.closest('[data-time-enhanced]');
            const timeTrigger = clock?.querySelector('[data-ui-select-trigger]:not([hidden])');
            (timeTrigger || clock?.querySelector('[data-ui-time-hour]') || time).focus();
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
        close();
    });
    control.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !control.contains(event.relatedTarget) && isOpen()) {
            dialog.hidePopover();
        }
    });
    dialog.addEventListener('keydown', (event) => {
        // Nested Select gets first refusal so its Escape can close only its own listbox.
        if (event.defaultPrevented || event.key !== 'Escape') return;
        event.preventDefault();
        event.stopPropagation();
        close();
    });
    dialog.addEventListener('toggle', (event) => {
        if (event.target !== dialog || event.newState !== 'closed') return;
        stopTracking?.();
        stopTracking = undefined;
        trigger.setAttribute('aria-expanded', 'false');
    });

    if (time) document.addEventListener(clockFormatEvent, showValue);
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
