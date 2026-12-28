import { expect, test } from 'vite-plus/test';
import { castingPlaces, doubleRoles } from './cast';

const a = { id: 1, letter: 'A', label: null };
const b = { id: 2, letter: 'B', label: null };

test('a lead is cast per generation, others once', () => {
    expect(castingPlaces({ kind: 'lead', castings: [] }, [a, b])).toEqual([
        a,
        b,
    ]);
    expect(castingPlaces({ kind: 'lead', castings: [] }, [])).toEqual([null]);
    expect(castingPlaces({ kind: 'supporting', castings: [] }, [a])).toEqual([
        null,
    ]);
});

test('an existing casting stays visible', () => {
    expect(
        castingPlaces(
            {
                kind: 'supporting',
                castings: [{ generation_id: 2, member_id: 9 }],
            },
            [a, b],
        ),
    ).toEqual([null, b]);
});

test('playing one character in two generations is no double role', () => {
    const ruth = { id: 1 };
    const selma = { id: 2 };
    const play = (name: string, ...ids: number[]) => ({
        name,
        castings: ids.map((member_id) => ({ generation_id: null, member_id })),
    });

    expect(
        doubleRoles(
            [play('Aleid', 1), play('Loes', 1), play('Marilou', 2, 2)],
            [ruth, selma],
        ),
    ).toEqual([{ member: ruth, names: ['Aleid', 'Loes'] }]);
});
