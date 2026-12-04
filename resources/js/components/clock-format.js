export const clockFormatEvent = 'ui:clock-format';

function usesTwelveHourClock() {
    return document.documentElement.dataset.clock === '12';
}

export function formatClock(value) {
    if (!value || !usesTwelveHourClock()) return value;
    const [hour, ...rest] = value.split(':');
    const hourOfDay = Number(hour);
    const displayHour = hourOfDay % 12 || 12;
    return [displayHour, ...rest].join(':') + (hourOfDay < 12 ? ' AM' : ' PM');
}

export function localClock(date = new Date(), { seconds = false, fractional = false } = {}) {
    const digits = (value, width = 2) => String(value).padStart(width, '0');
    const result = digits(date.getHours()) + ':' + digits(date.getMinutes());
    if (!seconds && !fractional) return result;
    return result + ':' + digits(date.getSeconds()) + (fractional ? '.' + digits(date.getMilliseconds(), 3) : '');
}
