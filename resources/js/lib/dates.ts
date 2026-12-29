import { region, t } from '@/lib/i18n';

const time = new Intl.DateTimeFormat(region, { timeStyle: 'short' });
const day = new Intl.DateTimeFormat(region, {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});
const shortDay = new Intl.DateTimeFormat(region, {
    day: 'numeric',
    month: 'short',
});

/** The time for today, the day for everything before. */
export function formatMoment(value: string, now = new Date()): string {
    const date = new Date(value);

    return date.toDateString() === now.toDateString()
        ? time.format(date)
        : shortDay.format(date);
}

export const formatDay = (value: string) => day.format(new Date(value));

const weekday = new Intl.DateTimeFormat(region, { weekday: 'long' });

/** 'vandaag', 'zondag' within a week, and the date before that. */
export function formatRecentDay(value: string, now = new Date()): string {
    const date = new Date(`${value}T12:00`);
    const today = new Date(now);
    today.setHours(12, 0, 0, 0);
    const days = Math.round((today.getTime() - date.getTime()) / 86_400_000);

    return days === 0
        ? t('common.today')
        : days > 0 && days < 7
          ? weekday.format(date)
          : shortDay.format(date);
}
