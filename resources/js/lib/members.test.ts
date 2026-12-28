import { expect, test } from 'vitest';
import { doesOf } from '@/lib/members';

test('what someone asked for is what gets ticked', () => {
    const kitchen = { id: 3, name: 'Kantine' };

    expect(
        doesOf(
            ['actor', 'department:set', 'custom:3'],
            [kitchen, { id: 30, name: 'Bar' }],
        ),
    ).toEqual({
        does: ['actor'],
        departments: ['set'],
        heads: [],
        custom: [kitchen],
    });
});
