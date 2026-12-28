import { expect, it } from 'vite-plus/test';
import { googleCalendar, webcal } from '@/lib/calendar';

it('makes a link for a calendar app', () => {
    const url = 'https://script.test/calendar/abc.ics';

    expect(webcal(url)).toBe('webcal://script.test/calendar/abc.ics');
    expect(googleCalendar(url)).toBe(
        'https://calendar.google.com/calendar/render?cid=webcal%3A%2F%2Fscript.test%2Fcalendar%2Fabc.ics',
    );
});
