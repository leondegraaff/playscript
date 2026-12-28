import { expect, it } from 'vite-plus/test';
import { axisOf, labelPlace, stack } from '@/lib/timeline';

it('spans whole months, also over a new year', () => {
    const axis = axisOf(['2026-12-22', '2026-09-01', '2026-11-15']);

    expect(axis.months.map(({ name }) => name)).toEqual([
        'September',
        'Oktober',
        'November',
        'December',
    ]);
    expect(axis.at('2026-09-01')).toBe(0);
    expect(axis.at('2026-11-15')).toBeCloseTo(61.48, 2);
    expect(axis.has('2026-12-31')).toBe(true);
    expect(axis.has('2027-01-01')).toBe(false);
    expect(axisOf(['2026-12-01', '2027-02-10']).months).toHaveLength(3);
});

it('puts labels that would overlap on a line of their own', () => {
    expect(
        stack([
            { at: 5, width: 20 },
            { at: 61, width: 20 },
            { at: 83, width: 18 },
            { at: 89, width: 18 },
            { at: 92, width: 18 },
        ]),
    ).toEqual([
        { line: 0, isAfter: true },
        { line: 0, isAfter: false },
        { line: 0, isAfter: false },
        { line: 1, isAfter: false },
        { line: 2, isAfter: false },
    ]);
});

it('finds room for the progress in words', () => {
    expect(labelPlace(0, 61)).toBe('after');
    expect(labelPlace(40, 84)).toBe('before');
    expect(labelPlace(0, 95)).toBe('below');
});
