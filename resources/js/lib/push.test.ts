import { expect, it } from 'vite-plus/test';
import { bytesOf, supportOf } from '@/lib/push';

const phone = {
    userAgent: 'Mozilla/5.0 (Linux; Android 15) Chrome/140',
    maxTouchPoints: 5,
    isStandalone: false,
    hasPush: true,
};
const iphone = {
    ...phone,
    userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)',
    hasPush: false,
};

it('offers push where the browser has it', () => {
    expect(supportOf(phone)).toBe('available');
    expect(supportOf({ ...phone, hasPush: false })).toBe('none');
});

it('asks an iPhone or iPad to install first', () => {
    const ipad = { ...iphone, userAgent: 'Mozilla/5.0 (Macintosh; Intel)' };

    expect(supportOf(iphone)).toBe('install');
    expect(supportOf(ipad)).toBe('install');
    expect(supportOf({ ...ipad, maxTouchPoints: 0 })).toBe('none');
    expect(supportOf({ ...iphone, isStandalone: true, hasPush: true })).toBe(
        'available',
    );
    // Too old for push, also on the home screen.
    expect(supportOf({ ...iphone, isStandalone: true })).toBe('none');
});

it('reads a key without padding', () => {
    expect([...bytesOf('-_8A')]).toEqual([251, 255, 0]);
    expect([...bytesOf('AQ')]).toEqual([1]);
});
