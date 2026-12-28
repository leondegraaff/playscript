import { expect, it } from 'vitest';
import { duration, seconds } from './duration';

it('writes and reads minutes and seconds', () => {
    expect([125, 9, 600].map(duration)).toEqual(['2:05', '0:09', '10:00']);
    expect(['2:05', '125', '0:9', '1:75', 'kort', ''].map(seconds)).toEqual([
        125,
        125,
        9,
        null,
        null,
        null,
    ]);
});
