import { expect, test } from 'vite-plus/test';
import type { Speaker } from './speakers';
import { recognizeSpeaker, speakerIndex, suggestSpeaker } from './speakers';

const speakers: Speaker[] = [
    { id: 1, name: 'Goof', aliases: [] },
    { id: 2, name: 'Cassander', aliases: ['Koos'] },
    { id: 3, name: 'Vader Marilou', aliases: [] },
    { id: 4, name: 'Aleid', aliases: [] },
];
const index = speakerIndex(speakers);
const who = (line: string) => {
    const result = recognizeSpeaker(line, index);

    return (
        result && [
            result.speaker,
            result.characterId,
            line.slice(result.length),
        ]
    );
};

test('a line that starts with a name or alias belongs to that character', () => {
    expect(who('Goof: Kijk, daar komt de trein')).toEqual([
        'Goof',
        1,
        'Kijk, daar komt de trein',
    ]);
    expect(who('koos:Hoi')).toEqual(['koos', 2, 'Hoi']);
    expect(who('  Vader  Marilou : Hoi')).toEqual(['Vader Marilou', 3, 'Hoi']);
    expect(who('Goof: Kijk: daar!')).toEqual(['Goof', 1, 'Kijk: daar!']);
});

test.each([
    'Cas',
    'Klant 2',
    'Vaste klant 1',
    'Moeder Marilou',
    'Anna en Famke',
    'Zoë',
    'Jan-Peter',
    'Omroeper',
])("'%s' is an unknown speaker", (name) => {
    expect(who(`${name}: Welke trein?`)).toEqual([name, null, 'Welke trein?']);
});

test.each([
    'Nog uitzoeken: hoe laat was dat in 1974?',
    'Cas, kijk eens goed',
    'Aanwezig: Goof en Cassander',
    'Muziek: Avond',
    'Deel 1: Nadine & Marilou',
    'Scène 8: Kermis',
    'Om 10:30 gaat de deur open',
    'https://example.com',
    'En toen zei hij: kom maar',
    ': niets',
    'Goof',
])("'%s' stays text", (line) => {
    expect(who(line)).toBeNull();
});

test('suggests who is meant', () => {
    const suggest = (name: string) => suggestSpeaker(name, speakers)?.name;

    expect(suggest('Cas')).toBe('Cassander');
    expect(suggest('Casander')).toBe('Cassander');
    expect(suggest('Vader')).toBe('Vader Marilou');
    expect(suggest('Snoes')).toBeUndefined();
});

test('invisible spaces of Google Docs do not hide a speaker', () => {
    expect(
        recognizeSpeaker('Goof\u200b :\u200bHoi', new Map([['goof', 1]])),
    ).toEqual({ speaker: 'Goof', length: 8, characterId: 1 });
});
