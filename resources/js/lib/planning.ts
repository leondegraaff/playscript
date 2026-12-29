import { region, t } from '@/lib/i18n';
import { roleLabel } from '@/lib/members';
import type { Answer, EventKind, EventRow, PlanningMember } from '@/types';

export const eventKinds: EventKind[] = [
    'rehearsal',
    'run_through',
    'dress_rehearsal',
    'performance',
    'build_day',
    'fitting',
];

/** Not where people pick a place themselves. */
export const hasCallSheet = (kind: EventKind) =>
    kind !== 'build_day' && kind !== 'fitting';

const short = new Intl.DateTimeFormat(region, {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
});
const long = new Intl.DateTimeFormat(region, {
    weekday: 'short',
    day: 'numeric',
    month: 'long',
});

const capital = (text: string) => text.charAt(0).toUpperCase() + text.slice(1);

/** '2026-11-10' is that day everywhere, whatever the timezone. */
function parse(date: string): Date {
    const [year = 0, month = 1, day = 1] = date.split('-').map(Number);

    return new Date(year, month - 1, day);
}

/** 'di 10 nov' */
export const dayInText = (date: string) => short.format(parse(date));

/** 'Di 10 nov' */
export const dayLabel = (date: string) => capital(dayInText(date));

/** 'di 10 november' */
export const longDayInText = (date: string) => long.format(parse(date));

/** 'Di 10 november' */
export const longDayLabel = (date: string) => capital(longDayInText(date));

/** Today on the clock of whoever looks. */
export function today(now = new Date()): string {
    return dateText(now);
}

const dateText = (day: Date) =>
    [
        String(day.getFullYear()),
        String(day.getMonth() + 1).padStart(2, '0'),
        String(day.getDate()).padStart(2, '0'),
    ].join('-');

/** The same weekday, weeks later. */
export function addDays(date: string, days: number): string {
    const day = parse(date);
    day.setDate(day.getDate() + days);

    return dateText(day);
}

export function answerLabel({ status, from, until }: Answer): string {
    switch (status) {
        case 'yes':
            return t('answer.yes');
        case 'maybe':
            return t('answer.maybe');
        case 'no':
            return t('answer.cannot');
        case 'none':
            return t('answer.none');
        case 'partial':
            return from && until
                ? t('answer.between', { from, until })
                : from
                  ? t('answer.from', { time: from })
                  : t('answer.until', { time: until ?? '' });
    }
}

/** 'Marilou A', or the department of someone without a part. */
export const partLabel = (
    member: Pick<PlanningMember, 'roles' | 'does' | 'departments' | 'custom'>,
) => (member.roles.length > 0 ? member.roles.join(', ') : roleLabel(member));

/** '7', or '5, plus 1 met tijd, plus 1 misschien'. */
export function countLabel(answers: Answer[]): string {
    const count = (status: Answer['status']) =>
        answers.filter((answer) => answer.status === status).length;
    const partial = count('partial');
    const maybe = count('maybe');

    return [
        String(count('yes')),
        partial > 0 && t('availability.plus_later', { count: partial }),
        maybe > 0 && t('availability.plus_maybe', { count: maybe }),
    ]
        .filter(Boolean)
        .join(', ');
}

const peopleLabel = (count: number) =>
    count === 1
        ? t('schedule.people_one')
        : t('schedule.people_many', { count });

const placesLabel = ({ taken, total }: NonNullable<EventRow['places']>) =>
    total === null
        ? peopleLabel(taken)
        : t('schedule.places', { count: taken, total });

/** 'Iedereen · 46 personen · aanwezig vanaf 11:00' */
export const whoLabel = (event: EventRow) =>
    [
        event.groups.join(', '),
        event.places ? placesLabel(event.places) : peopleLabel(event.called),
        !event.places &&
            event.first_call !== null &&
            event.first_call !== event.start_time &&
            t('schedule.present_from', { time: event.first_call }),
    ]
        .filter(Boolean)
        .join(' · ');
