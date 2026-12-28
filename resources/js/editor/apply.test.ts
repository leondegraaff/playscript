import { getSchema } from '@tiptap/core';
import { undo } from '@tiptap/pm/history';
import { EditorState, TextSelection } from '@tiptap/pm/state';
import { expect, test } from 'vite-plus/test';
import { applyBlocks } from './apply';
import type { BlockData } from './blocks';
import { blockNode, blocksOf } from './blocks';
import { scriptExtensions } from './schema';
import { scriptPlugins } from './script-plugins';

const schema = getSchema(scriptExtensions());

const block = (uid: string, text = uid): BlockData => ({
    uid,
    type: 'free',
    character_id: null,
    speaker: null,
    literal: false,
    minor: false,
    generation_id: null,
    part_id: null,
    content: text ? [{ type: 'text', text }] : [],
});

const open = (...blocks: BlockData[]) =>
    EditorState.create({
        doc: schema.nodes.doc.create(
            null,
            blocks.map((data) => blockNode(schema, data)),
        ),
        plugins: scriptPlugins([]),
    });

const at = (state: EditorState, pos: number) =>
    state.apply(state.tr.setSelection(TextSelection.create(state.doc, pos)));

const around = (state: EditorState) => {
    const { $head } = state.selection;

    return `${$head.parent.textContent.slice(0, $head.parentOffset)}|${$head.parent.textContent.slice($head.parentOffset)}`;
};

test('the document becomes equal, whatever changes', () => {
    const names = ['a', 'b', 'c', 'd', 'e', 'f'];
    let seed = 7;
    const random = (max: number) => {
        seed = (seed * 48271) % 2147483647;

        return seed % max;
    };
    const some = () =>
        names
            .filter(() => random(3))
            .sort(() => random(2) - 0.5)
            .map((uid) => block(uid, uid.repeat(1 + random(4))));

    for (let i = 0; i < 1000; i++) {
        const [from, to] = [
            [...some(), block('x')],
            [block('x'), ...some()],
        ];
        const state = open(...from);

        expect(blocksOf(state.apply(applyBlocks(state, to)).doc)).toEqual(to);
    }
});

test('the cursor stays where it was while others write around it', () => {
    const state = at(open(block('a'), block('b', 'hallo daar')), 9);
    expect(around(state)).toBe('hallo| daar');

    const next = state.apply(
        applyBlocks(state, [
            block('new', 'nieuw'),
            block('a', 'aaa'),
            block('b', 'hallo daar'),
        ]),
    );
    expect(around(next)).toBe('hallo| daar');

    const moved = state.apply(
        applyBlocks(state, [block('b', 'hallo daar'), block('a')]),
    );
    expect(around(moved)).toBe('hallo| daar');
});

test('refused text continues with the cursor in the copy', () => {
    const state = at(open(block('a', 'mijn')), 5);
    const next = state.apply(
        applyBlocks(
            state,
            [block('a', 'van een ander'), block('copy', 'mijn')],
            [{ from: 'a', to: 'copy' }],
        ),
    );

    expect(around(next)).toBe('mijn|');
});

test('undo does not touch what others wrote', () => {
    let state = at(open(block('a', 'een'), block('b', 'twee')), 4);
    state = state.apply(state.tr.insertText('!'));
    state = state.apply(
        applyBlocks(state, [
            block('new', 'x'),
            block('a', 'een!'),
            block('b', 'anders'),
        ]),
    );
    undo(state, (tr) => {
        state = state.apply(tr);
    });

    expect(state.doc.children.map((node) => node.textContent)).toEqual([
        'x',
        'een',
        'anders',
    ]);
});
