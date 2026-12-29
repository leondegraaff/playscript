import { beforeAll, expect, it, vi } from 'vite-plus/test';

/* What the pages do in another language than Dutch. */

beforeAll(async () => {
    await import('@/lang/en');
    vi.resetModules();
});

it('speaks English', async () => {
    const { decimal, t } = await import('@/lib/i18n');

    expect(t('nav.members')).toBe('People');
    expect(decimal(2.5)).toBe('2.5');
});

it('writes days as in English, also halfway a sentence', async () => {
    const { dayInText, dayLabel } = await import('@/lib/planning');

    expect(dayLabel('2026-11-10')).toMatch(/^Tue,? 10 Nov$/);
    expect(dayInText('2026-11-10')).toBe(dayLabel('2026-11-10'));
});

it('writes and reads amounts as in English', async () => {
    const { amount, cents, euro } = await import('@/lib/work');

    expect(euro(102495)).toBe('€1,024.95');
    expect(amount(2495)).toBe('24.95');
    expect(cents('1,024.95')).toBe(102495);
    expect(cents('24,95')).toBe(2495);
    expect(cents('1.024')).toBeNull();
});

it('recognises an English sheet', async () => {
    const { readDate, readSheet } = await import('@/lib/task-paste');
    const { columns } = readSheet(
        'Task\tDepartment\tDue date\tWho\tNotes\nHang the posters\tSet\t12 March\tKim\tTape',
    );

    expect(columns.map(({ kind }) => kind)).toEqual([
        'title',
        'group',
        'due_date',
        'owner',
        'previous_note',
    ]);
    expect(readDate('Fri 12 March', '2027-04-17')).toBe('2027-03-12');
    expect(readDate('1 Oct 2026', '2027-04-17')).toBe('2026-10-01');
});

it('takes a British voice before another English one', async () => {
    const { deviceVoices } = await import('@/lib/voice');
    const british = { lang: 'en-GB', localService: true };
    const american = { lang: 'en-US', localService: true };
    const online = { lang: 'en-GB', localService: false };

    expect(deviceVoices([american, online, british], 'en')).toEqual([british]);
    expect(deviceVoices([american, online], 'en')).toEqual([american]);
    expect(deviceVoices([online], 'en')).toEqual([online]);
});
