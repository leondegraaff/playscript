import { getSchema } from '@tiptap/core';
import { undo } from '@tiptap/pm/history';
import { Fragment, Slice } from '@tiptap/pm/model';
import type { Command } from '@tiptap/pm/state';
import { EditorState, TextSelection } from '@tiptap/pm/state';
import { expect, test } from 'vite-plus/test';
import {
    addAnnotation,
    annotationsAt,
    changeAnnotation,
    findQuote,
    guessDirection,
    renewAnnotations,
    speakersIn,
} from './annotations';
import type { AnnotationAttrs } from './annotations';
import type { BlockData } from './blocks';
import { blockKey, blocksOf } from './blocks';
import { scriptExtensions } from './schema';
import { scriptPlugins } from './script-plugins';

const schema = getSchema(scriptExtensions());

const start = (text: string) =>
    EditorState.create({
        doc: schema.nodes.doc.create(null, [
            schema.nodes.block.create({ uid: 'a' }, schema.text(text)),
        ]),
        plugins: scriptPlugins([]),
    });

function run(state: EditorState, command: Command): EditorState {
    let next = state;
    command(state, (tr) => (next = state.apply(tr)));

    return next;
}

const select = (state: EditorState, from: number, to = from) =>
    state.apply(
        state.tr.setSelection(TextSelection.create(state.doc, from, to)),
    );

const prop: Omit<AnnotationAttrs, 'id'> = {
    kind: 'prop',
    subjects: [1],
    direction: null,
    note: null,
};

const marked = (block: BlockData) =>
    block.content.flatMap((node) =>
        node.type === 'text' && node.marks ? [node.text] : [],
    );

test('marking takes the words without the spaces around them', () => {
    const state = run(
        select(start('Met een band binnen'), 4, 14),
        addAnnotation(prop),
    );

    expect(marked(blocksOf(state.doc)[0])).toEqual(['een band']);
    expect(marked(blocksOf(run(state, undo).doc)[0])).toEqual([]);
});

test('marks may overlap, also of the same kind', () => {
    let state = run(
        select(start('Marilou komt op met een band'), 1, 29),
        addAnnotation({ ...prop, kind: 'entrance', direction: 'on' }),
    );
    state = run(select(state, 21, 29), addAnnotation(prop));
    state = run(select(state, 25, 29), addAnnotation(prop));

    expect(annotationsAt(select(state, 27)).map(({ kind }) => kind)).toEqual([
        'entrance',
        'prop',
        'prop',
    ]);
    expect(annotationsAt(select(state, 3))).toHaveLength(1);
});

test('typing after a mark is not marked', () => {
    let state = run(select(start('een band'), 1, 9), addAnnotation(prop));
    state = select(state, 9);
    state = state.apply(state.tr.insertText(' erbij'));

    expect(marked(blocksOf(state.doc)[0])).toEqual(['een band']);
});

test('a mark changes and disappears as a whole', () => {
    let state = run(select(start('een band'), 1, 9), addAnnotation(prop));
    const before = blocksOf(state.doc)[0];
    const [{ id }] = annotationsAt(select(state, 3));

    state = run(state, changeAnnotation(id, { subjects: [2] }));
    expect(annotationsAt(select(state, 3))).toEqual([
        { ...prop, id, subjects: [2] },
    ]);
    // The server has to hear about it.
    expect(blockKey(blocksOf(state.doc)[0])).not.toBe(blockKey(before));

    state = run(state, changeAnnotation(id, null));
    expect(annotationsAt(select(state, 3))).toEqual([]);
});

test('a copy gets an id of its own, moved words keep theirs', () => {
    const state = run(select(start('een band'), 1, 9), addAnnotation(prop));
    const slice = new Slice(Fragment.from(state.doc.firstChild!), 1, 1);
    const id = (from: Slice) =>
        from.content.firstChild!.firstChild!.marks[0].attrs.id as string;

    expect(id(renewAnnotations(slice, state.doc))).not.toBe(id(slice));
    expect(id(renewAnnotations(slice, start('leeg').doc))).toBe(id(slice));
});

test('names and the direction are guessed from the words', () => {
    const speakers = [
        { id: 1, name: 'Cassander', aliases: ['Cas'] },
        { id: 2, name: 'Vader Marilou', aliases: [] },
        { id: 3, name: 'Cassie', aliases: [] },
    ];

    expect(speakersIn('Cas en vader Marilou komen op.', speakers)).toEqual([
        1, 2,
    ]);
    expect(guessDirection('Cassander en Jolien komen op')).toBe('on');
    expect(guessDirection('De klant verlaat de platenzaak')).toBe('off');
    expect(guessDirection('Goof gaat af.')).toBe('off');
});

test('a comment finds its words again', () => {
    expect(findQuote('de band en de band', 'band', 14)).toBe(14);
    expect(findQuote('o de band', 'band', 3)).toBe(5);
    expect(findQuote('de lamp', 'band', 3)).toBeNull();
});
