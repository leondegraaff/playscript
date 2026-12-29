import { describe, expect, it } from 'vitest';
import type { Work } from '@/types';
import { amount, cents, contains, costOf, countOf, matches } from './work';

const work = (extra: Partial<Work> = {}): Work => ({
    id: 1,
    status: 'to_find',
    group: 'todo',
    is_late: false,
    is_orphaned: false,
    owner_member_id: null,
    owner: null,
    is_mine: false,
    due_date: null,
    deadline: null,
    note: null,
    can_edit: true,
    can_progress: true,
    ...extra,
});

describe('money', () => {
    it.each([
        ['24,95', 2495],
        ['24.95', 2495],
        ['€ 6,5', 650],
        ['12', 1200],
        ['1.024,95', 102495],
        ['1.024', 102400],
        ['-3', null],
        ['tien', null],
        ['1,234', null],
        ['', null],
    ])('reads %s', (text, expected) => {
        expect(cents(text)).toBe(expected);
    });

    it('writes an amount in a field', () => {
        expect([amount(650), amount(0), amount(null)]).toEqual([
            '6,50',
            '0,00',
            '',
        ]);
    });
});

describe('a list of work', () => {
    const gone = work({ is_orphaned: true, cost_cents: 650 });
    const done = work({ group: 'done', cost_cents: 100 });

    it('counts without what left the script, but with its costs', () => {
        expect(countOf([gone, done, work()])).toEqual({ done: 1, total: 2 });
        expect(costOf([gone, done, work()])).toBe(750);
        expect(costOf([work()])).toBeNull();
    });

    it('filters', () => {
        const list = [gone, done, work(), work({ owner_member_id: 3 })];
        const count = (filter: Parameters<typeof matches>[1]) =>
            list.filter((item) => matches(item, filter)).length;

        expect(
            (['all', 'open', 'done', 'unowned'] as const).map(count),
        ).toEqual([4, 2, 1, 1]);
        expect(contains('Doos met Eten', ' eten')).toBe(true);
    });
});
