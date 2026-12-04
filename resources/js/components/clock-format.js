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
