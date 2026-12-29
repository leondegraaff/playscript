import { describe, expect, it } from 'vitest';
import type { LabelFormat } from '@/types';
import { formatName, printQuery, usualFormat } from './labels';

const format = (key: string, name: string | null = null) =>
    ({ key, name, width: 63.5, height: 38, is_roll: false }) as LabelFormat;
const formats = [
    format('item'),
    format('tag'),
    format('owner'),
    format('7', 'Avery'),
];

describe('labels', () => {
    it('names a format with its size', () => {
        expect(formatName(formats[3])).toBe('Avery (63,5 × 38 mm)');
    });

    it('takes what was used last, if it is still there', () => {
        expect(usualFormat(formats, 'prop', '7')).toBe('7');
        expect(usualFormat(formats, 'clothing', '8')).toBe('tag');
        expect(usualFormat(formats, 'set', null)).toBe('owner');
    });

    it('asks only for what is wanted', () => {
        expect(printQuery(formats[0], { i1: 6, i2: 0, i3: 1 }, 4)).toEqual({
            format: 'item',
            labels: 'i1:6,i3:1',
            start: 4,
        });
        expect(
            printQuery({ ...formats[0], is_roll: true }, { i1: 1 }, 4),
        ).toEqual({ format: 'item', labels: 'i1:1' });
    });
});
