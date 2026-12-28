import { expect, test } from 'vite-plus/test';
import { t } from './i18n';

test('returns the Dutch text', () => {
    expect(t('nav.members')).toBe('Mensen');
});

test('replaces placeholders, also when the value looks like one', () => {
    expect(t('passkeys.default_name', { browser: ':os', os: 'Mac' })).toBe(
        ':os op Mac',
    );
});

test('leaves an unknown placeholder visible', () => {
    expect(t('dashboard.greeting')).toBe('Hoi :name');
});
