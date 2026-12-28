import { expect, test } from 'vite-plus/test';
import type { PlanRow, PlanScene } from '@/types';
import { orderAfterMove, planCards } from './scene-plan';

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
