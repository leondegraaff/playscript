import { region, t } from '@/lib/i18n';
import type { TaskPeriod, WorkCard } from '@/types';

/** Of a department, of a group, or of the whole production. */
export const placeLabel = ({
    department,
    task_group,
}: Pick<WorkCard, 'department' | 'task_group'>) =>
    department
        ? t(`department.${department}`)
        : (task_group ?? t('tasks.general'));

export type PeriodBlock = {
    period: TaskPeriod | null;
    cards: WorkCard[];
    done: number;
    /** Today is in it. */
    isNow: boolean;
    /** Over, and nothing left to do. */
    isFinished: boolean;
};

/**
 * The list per period, in the order of the periods. What has none comes last,
 * and is not there when it is empty.
 */
export function byPeriod(
    cards: WorkCard[],
    periods: TaskPeriod[],
    today: string,
): PeriodBlock[] {
    const block = (period: TaskPeriod | null): PeriodBlock => {
        const own = cards.filter(
            ({ task_period_id }) =>
                (task_period_id ?? null) === (period?.id ?? null),
        );
        const done = own.filter(({ group }) => group === 'done').length;
        const { start_date = null, end_date = null } = period ?? {};

        return {
            period,
            cards: own,
            done,
            isNow:
                start_date !== null &&
                start_date <= today &&
                (end_date === null || today <= end_date),
            isFinished:
                end_date !== null &&
                end_date < today &&
                own.length > 0 &&
                done === own.length,
        };
    };
    const loose = block(null);

    return [...periods.map(block), ...(loose.cards.length > 0 ? [loose] : [])];
}

/** '43 dagen voor de première' */
export function premiereLabel(date: string, premiere: string): string {
    const days = Math.round((Date.parse(date) - Date.parse(premiere)) / 864e5);
    const count = Math.abs(days);

    return days === 0
        ? t('tasks.premiere.day')
        : t(
              `tasks.premiere.${days < 0 ? 'before' : 'after'}${count === 1 ? '_one' : ''}`,
              { count },
          );
}

const day = new Intl.DateTimeFormat(region, {
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
});
const dayOf = (date: string) => day.format(new Date(`${date}T00:00:00Z`));

/** '1 okt t/m 31 dec' */
export function spanLabel({
    start_date,
    end_date,
}: Pick<TaskPeriod, 'start_date' | 'end_date'>): string {
    if (start_date && end_date) {
        return t('tasks.span', {
            from: dayOf(start_date),
            to: dayOf(end_date),
        });
    }

    return start_date
        ? t('tasks.from', { from: dayOf(start_date) })
        : end_date
          ? t('tasks.until', { to: dayOf(end_date) })
          : '';
}
