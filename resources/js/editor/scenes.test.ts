import { getSchema } from '@tiptap/core';
import { expect, test } from 'vite-plus/test';
import { textOf } from './blocks';
import { sceneHeading, splitScenes } from './scenes';
import { scriptExtensions } from './schema';

const schema = getSchema(scriptExtensions());
const speakers = [{ id: 1, name: 'Goof', aliases: [] }];
const paragraph = (text: string, type = 'free') =>
    schema.nodes.block.create({ type }, text ? schema.text(text) : null);
const split = (...lines: string[]) =>
    splitScenes(
        schema,
        lines.map((line) => paragraph(line)),
        speakers,
    );

test('a heading has a number and maybe a title', () => {
    expect(sceneHeading('  Scene 1 – Het vertrek ')).toEqual({
        number: '1',
        title: 'Het vertrek',
    });
    expect(sceneHeading('Scène 8: Kermis - Terug')).toEqual({
        number: '8',
        title: 'Kermis - Terug',
    });
    expect(sceneHeading('SCÈNE 14b')).toEqual({ number: '14b', title: null });
    expect(sceneHeading('Scene 5 - Rondje kermis\u200b\u200b ')?.title).toBe(
        'Rondje kermis',
    );
    expect(sceneHeading('Scène 3 Flikky', true)?.title).toBe('Flikky');
});

test('a sentence about a scene is no heading', () => {
    expect(sceneHeading('Scene 5 toevoegen')).toBeNull();
    expect(sceneHeading('Scène 1; vertrek (A)')).toBeNull();
    expect(sceneHeading('[Einde scène 1]')).toBeNull();
    expect(sceneHeading('Scène 2e poging')).toBeNull();
    expect(sceneHeading(`Scène 2. ${'woord '.repeat(40)}`)).toBeNull();
});

test('text without a heading is not cut', () => {
    expect(split('Goof: Hoi', 'Dag')).toBeNull();
});

test('the text is cut at the headings, and speakers are recognized', () => {
    const script = split(
        'Toen',
        'Scène 1 - Een',
        'Goof: Hoi',
        'Scène 2',
        'Cas: Dag',
        'Einde',
    )!;

    expect(script.before.map(textOf)).toEqual(['Toen']);
    expect(script.scenes.map(({ number, title }) => [number, title])).toEqual([
        ['1', 'Een'],
        ['2', null],
    ]);
    expect(script.scenes[0].blocks).toMatchObject([
        { type: 'dialogue', character_id: 1, speaker: 'Goof' },
    ]);
    expect(script.scenes[1].blocks).toMatchObject([
        { type: 'dialogue', character_id: null, speaker: 'Cas' },
        { type: 'free' },
    ]);
    expect(script.scenes[1].source.map(textOf)).toEqual(['Cas: Dag', 'Einde']);
});

test('a table of contents makes no scenes, and stays', () => {
    const script = split(
        'Scène 1 - Een',
        'Scène 2 - Twee',
        'De cast',
        'Scène 1 - Een',
        'Goof: Hoi',
        'Scène 2 - Twee',
        'Goof: Dag',
        'Scène 2 - Twee',
    )!;

    expect(script.before.map(textOf)).toEqual([
        'Scène 1 - Een',
        'Scène 2 - Twee',
        'De cast',
    ]);
    expect(script.scenes.map(({ number }) => number)).toEqual(['1', '2']);
    // What comes back later is a remark at the end.
    expect(script.scenes[1].source.map(textOf)).toEqual([
        'Goof: Dag',
        'Scène 2 - Twee',
    ]);
});
