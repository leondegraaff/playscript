import { describe, expect, it } from 'vitest';
import {
    brokenLabel,
    subjectOf,
    usageLabel,
    usageLine,
    usageLines,
    whereLabel,
} from './inventory';

const usage = (free: number) => ({
    here: 0,
    free,
    others: [],
    lent: [],
});

describe('usageLabel', () => {
    it('says what is free', () => {
        expect(usageLabel({ quantity: 1, usage: usage(1) })?.label).toBe(
            'Vrij',
        );
        expect(
            usageLabel({
                quantity: 1,
                usage: { here: 1, free: 0, others: [], lent: [] },
            })?.label,
        ).toBe('In gebruik');
        expect(usageLabel({ quantity: 12, usage: usage(8) })?.label).toBe(
            '8 van 12 vrij',
        );
    });

    it('does not call it in use when it is broken', () => {
        expect(usageLabel({ quantity: 1, usage: usage(0) })).toBeNull();
        expect(brokenLabel({ quantity: 1, broken_quantity: 1 })).toBe(
            'Repareren',
        );
        expect(brokenLabel({ quantity: 6, broken_quantity: 1 })).toBe(
            '1 repareren',
        );
    });

    it('is red when there are too few', () => {
        expect(usageLabel({ quantity: 12, usage: usage(-2) })).toEqual({
            tone: 'negative',
            label: '2 te weinig',
        });
    });
});

describe('usageLines', () => {
    it('names the productions that have it', () => {
        expect(
            usageLines(
                {
                    here: 1,
                    free: 0,
                    others: [
                        { name: 'Jeugdstuk', quantity: 6, until: '2027-06-20' },
                    ],
                    lent: [
                        {
                            name: 'Marieke',
                            quantity: 1,
                            until: '2027-03-14',
                            is_late: false,
                        },
                    ],
                },
                'Voorjaarsstuk',
            ),
        ).toEqual([
            'Voorjaarsstuk',
            'Jeugdstuk, 6 stuks, tot zo 20 jun',
            'Uitgeleend aan Marieke, tot zo 14 mrt',
        ]);
    });
});

it('says what something is used for', () => {
    expect(
        usageLine({
            name: 'Voorjaarsstuk',
            subject: 'Koffer',
            quantity: 2,
            until: null,
        }),
    ).toBe('Voorjaarsstuk, Koffer, 2 stuks');
});

it('leaves out a spot that is not there', () => {
    expect(whereLabel({ place: 'Schuur', spot: null })).toBe('Schuur');
    expect(whereLabel({ place: null, spot: null })).toBeNull();
});

it('splits the key of a thing', () => {
    expect(subjectOf('look_item:3')).toEqual({
        subject_type: 'look_item',
        subject_id: 3,
    });
    expect(subjectOf('')).toEqual({ subject_type: null, subject_id: null });
});
