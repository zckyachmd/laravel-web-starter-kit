import { usersCopy, type UsersLocale } from './users-copy';

export function UsersLastSignIn({ value, locale, timeZone }: { value: string | null; locale: UsersLocale; timeZone: string }) {
    if (!value) return <p className="ui-text ui-text--sm ui-text--muted">{usersCopy[locale].never}</p>;

    const date = new Intl.DateTimeFormat(locale, {
        timeZone, day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
    });
    const fields = Object.fromEntries(date.formatToParts(new Date(value)).map(({ type, value }) => [type, value]));
    return <time dateTime={value}>{fields.day} {fields.month} {fields.year}, {fields.hour}:{fields.minute}</time>;
}
