import { getSchema } from '@tiptap/core';
import { EditorState, TextSelection } from '@tiptap/pm/state';
import type { Command } from '@tiptap/pm/state';
import { expect, test } from 'vite-plus/test';
import type { BlockData } from './blocks';
import { blockNode, blocksOf } from './blocks';
import { setGeneration, setType } from './commands';
import { scriptExtensions } from './schema';
import { scriptPlugins } from './script-plugins';

const schema = getSchema(scriptExtensions());
const block = (uid: string, type: BlockData['type']): BlockData => ({
    uid,
    type,
    character_id: type === 'dialogue' ? 1 : null,
    generation_id: null,
    speaker: null,
    literal: false,
    minor: false,
    part_id: null,
    content: [{ type: 'text', text: 'Kom je mee?' }],
});

test('all chosen lines get the generation, and only lines', () => {
    const doc = schema.topNodeType.create(
        null,
        [
            block('a', 'dialogue'),
            block('b', 'direction'),
            block('c', 'dialogue'),
            block('d', 'dialogue'),
        ].map((each) => blockNode(schema, each)),
    );
    let state = EditorState.create({ doc, plugins: scriptPlugins([]) });
    const end = [0, 1, 2].reduce((at, i) => at + doc.child(i).nodeSize, 0) - 3;
    state = state.apply(
        state.tr.setSelection(TextSelection.create(doc, 3, end)),
    );
    const run = (command: Command) =>
        command(state, (tr) => (state = state.apply(tr)));
    const generations = () =>
        blocksOf(state.doc).map(({ generation_id }) => generation_id);

    run(setGeneration(7));
    expect(generations()).toEqual([7, null, 7, null]);

    run(setType('free'));
    expect(generations()).toEqual([null, null, null, null]);
});
