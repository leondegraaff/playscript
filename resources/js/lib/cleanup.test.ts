import { expect, test } from 'vitest';
import type { CleanupJob, CleanupPerson, SharedJob } from '@/lib/cleanup';
import { divide, hasNobody, shareOut } from '@/lib/cleanup';

const job = (
    id: number,
    members: number[],
    audience: CleanupJob['audience'] = 'members',
): CleanupJob => ({
    id,
    title: `Klus ${id}`,
    destination: null,
    extra: null,
    audience,
    members,
    is_done: false,
});
const person = (id: number, has_cancelled = false): CleanupPerson => ({
    id,
    display_name: `Lid ${id}`,
    is_here: !has_cancelled,
    has_cancelled,
});

test('it shows who has nothing yet, and what everybody does is not counted', () => {
    const { free, busy, others, counts } = divide(
        [job(1, [1, 2]), job(2, [1, 3]), job(3, [], 'everyone')],
        [person(1), person(2), person(3, true), person(4)],
    );

    expect(free.map(({ id }) => id)).toEqual([4]);
    expect(busy.map(({ id }) => id)).toEqual([1, 2]);
    // Who cancelled keeps the job, for the director to give to another.
    expect(others.map(({ id }) => id)).toEqual([3]);
    expect(counts.get(1)).toBe(2);
});

test('a job for whoever is left is not one without people', () => {
    expect(
        [job(1, []), job(2, [], 'last'), job(3, [1])].map(hasNobody),
    ).toEqual([true, false, false]);
});

test('a shared list starts with the own job, then where help is needed most', () => {
    const shared = (
        id: number,
        names: string[],
        rest: Partial<SharedJob> = {},
    ): SharedJob => ({
        id,
        title: `Klus ${id}`,
        destination: null,
        extra: null,
        audience: 'members',
        is_done: false,
        is_mine: false,
        is_helping: false,
        names,
        ...rest,
    });
    const parts = shareOut([
        shared(1, ['Joost', 'Marit']),
        shared(2, ['Nina'], { is_mine: true, is_done: true }),
        shared(3, [], { audience: 'everyone' }),
        shared(4, ['Bas']),
        shared(5, []),
        shared(6, [], { audience: 'last' }),
        shared(7, ['Olga'], { is_done: true }),
    ]);

    expect(
        Object.fromEntries(
            Object.entries(parts).map(([part, jobs]) => [
                part,
                jobs.map(({ id }) => id),
            ]),
        ),
    ).toEqual({
        own: [2],
        together: [3],
        help: [5, 4, 1],
        last: [6],
        finished: [7],
    });
});
