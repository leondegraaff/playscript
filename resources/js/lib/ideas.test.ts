import { expect, test } from 'vite-plus/test';
import type { Idea } from '@/types';
import {
    ideaName,
    ideasIn,
    neighbour,
    newPlace,
    parkedPlace,
    placesOn,
    shortUrl,
} from './ideas';

const idea = (id: number, stack_id: number | null = null, is_parked = false) =>
    ({ id, stack_id, is_parked, text: `Idea ${id}`, url: null }) as Idea;

test('an idea is in one pile', () => {
    const ideas = [idea(1), idea(2, 5), idea(3, null, true), idea(4)];
    const ids = (list: Idea[]) => list.map(({ id }) => id);

    expect(ids(ideasIn(ideas, newPlace))).toEqual([1, 4]);
    expect(ids(ideasIn(ideas, { stack_id: 5, is_parked: false }))).toEqual([2]);
    expect(ids(ideasIn(ideas, parkedPlace))).toEqual([3]);
});

test('moving one place says what comes after it', () => {
    const ideas = [idea(1), idea(2), idea(3), idea(4)];

    expect(neighbour(ideas, 3, -1)).toBe(2);
    expect(neighbour(ideas, 1, 1)).toBe(3);
    expect(neighbour(ideas, 3, 1)).toBeNull();
});

test('a link is shown as its address', () => {
    expect(shortUrl('https://www.voorbeeld.nl/veer/')).toBe(
        'voorbeeld.nl/veer',
    );
    expect(shortUrl('http://voorbeeld.nl')).toBe('voorbeeld.nl');
});

test('names an idea by its first words', () => {
    expect(ideaName({ text: 'Kort\nen meer', url: null })).toBe('Kort');
    expect(ideaName({ text: null, url: 'https://voorbeeld.nl/a' })).toBe(
        'voorbeeld.nl/a',
    );
    expect(ideaName({ text: 'a'.repeat(50), url: null })).toHaveLength(41);
    expect(ideaName({ text: null, url: null })).toBe('');
});

test('the new ones come first and what is put aside comes last', () => {
    const places = placesOn([{ id: 5, name: 'Einde' }], {
        fresh: 'Nieuw',
        parked: 'Niet nu',
    });

    expect(places.map(({ name }) => name)).toEqual([
        'Nieuw',
        'Einde',
        'Niet nu',
    ]);
});
