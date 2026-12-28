import { expect, test } from 'vite-plus/test';
import type { RunningOrderRow } from '@/types';
import { move, nextSceneNumber } from './scenes';

const scene = (number: string): RunningOrderRow => ({
    id: 1,
    music: null,
    scene: {
        id: 1,
        number,
        title: '',
        setting: null,
        status: 'sketch',
        generations: [],
        parts: [],
    },
});

test('a new scene continues the numbering', () => {
    expect(nextSceneNumber([])).toBe('1');
    expect(
        nextSceneNumber([
            scene('2'),
            scene('8a'),
            {
                id: 2,
                scene: null,
                music: {
                    id: 1,
                    title: 'Avond',
                    seconds: null,
                    has_recording: false,
                },
            },
            scene('Proloog'),
        ]),
    ).toBe('9');
});

test('moves an entry both ways and keeps the original', () => {
    const list = ['a', 'b', 'c'];

    expect(move(list, 0, 2)).toEqual(['b', 'c', 'a']);
    expect(move(list, 2, 0)).toEqual(['c', 'a', 'b']);
    expect(list).toEqual(['a', 'b', 'c']);
});
