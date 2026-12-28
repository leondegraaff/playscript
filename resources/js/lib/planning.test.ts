import { expect, it } from 'vite-plus/test';
import { addDays, answerLabel, countLabel, dayLabel } from '@/lib/planning';
import type { Answer } from '@/types';

const answer = (
    status: Answer['status'],
    from: string | null = null,
    until: string | null = null,
): Answer => ({ status, from, until });

it('names a day', () => {
    expect(dayLabel('2026-11-10')).toBe('Di 10 nov');
});

it('counts days over the end of a month and over the change of the clock', () => {
    expect(addDays('2026-10-20', 7)).toBe('2026-10-27');
    expect(addDays('2026-12-29', 7)).toBe('2027-01-05');
});

it('names an answer with its time', () => {
    expect(answerLabel(answer('partial', '20:00'))).toBe('Vanaf 20:00');
    expect(answerLabel(answer('partial', null, '21:00'))).toBe('Tot 21:00');
    expect(answerLabel(answer('partial', '20:00', '21:00'))).toBe(
        '20:00 tot 21:00',
    );
});

it('counts only who can, and names the doubtful apart', () => {
    expect(countLabel([answer('yes'), answer('no'), answer('none')])).toBe('1');
    expect(
        countLabel([
            answer('yes'),
            answer('partial', '20:00'),
            answer('maybe'),
        ]),
    ).toBe('1, plus 1 met tijd, plus 1 misschien');
});
