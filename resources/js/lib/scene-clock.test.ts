import { expect, test } from 'vitest';
import { back, elapsed, next, pause, resume, start } from '@/lib/scene-clock';

const keys = ['1', '2', '3'];

test('a pause does not count', () => {
    const running = start(0, 0);
    const resumed = resume(pause(running, 10_000), 60_000);

    expect(elapsed(resumed, 65_000)).toBe(15_000);
    expect(next(resumed, keys, 65_000).times).toEqual({ 1: 15 });
});

test('going back gives the time to the scene before', () => {
    const second = next(start(0, 0), keys, 40_000);
    const first = back(second, keys, 43_000);

    expect(first).toMatchObject({ step: 0, times: {} });
    expect(elapsed(first, 50_000)).toBe(50_000);
});

test('a wrong tap is not a scene', () => {
    expect(next(start(1, 0), keys, 2000)).toMatchObject({ step: 2, times: {} });
});
