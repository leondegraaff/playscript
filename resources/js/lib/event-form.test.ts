import { expect, it } from 'vite-plus/test';
import { slotTimes } from '@/lib/event-form';

it('fits whole slots in the evening', () => {
    expect(slotTimes('19:00', '20:10', 20)).toEqual([
        '19:00',
        '19:20',
        '19:40',
    ]);
    expect(slotTimes('19:00', '19:10', 20)).toEqual([]);
    expect(slotTimes('19:00', '21:00', 0)).toEqual([]);
});
