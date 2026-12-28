import { describe, expect, it } from 'vitest';
import { fillColumns, inPages, isReady } from '@/lib/display';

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

describe('isReady', () => {
    const display = {
        title: 'Het veer',
        code: null,
        view: 'ideas' as const,
        page: 0,
        page_count: 1,
        focus_id: null,
        is_dark: false,
        is_hidden: false,
    };
    const idea = {
        id: 7,
        text: 'Mist',
        url: null,
        photo: null,
        stack_id: null,
        author: null,
        replies: [],
    };
    const content = { view: 'ideas' as const, stacks: [], ideas: [idea] };

    it('waits for the view that was chosen', () => {
        expect(isReady(display, content)).toBe(true);
        expect(isReady({ ...display, view: 'plan' }, content)).toBe(false);
        expect(isReady(display, null)).toBe(false);
    });

    it('waits for the idea in the spotlight', () => {
        expect(isReady({ ...display, focus_id: 7 }, content)).toBe(true);
        expect(isReady({ ...display, focus_id: 8 }, content)).toBe(false);
    });

    it('shows nothing when it is hidden', () => {
        expect(isReady({ ...display, is_hidden: true }, content)).toBe(false);
    });
});
