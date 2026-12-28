import { describe, expect, it } from 'vitest';
import { fillColumns, inPages } from '@/lib/display';

const height = (item: number) => item;

describe('fillColumns', () => {
    it('goes on in the next column when a pile is full', () => {
        const columns = fillColumns(
            [
                { key: 'new', name: 'Nieuw', items: [40, 40, 40] },
                { key: '1', name: 'Einde', items: [] },
            ],
            height,
            100,
            10,
        );

        expect(columns).toEqual([
            {
                key: 'new-0',
                name: 'Nieuw',
                count: 3,
                isContinued: false,
                items: [40, 40],
            },
            {
                key: 'new-1',
                name: 'Nieuw',
                count: 3,
                isContinued: true,
                items: [40],
            },
            {
                key: '1-0',
                name: 'Einde',
                count: 0,
                isContinued: false,
                items: [],
            },
        ]);
    });

    it('counts the space between the cards', () => {
        const pile = [{ key: 'a', name: 'A', items: [50, 50] }];

        expect(fillColumns(pile, height, 110, 10)).toHaveLength(1);
        expect(fillColumns(pile, height, 109, 10)).toHaveLength(2);
    });

    it('gives a card that is too high a column of its own', () => {
        const [first, second] = fillColumns(
            [{ key: 'a', name: 'A', items: [500, 20] }],
            height,
            100,
            10,
        );

        expect(first.items).toEqual([500]);
        expect(second.items).toEqual([20]);
    });
});

describe('inPages', () => {
    it('has one page when there is nothing', () => {
        expect(inPages([], 4)).toEqual([[]]);
    });

    it('puts what is left on the last page', () => {
        expect(inPages([1, 2, 3, 4, 5], 4)).toEqual([[1, 2, 3, 4], [5]]);
        expect(inPages([1, 2, 3, 4], 4)).toHaveLength(1);
    });
});
