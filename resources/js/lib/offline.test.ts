import { describe, expect, it } from 'vitest';
import { mayDownload, takeApart } from '@/lib/offline';
import { addCount, subtractCount, today } from '@/lib/offline-queue';

const count = {
    production: 'x',
    scene: 1,
    revision: 2,
    times: 1,
    on: '2026-12-01',
};

describe('offline', () => {
    it('keeps one number for a scene, and the last day', () => {
        const counts = addCount([count], { ...count, on: '2026-12-03' });
        expect(counts).toEqual([{ ...count, times: 2, on: '2026-12-03' }]);
        expect(addCount(counts, { ...count, revision: 3 })).toHaveLength(2);
    });

    it('keeps what came in while sending', () => {
        const other = { ...count, scene: 2 };
        expect(
            subtractCount([{ ...count, times: 3 }, other], {
                ...count,
                times: 2,
            }),
        ).toEqual([count, other]);
        expect(subtractCount([count], count)).toEqual([]);
    });

    it('takes the day of the device', () => {
        expect(today(new Date(2026, 0, 5, 0, 10))).toBe('2026-01-05');
    });

    it('only leaves out a phone line that it knows of', () => {
        const settings = { wifi_only: true, is_automatic: true };
        expect(mayDownload(settings, 'cellular')).toBe(false);
        expect(mayDownload(settings, 'wifi')).toBe(true);
        expect(mayDownload({ ...settings, wifi_only: false }, 'cellular')).toBe(
            true,
        );
    });

    it('takes a page apart', () => {
        const page = { component: 'a', props: { text: '$& \\u003c/script>' } };
        const { template, page: found } = takeApart(
            `<body><script data-page="app" type="application/json">${JSON.stringify(page)}</script><div id="app"></div>`,
        );
        expect(found).toEqual(page);
        expect(template).toBe(
            '<body><script data-page="app" type="application/json">__PAGE__</script><div id="app"></div>',
        );
    });
});
