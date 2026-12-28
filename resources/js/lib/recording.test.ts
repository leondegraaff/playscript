import { describe, expect, it } from 'vite-plus/test';
import {
    bars,
    clock,
    levelOf,
    nextOpen,
    recordingFormat,
} from '@/lib/recording';
import type { RecordingGroup } from '@/types';

const lines = (...groups: RecordingGroup[]) =>
    groups.map((group) => ({ group }));

describe('recording', () => {
    it('records in what the phone can make', () => {
        expect(recordingFormat(() => true)).toBe('audio/webm;codecs=opus');
        expect(recordingFormat((format) => format === 'audio/mp4')).toBe(
            'audio/mp4',
        );
        expect(recordingFormat(() => false)).toBeUndefined();
    });

    it('goes on to the next open line and then to what was skipped', () => {
        expect(nextOpen(lines('todo', 'todo', 'done', 'again'), 1)).toBe(3);
        expect(nextOpen(lines('rejected', 'done', 'todo'), 2)).toBe(0);
        expect(nextOpen(lines('done', 'todo'), 1)).toBeNull();
    });

    it('shows as many bars, whatever the length', () => {
        expect(bars([1, 0.5], 4, false)).toEqual([1, 0.5, 0, 0]);
        expect(bars([0, 1, 0, 0.5], 2, false)).toEqual([0, 0.5]);
        expect(bars([0, 1, 0, 0.5], 2, true)).toEqual([1, 0.5]);
        expect(bars(Array<number>(601).fill(1), 40, true)).toEqual(
            Array<number>(40).fill(1),
        );
    });

    it('shows time and level', () => {
        expect(clock(5_900)).toBe('0:05');
        expect(clock(60_000)).toBe('1:00');
        expect(levelOf([0, 0])).toBe(0);
        expect(levelOf([1, -1])).toBe(1);
    });
});
