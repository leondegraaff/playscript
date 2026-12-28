import { expect, test } from 'vitest';
import { helperGroups } from '@/lib/helpers';
import type { Department } from '@/types';

const person = (
    id: number,
    departments: Department[] = [],
    wanted: Department[] = [],
) => ({ id, display_name: `Lid ${id}`, departments, wanted, custom: [] });
const people = [
    person(1),
    person(2, [], ['set']),
    person(3, ['set'], ['set']),
    person(4, ['band']),
];
const ids = (...input: Parameters<typeof helperGroups>) =>
    helperGroups(...input).map(({ key, people: chosen }) => [
        key,
        chosen.map(({ id }) => id),
    ]);

test('the department comes first, then who asked for it, then the rest', () => {
    expect(ids(people, 'set', null)).toEqual([
        ['inside', [3]],
        ['asked', [2]],
        ['others', [1, 4]],
    ]);
});

test('general work has one list, and the owner does not help', () => {
    expect(ids(people, null, 4)).toEqual([['others', [1, 2, 3]]]);
});
