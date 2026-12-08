export const clockFormatEvent = 'ui:clock-format';

export function usesTwelveHourClock() {
    return document.documentElement.dataset.clock === '12';
}

export function formatHour(value) {
    if (!value || !usesTwelveHourClock()) return value;
    const hour = Number(value);
    return String(hour % 12 || 12).padStart(2, '0') + (hour < 12 ? ' AM' : ' PM');
}

export function formatClock(value, { seconds = false } = {}) {
    if (!value) return value;
    const [hour, minute, part = '00'] = value.split(':');
    if (!minute) return formatHour(hour);
    const clock = usesTwelveHourClock() ? formatHour(hour) : hour;
    const [number, period] = clock.split(' ');
    return number + ':' + minute + (seconds || part !== '00' ? ':' + part : '') + (period ? ' ' + period : '');
}

export function localClock(date = new Date(), { seconds = false, fractional = false } = {}) {
    const digits = (value, width = 2) => String(value).padStart(width, '0');
    const result = digits(date.getHours()) + ':' + digits(date.getMinutes());
    if (!seconds && !fractional) return result;
    return result + ':' + digits(date.getSeconds()) + (fractional ? '.' + digits(date.getMilliseconds(), 3) : '');
}
