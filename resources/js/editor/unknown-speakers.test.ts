import { expect, test } from 'vite-plus/test';
import type { SpeakerChoice } from './unknown-speakers';
import { likelyAlias, mergeNames, toRequest } from './unknown-speakers';

const names = ['Cassander', 'Cas', 'Vader Cassander', 'An'].map((name) => ({
    name,
    count: 1,
}));

test('the same name in the text and elsewhere is one line', () => {
    expect(
        mergeNames([{ name: 'Cas', count: 2 }], [{ name: 'CAS', count: 3 }]),
    ).toEqual([{ name: 'Cas', count: 5 }]);
});

test('only a shortened name may be an alias', () => {
    const speakers = [{ id: 7, name: 'Annabel', aliases: [] }];
    const choose = (name: string) =>
        likelyAlias({ name, count: 1 }, names, speakers);

    expect(names.map(({ name }) => choose(name))).toEqual([
        null,
        'name:Cassander',
        null,
        null,
    ]);
    expect(choose('Anna')).toBe('character:7');
});

test('only choices that can be carried out are sent', () => {
    const choices = new Map<string, SpeakerChoice>([
        ['Cassander', 'new'],
        ['Cas', 'name:Cassander'],
        ['Vader Cassander', 'name:An'],
        ['An', 'plain'],
    ]);

    expect(toRequest(names, choices)).toEqual([
        { speaker: 'Cassander' },
        { speaker: 'Cas', alias_of: 'Cassander' },
        { speaker: 'An', is_plain: true },
    ]);
});
