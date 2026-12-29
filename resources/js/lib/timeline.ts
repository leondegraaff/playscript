import { region } from '@/lib/i18n';

/** Days since 1970, whatever the timezone. */
const dayNumber = (date: string) => Date.parse(`${date}T00:00:00Z`) / 86400000;

const monthName = new Intl.DateTimeFormat(region, {
    month: 'long',
    timeZone: 'UTC',
});

export type Axis = {
    months: { name: string; at: number }[];
    /** Where a date is, in percent of the width. */
    at: (date: string) => number;
    has: (date: string) => boolean;
};

/** Whole months, from the first date to the last. */
export function axisOf(dates: string[]): Axis {
    const sorted = [...dates].sort();
    const [year = 0, month = 1] = (sorted[0] ?? '').split('-').map(Number);
    const last = sorted[sorted.length - 1] ?? '';
    const starts: number[] = [];
    const [lastYear = 0, lastMonth = 1] = last.split('-').map(Number);
    const count = (lastYear - year) * 12 + lastMonth - month + 1;

    for (let index = 0; index <= count; index++) {
        starts.push(Date.UTC(year, month - 1 + index, 1) / 86400000);
    }

    const [from = 0] = starts;
    const until = starts[starts.length - 1] ?? 1;
    const at = (day: number) => ((day - from) / (until - from)) * 100;

    return {
        months: starts.slice(0, -1).map((day) => {
            const name = monthName.format(new Date(day * 86400000));

            return {
                name: name.charAt(0).toUpperCase() + name.slice(1),
                at: at(day),
            };
        }),
        at: (date) => at(dayNumber(date)),
        has: (date) => dayNumber(date) >= from && dayNumber(date) < until,
    };
}

export type Label = { at: number; width: number };

/**
 * On which line each label goes, so that none overlap. A label ends at its
 * date; close to the left edge it begins there.
 */
export function stack(labels: Label[]): { line: number; isAfter: boolean }[] {
    const lines: number[] = [];

    return labels.map(({ at, width }) => {
        const isAfter = at < width;
        const from = isAfter ? at : at - width;
        let line = lines.findIndex((end) => end <= from);

        if (line === -1) {
            line = lines.length;
        }

        lines[line] = isAfter ? at + width : at;

        return { line, isAfter };
    });
}

/** Beside the bar where there is room, else below it. */
export function labelPlace(
    start: number,
    end: number,
): 'before' | 'after' | 'below' {
    if (start >= 24) {
        return 'before';
    }

    return end <= 76 ? 'after' : 'below';
}
