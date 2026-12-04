import { trackPanel } from './anchored-panel.js';
import { enhanceSelect, refreshSelect } from './select.js';
import { clockFormatEvent, formatClock, localClock, usesTwelveHourClock } from './clock-format.js';

const parts = (length) => Array.from({ length }, (_, value) => String(value).padStart(2, '0'));
const hours = parts(24);
const twelveHours = parts(13).slice(1);
const minutes = parts(60);
const periods = ['AM', 'PM'];

function initialize(root) {
    const input = root.querySelector('[data-ui-time-native]');
    const trigger = root.querySelector('[data-ui-time-trigger]');
    const panel = root.querySelector('[data-ui-time-panel]');
    const inline = root.hasAttribute('data-ui-time-inline');
    const step = Number(input.step || 60);
    const configuredTimes = [input.value, input.min, input.max];
    if ((!inline && typeof panel.showPopover !== 'function') || input.disabled || input.readOnly
        || root.hasAttribute('data-ui-time-native-only') || (input.step !== 'any' && step % 1 !== 0)
        || configuredTimes.some((value) => value.includes('.'))) return;

    const withSeconds = root.hasAttribute('data-ui-time-seconds') || input.step === 'any' || step % 60 !== 0
        || configuredTimes.some((value) => value.length > 5);
    const hour = panel.querySelector('[data-ui-time-hour]');
    const minute = panel.querySelector('[data-ui-time-minute]');
    const second = panel.querySelector('[data-ui-time-second]');
    const period = panel.querySelector('[data-ui-time-period]');
    const fields = [hour, minute, second, period];
    const error = panel.querySelector('[data-ui-time-error]');
    const probe = input.cloneNode();
    const emptyLabel = panel.dataset.emptyPart;
    let stopTracking;
    let twelveHour = usesTwelveHourClock();

    function options(field, values) {
        field.replaceChildren(new Option(emptyLabel, ''), ...values.map(value => new Option(value, value)));
    }

    options(minute, minutes);
    options(second, minutes);
    options(period, periods);
    options(hour, twelveHour ? twelveHours : hours);
    second.disabled = !withSeconds;
    second.closest('[data-ui-time-second-field]').hidden = !withSeconds;

    function syncMode() {
        period.disabled = !twelveHour;
        period.closest('[data-ui-time-period-field]').hidden = !twelveHour;
    }
    syncMode();

    if (!inline) panel.popover = 'auto';
    for (const field of fields) {
        const managed = field.closest('[data-ui-select]');
        const search = managed.querySelector('[data-ui-select-trigger]');
        search.placeholder = '–';
        search.inputMode = field === period ? 'text' : 'numeric';
        enhanceSelect(managed);
    }

    document.addEventListener(clockFormatEvent, () => {
        const next = usesTwelveHourClock();
        if (next === twelveHour) return;
        const draft = selectedTime() || input.value;
        twelveHour = next;
        options(hour, twelveHour ? twelveHours : hours);
        refreshSelect(hour, true);
        syncMode();
        loadParts(draft);
    });

    function padded(value) {
        return String(value).padStart(2, '0');
    }

    function hour24() {
        if (!hour.value) return '';
        if (!twelveHour) return hour.value;
        if (!periods.includes(period.value)) return '';
        return padded(Number(hour.value) % 12 + (period.value === 'PM' ? 12 : 0));
    }

    function permits(value) {
        probe.value = value;
        return Boolean(probe.value) && probe.validity.valid;
    }

    function updateOptions() {
        const hoursValue = hour24();
        if (!withSeconds) {
            for (const option of minute.options) {
                option.disabled = Boolean(option.value && hoursValue) && !permits(hoursValue + ':' + option.value);
            }
            if (minute.selectedOptions[0]?.disabled) minute.value = '';
            refreshSelect(minute);
            return;
        }
        const base = hoursValue && minute.value ? hoursValue + ':' + minute.value + ':' : '';
        for (const option of second.options) {
            option.disabled = Boolean(option.value && base) && !permits(base + option.value);
        }
        if (second.selectedOptions[0]?.disabled || (base && !second.value)) {
            second.value = [...second.options].find((option) => option.value && !option.disabled)?.value ?? '';
        }
        refreshSelect(second);
    }

    function loadParts(value) {
        const [savedHour = '', savedMinute = '', savedSecond = '00'] = value.split(':');
        hour.value = savedHour && twelveHour ? padded(Number(savedHour) % 12 || 12) : savedHour;
        period.value = savedHour && twelveHour ? (Number(savedHour) < 12 ? 'AM' : 'PM') : '';
        minute.value = savedMinute;
        second.value = value ? savedSecond : '';
        updateOptions();
        for (const field of fields) refreshSelect(field);
        error.hidden = true;
    }

    function selectedTime() {
        const selected = withSeconds ? [hour24(), minute.value, second.value] : [hour24(), minute.value];
        return selected.every(Boolean) ? selected.join(':') : '';
    }

    function writeValue(value) {
        if (input.value === value) return;
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    input.tabIndex = -1;
    input.setAttribute('aria-hidden', 'true');
    root.dataset.timeEnhanced = '';
    panel.hidden = false;

    if (inline) {
        input.addEventListener('input', () => loadParts(input.value));
        panel.addEventListener('change', () => {
            updateOptions();
            const value = selectedTime();
            const previous = input.value;
            // The outer date/time field validates full date, time, and step on Apply.
            input.value = value;
            if (previous !== input.value) input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        loadParts(input.value);
        return;
    }

    const clear = panel.querySelector('[data-ui-time-clear]');
    const now = panel.querySelector('[data-ui-time-now]');
    const nowValue = () => localClock(new Date(), { seconds: withSeconds });
    const invalid = root.querySelector('[data-ui-time-invalid]');
    const summary = trigger.querySelector('[data-ui-time-value]');
    const originalDescription = input.getAttribute('aria-describedby');
    const originalInvalid = input.getAttribute('aria-invalid');

    function close() {
        panel.hidePopover();
        trigger.focus({ preventScroll: true });
    }

    function syncValue() {
        summary.textContent = formatClock(input.value, { seconds: withSeconds }) || trigger.dataset.emptyLabel;
        invalid.hidden = true;
        clear.hidden = input.required || !input.value;
        if (originalDescription) trigger.setAttribute('aria-describedby', originalDescription);
        else trigger.removeAttribute('aria-describedby');
        if (originalInvalid) trigger.setAttribute('aria-invalid', originalInvalid);
        else trigger.removeAttribute('aria-invalid');
    }

    const labelIds = [...(input.labels || [])].map((label, index) => {
        label.id ||= input.id + '-time-label-' + index;
        label.htmlFor = trigger.id;
        return label.id;
    });
    const label = input.getAttribute('aria-label');
    const labelReferences = [input.getAttribute('aria-labelledby'), ...labelIds].filter(Boolean);
    if (labelReferences.length || !label) {
        trigger.setAttribute('aria-labelledby', [...labelReferences, summary.id].join(' '));
    } else {
        trigger.setAttribute('aria-label', label);
    }
    document.addEventListener(clockFormatEvent, syncValue);
    input.addEventListener('input', syncValue);
    input.addEventListener('change', syncValue);
    input.form?.addEventListener('reset', () => requestAnimationFrame(syncValue));
    input.addEventListener('invalid', (event) => {
        event.preventDefault();
        invalid.textContent = input.validationMessage;
        invalid.hidden = false;
        trigger.setAttribute('aria-invalid', 'true');
        trigger.setAttribute('aria-describedby', [originalDescription, invalid.id].filter(Boolean).join(' '));
        trigger.focus();
    });
    syncValue();
    trigger.hidden = false;
    trigger.setAttribute('aria-expanded', 'false');
    trigger.addEventListener('click', (event) => {
        if (input.matches(':disabled') || input.readOnly) return;
        if (panel.matches(':popover-open')) {
            panel.hidePopover();
            return;
        }
        probe.min = input.min;
        probe.max = input.max;
        probe.step = input.step;
        loadParts(input.value);
        now.disabled = !permits(nowValue());
        clear.hidden = input.required || !input.value;
        panel.showPopover();
        trigger.setAttribute('aria-expanded', 'true');
        stopTracking?.();
        stopTracking = trackPanel(trigger, panel, { align: 'end', onAnchorHidden: () => panel.hidePopover() });
        (event.detail === 0 ? hour.closest('[data-ui-select]').querySelector('[data-ui-select-trigger]') : panel).focus({ preventScroll: true });
    });
    root.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !root.contains(event.relatedTarget) && panel.matches(':popover-open')) {
            panel.hidePopover();
        }
    });
    panel.addEventListener('toggle', (event) => {
        if (event.newState !== 'closed') return;
        stopTracking?.();
        trigger.setAttribute('aria-expanded', 'false');
    });
    panel.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.key !== 'Escape') return;
        event.preventDefault();
        event.stopPropagation();
        close();
    });
    panel.addEventListener('change', updateOptions);
    now.addEventListener('click', () => {
        const value = nowValue();
        if (permits(value)) loadParts(probe.value);
    });
    clear.addEventListener('click', () => {
        if (input.required) return;
        writeValue('');
        close();
    });
    panel.querySelector('[data-ui-time-apply]').addEventListener('click', () => {
        if (!permits(selectedTime())) {
            error.hidden = false;
            error.textContent = probe.validationMessage || error.dataset.invalidMessage;
            return;
        }
        writeValue(probe.value);
        close();
    });
    panel.querySelector('[data-ui-time-cancel]').addEventListener('click', close);
}

export function init() {
    document.querySelectorAll('[data-ui-time-input]').forEach(initialize);
}
