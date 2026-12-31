import { describe, expect, it } from 'vite-plus/test';
import type { DossierPart } from '@/types';
import {
    dossierKinds,
    emptyContent,
    findPart,
    missingKinds,
    moved,
    partName,
    shareable,
    splitTraits,
} from './dossier';

const part = (more: Partial<DossierPart>): DossierPart => ({
    kind: 'habits',
    title: null,
    content: { text: 'X' },
    is_shared: false,
    ...more,
});

describe('the parts of a dossier', () => {
    it('are called after what they are, or by their own heading', () => {
        expect(partName(part({ kind: 'drive' }), 'Douwe')).toBe(
            'Wat drijft Douwe',
        );
        expect(partName(part({ kind: 'custom', title: 'Eten' }), 'Douwe')).toBe(
            'Eten',
        );
    });

    it('can be added once, except an own heading', () => {
        const missing = missingKinds([
            part({}),
            part({ kind: 'custom', title: 'Eten' }),
        ]);
        expect(missing).not.toContain('habits');
        expect(missing).toContain('custom');
        expect(missing).toHaveLength(dossierKinds.length - 1);
    });

    it('are shared together, without the secret and what is shared', () => {
        const parts = [
            part({ id: 1 }),
            part({ id: 2, kind: 'secret' }),
            part({ id: 3, kind: 'facts', is_shared: true }),
        ];
        expect(shareable(parts).map(({ id }) => id)).toEqual([1]);
    });

    it('are found again after someone else changed them', () => {
        const parts = [
            part({ id: 8 }),
            part({ id: 9, kind: 'custom', title: 'Eten' }),
        ];
        expect(findPart(parts, { kind: 'habits' })?.id).toBe(8);
        expect(findPart(parts, { kind: 'custom', id: 9 })?.id).toBe(9);
        expect(findPart(parts, { kind: 'custom' })).toBeUndefined();
    });

    it('begin with what is asked most', () => {
        expect(emptyContent('intro').facts?.map(({ name }) => name)).toEqual([
            'Leeftijd',
            'Beroep',
            'Geboren',
            'Woont',
        ]);
        expect(emptyContent('habits')).toEqual({});
    });
});

it('moves a row to another place', () => {
    expect(moved(['a', 'b', 'c'], 0, 2)).toEqual(['b', 'c', 'a']);
    expect(moved(['a', 'b', 'c'], 2, 1)).toEqual(['a', 'c', 'b']);
});

it('reads more traits at once', () => {
    expect(splitTraits(' Koppig, handig,, ')).toEqual(['Koppig', 'handig']);
});
