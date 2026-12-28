import { expect, test } from 'vite-plus/test';
import type { PlanRow, PlanScene } from '@/types';
import {
    charactersIn,
    differences,
    hours,
    minutes,
    namesOf,
    orderAfterMove,
    planCards,
} from './scene-plan';

const scene = (id: number): PlanRow => ({
    id,
    scene: { id: id * 10, title: `Scene ${id}` } as PlanScene,
    music: null,
});
const music = (id: number): PlanRow => ({
    id,
    scene: null,
    music: { id: id * 10, title: `Song ${id}`, seconds: 60 },
});

test('music is on the card of the scene before it', () => {
    const cards = planCards([scene(1), music(2), music(3), scene(4)]);

    expect(cards.map(({ rows }) => rows)).toEqual([[1, 2, 3], [4]]);
    expect(cards[0].music.map(({ title }) => title)).toEqual([
        'Song 2',
        'Song 3',
    ]);
});

test('music before the first scene has a card of its own', () => {
    const cards = planCards([music(1), scene(2)]);

    expect(cards.map(({ rows }) => rows)).toEqual([[1], [2]]);
    expect(cards[0].scene).toBeNull();
});

test('a card moves with its music and loses no row', () => {
    const cards = planCards([scene(1), music(2), scene(3), scene(4)]);

    expect(orderAfterMove(cards, 0, 2)).toEqual([3, 4, 1, 2]);
    expect(orderAfterMove(cards, 2, 0)).toEqual([4, 1, 2, 3]);
});

const withCast = (planned: number[], in_text: number[] | null) =>
    ({ planned, in_text }) as PlanScene;

test('the text decides who is in a scene as soon as there is any', () => {
    expect(charactersIn(withCast([1, 2], null))).toEqual([1, 2]);
    expect(charactersIn(withCast([1, 2], [3]))).toEqual([3]);
    expect(charactersIn(withCast([1, 2], []))).toEqual([]);
});

test('names who is planned and not in the text, and the other way round', () => {
    const none = { missing: [], unplanned: [] };

    expect(differences(withCast([1, 2], [2, 3]))).toEqual({
        missing: [1],
        unplanned: [3],
    });
    expect(differences(withCast([1, 2], [2, 1]))).toEqual(none);
    expect(differences(withCast([1], null))).toEqual(none);
    expect(differences(withCast([], [1, 2]))).toEqual(none);
});

test('lists names in the order of the cast', () => {
    const cast = [
        { id: 7, name: 'Hanna' },
        { id: 3, name: 'Bram' },
        { id: 5, name: 'Vera' },
    ];

    expect(namesOf([5, 7, 3], cast)).toBe('Hanna, Bram en Vera');
    expect(namesOf([3], cast)).toBe('Bram');
});

test('rounds to minutes', () => {
    expect([10, 89, 90, 540].map(minutes)).toEqual([1, 1, 2, 9]);
    expect([0, 3120, 3590, 3900].map(hours)).toEqual([
        '0 min',
        '52 min',
        '1 u 00',
        '1 u 05',
    ]);
});
