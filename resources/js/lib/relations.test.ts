import { describe, expect, it } from 'vite-plus/test';
import type { Relation } from '@/types';
import {
    around,
    arrange,
    aside,
    atMoment,
    changes,
    peopleInWeb,
    placeWords,
    readSpots,
    relationKinds,
    strokes,
} from './relations';

const relation: Relation = {
    a: 1,
    b: 2,
    kind: 'family',
    label: 'Broer en zus',
    end_kind: 'conflict',
    end_label: null,
};
const ids = Array.from({ length: 12 }, (_, index) => index + 1);
const village = Array.from({ length: 24 }, (_, index) => index + 1);
const links = ids.slice(1).map((b) => ({ a: Math.ceil(b / 3), b }));

describe('a relation', () => {
    it('is something else at the end, as far as that was filled in', () => {
        expect(atMoment(relation, false).kind).toBe('family');
        expect(atMoment(relation, true)).toEqual({
            kind: 'conflict',
            label: 'Broer en zus',
        });
        expect(changes(relation)).toBe(true);
        expect(changes({ ...relation, end_kind: null })).toBe(false);
    });

    it('has a shape of its own for each kind that is not told by its stroke', () => {
        const lines = relationKinds.map((kind) =>
            strokes(kind, { x: 0, y: 0 }, { x: 100, y: 0 }).join(),
        );
        // Friendship, work and other differ in width and dashes.
        expect(new Set(lines).size).toBe(4);
        expect(strokes('family', { x: 0, y: 0 }, { x: 0, y: 9 })).toHaveLength(
            2,
        );
    });

    it('runs next to another one between the same two', () => {
        const [from, to] = [
            { x: 0, y: 0 },
            { x: 100, y: 0 },
        ];
        expect(aside(from, to, 0, 1)).toEqual([from, to]);
        expect(aside(from, to, 0, 2)[0].y).toBe(-9);
        expect(aside(from, to, 1, 2)[0].y).toBe(9);
    });
});

describe('the web', () => {
    it('is the same every time, and everyone is on it', () => {
        const spots = arrange(ids, links, 1.4);
        expect(arrange(ids, links, 1.4)).toEqual(spots);
        expect(Object.keys(spots)).toHaveLength(12);

        for (const [x, y] of Object.values(spots)) {
            expect(x).toBeGreaterThanOrEqual(10);
            expect(x).toBeLessThanOrEqual(90);
            expect(y).toBeGreaterThanOrEqual(12);
            expect(y).toBeLessThanOrEqual(88);
        }
    });

    it.each([
        [ids, links],
        [ids, []],
        [ids, ids.slice(1).map((b) => ({ a: 1, b }))],
        [[1, 2], [{ a: 1, b: 2 }]],
        // A whole village in one scene, and two who are never on stage.
        [
            village,
            village
                .slice(2)
                .flatMap((a, index) =>
                    village.slice(index + 3).map((b) => ({ a, b })),
                ),
        ],
    ])('keeps the faces apart', (people, between) => {
        const spots = Object.values(arrange(people, between, 1.4));
        spots.forEach(([x, y], index) =>
            spots.slice(index + 1).forEach(([otherX, otherY]) => {
                // In pixels on a web of 840 by 600.
                expect(
                    Math.hypot((x - otherX) * 8.4, (y - otherY) * 6),
                ).toBeGreaterThan(60);
            }),
        );
    });

    it('also stands with one, or with nobody', () => {
        expect(arrange([7], [], 1)).toEqual({ 7: [50, 50] });
        expect(arrange([], [], 1)).toEqual({});
        expect(Object.keys(around(1, [2, 3]))).toEqual(['1', '2', '3']);
    });

    it('starts with who has a relation when there are many', () => {
        const many = Array.from({ length: 21 }, (_, id) => ({ id }));
        expect(peopleInWeb(many, [{ a: 3, b: 4 }], false)).toHaveLength(2);
        expect(peopleInWeb(many, [{ a: 3, b: 4 }], true)).toHaveLength(21);
        expect(peopleInWeb(many.slice(1), [], false)).toHaveLength(20);
    });

    it('puts no words over a face or over other words', () => {
        const from = { x: 50, y: 100 };
        const to = { x: 450, y: 100 };
        const size = { width: 500, height: 200 };
        const line = { from, to, text: 'Broer en zus' };
        const [one, two, three] = placeWords(
            [line, line, line],
            [from, to],
            size,
        );
        expect(one).toEqual({ x: 250, y: 100 });
        expect(two).toBeNull();
        expect(three).toBeNull();
        expect(
            placeWords([{ ...line, to: { x: 120, y: 100 } }], [from], size),
        ).toEqual([null]);
    });

    it('forgets what it cannot read', () => {
        expect(readSpots('{"3":[10,20],"4":"x"}')).toEqual({ 3: [10, 20] });
        expect(readSpots('nee')).toEqual({});
        expect(readSpots(null)).toEqual({});
    });
});
