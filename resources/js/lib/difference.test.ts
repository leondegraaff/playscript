import { expect, it } from 'vite-plus/test';
import { difference } from './difference';

it('finds the words that differ', () => {
    expect(
        difference(
            'Een lamp kan niet moe zijn.',
            'Een lamp wordt nooit moe zijn.',
        ),
    ).toEqual(['Een lamp ', 'kan niet ', 'wordt nooit ', 'moe zijn.']);
});

it('handles words that were added, removed or all new', () => {
    expect(difference('ja ja', 'ja ja ja')).toEqual(['ja ', '', 'ja ', 'ja']);
    expect(difference('Nu wel.', 'Nu')).toEqual(['', 'Nu wel.', 'Nu', '']);
    expect(difference('', 'nieuw')).toEqual(['', '', 'nieuw', '']);
    expect(difference('zelfde', 'zelfde')).toEqual(['zelfde', '', '', '']);
});
