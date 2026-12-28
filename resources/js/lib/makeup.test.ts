import { expect, test } from 'vitest';
import { dropPlace, tightLabel } from '@/lib/makeup';

const at = (member_id: number, chair: number, position: number) => ({
    member_id,
    chair,
    position,
});

test('someone lands before or after the other, in that chair', () => {
    // From another chair.
    expect(dropPlace(at(1, 1, 0), at(2, 2, 1), false)).toEqual({
        chair: 2,
        position: 1,
    });
    expect(dropPlace(at(1, 1, 0), at(2, 2, 1), true)).toEqual({
        chair: 2,
        position: 2,
    });
    // In the same chair, up and down.
    expect(dropPlace(at(1, 1, 3), at(2, 1, 1), false)).toEqual({
        chair: 1,
        position: 1,
    });
    expect(dropPlace(at(1, 1, 0), at(2, 1, 2), true)).toEqual({
        chair: 1,
        position: 2,
    });
});

test('nothing happens when it is the same place', () => {
    expect(dropPlace(at(1, 1, 0), at(1, 1, 0), true)).toBeNull();
    expect(dropPlace(at(1, 1, 0), at(2, 1, 1), false)).toBeNull();
    expect(dropPlace(at(1, 1, 1), at(2, 1, 0), true)).toBeNull();
});

test('the warning says what someone is too late for', () => {
    const label = (margin: number, is_later: boolean) =>
        tightLabel({ player: 'Freya', margin, is_later });

    expect(label(25, false)).toBe('Freya is 25 minuten voor aanvang klaar');
    expect(label(-5, false)).toBe('Freya is 5 minuten na aanvang klaar');
    expect(label(10, true)).toBe(
        'Freya is 10 minuten voor de eerste opkomst klaar',
    );
});
