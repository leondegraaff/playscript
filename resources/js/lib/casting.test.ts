import { expect, test } from 'vitest';
import type { CastingSort } from '@/lib/casting';
import { castingLists } from '@/lib/casting';
import type { Candidate } from '@/types';

const count = (yes: number) => ({
    yes,
    maybe: 0,
    partial: 0,
    open: 0,
    total: 9,
});
const person = (
    name: string,
    reply: Candidate['reply'],
    yes = 0,
    together: Candidate['together'] = null,
): Candidate => ({
    id: name.charCodeAt(0),
    name,
    wish: null,
    note: null,
    reply,
    rehearsals: reply === 'given' ? count(yes) : null,
    performances: reply === 'given' ? count(9 - yes) : null,
    together,
    has: [],
    has_scenes: 0,
    clashes: [],
});
const both = (counted: number, scene = '1') => ({
    scene,
    count: counted,
    was: 9,
    unknown: 0,
});
const people = [
    person('Anna', 'given', 3, both(2)),
    person('Bob', 'none'),
    person('Cas', 'given', 8, both(0, '')),
    person('Dirk', 'given', 3, both(0)),
    person('Eva', 'not_asked'),
];
const names = (sort: CastingSort) =>
    castingLists(people, sort).shown.map(({ name }) => name);

test('the list is by name until someone chooses otherwise', () => {
    expect(names('name')).toEqual(['Anna', 'Cas', 'Dirk']);
    expect(names('rehearsals')).toEqual(['Cas', 'Anna', 'Dirk']);
    expect(names('performances')).toEqual(['Anna', 'Dirk', 'Cas']);
});

test('nobody to be together with comes after zero times', () => {
    expect(names('together')).toEqual(['Anna', 'Dirk', 'Cas']);
});

test('who did not reply is apart, whatever the order', () => {
    const { noReply, notAsked } = castingLists(people, 'rehearsals');

    expect(noReply.map(({ name }) => name)).toEqual(['Bob']);
    expect(notAsked.map(({ name }) => name)).toEqual(['Eva']);
});
