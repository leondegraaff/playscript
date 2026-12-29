import { expect, test } from 'vitest';
import { byPeriod, premiereLabel, spanLabel } from '@/lib/tasks';
import type { WorkCard } from '@/types';

const card = (id: number, period: number | null, group = 'todo') =>
    ({ id, task_period_id: period, group }) as WorkCard;
const periods = [
    { id: 1, name: 'Eerst', start_date: '2026-10-01', end_date: '2026-12-31' },
    { id: 2, name: 'Nu', start_date: '2027-01-01', end_date: null },
    { id: 3, name: 'Los', start_date: null, end_date: null },
];

test('the list goes by period, with what has none at the end', () => {
    const prop = { id: 9, type: 'prop', group: 'todo' } as WorkCard;
    const blocks = byPeriod(
        [card(1, 1, 'done'), card(2, 2), prop],
        periods,
        '2027-03-01',
    );

    expect(blocks.map((block) => block.period?.name ?? null)).toEqual([
        'Eerst',
        'Nu',
        'Los',
        null,
    ]);
    expect(blocks.map(({ isNow }) => isNow)).toEqual([
        false,
        true,
        false,
        false,
    ]);
    expect(blocks.map(({ isFinished }) => isFinished)).toEqual([
        true,
        false,
        false,
        false,
    ]);
    expect(blocks[3]?.cards).toEqual([prop]);
});

test('a period with open work does not close', () => {
    expect(
        byPeriod([card(1, 1), card(2, 1, 'done')], periods, '2027-03-01')[0],
    ).toMatchObject({ done: 1, isFinished: false });
});

test('a period says when it is', () => {
    expect(periods.map(spanLabel)).toEqual([
        '1 okt t/m 31 dec',
        'vanaf 1 jan',
        '',
    ]);
});

test('a deadline says how far it is from the premiere, also over the clock change', () => {
    const label = (date: string) => premiereLabel(date, '2027-04-02');

    expect(
        ['2027-03-01', '2027-04-01', '2027-04-02', '2027-04-05'].map(label),
    ).toEqual([
        '32 dagen voor de première',
        '1 dag voor de première',
        'op de dag van de première',
        '3 dagen na de première',
    ]);
});
