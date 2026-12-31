import { expect, it } from 'vite-plus/test';
import { cn } from './utils';

it('keeps a colour next to a size, and only the last of each', () => {
    expect(cn('text-on-slate', 'text-body')).toBe('text-on-slate text-body');
    expect(cn('text-small text-muted', 'text-ui')).toBe('text-muted text-ui');
});
