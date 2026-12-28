import {
    baseKeymap,
    chainCommands,
    deleteSelection,
    toggleMark,
} from '@tiptap/pm/commands';
import { closeHistory, redo, undo } from '@tiptap/pm/history';
import { keymap } from '@tiptap/pm/keymap';
import type { Node } from '@tiptap/pm/model';
import type { Command, EditorState, Transaction } from '@tiptap/pm/state';
import { Plugin, TextSelection } from '@tiptap/pm/state';
import { attrsOf, textOf } from './blocks';
import type { BlockAttrs, BlockType } from './schema';
import { scriptState, setMeta } from './script-plugins';
import type { Speaker } from './speakers';
import { speakerKey, speakerPrefix } from './speakers';

/** A choice is one undo step and is not recognized again. */
export function choose(
    tr: Transaction,
    dispatch: ((tr: Transaction) => void) | undefined,
): void {
    // Choosing what already holds would leave an empty undo step.
    if (tr.docChanged) {
        dispatch?.(setMeta(closeHistory(tr), { skip: true }));
    }
}

/** The paragraph the cursor is in. */
export function currentBlock(state: EditorState): { node: Node; pos: number } {
    const { $head } = state.selection;
    const index = Math.min($head.index(0), state.doc.childCount - 1);
    const node = state.doc.child(index);

    return {
        node,
        pos: $head.depth > 0 ? $head.before(1) : $head.posAtIndex(index, 0),
    };
}

export function findBlock(
    doc: Node,
    uid: string,
): { node: Node; pos: number } | null {
    let found: { node: Node; pos: number } | null = null;

    doc.forEach((node, pos) => {
        if (attrsOf(node).uid === uid) {
            found = { node, pos };
        }
    });

    return found;
}

function selectedBlocks(state: EditorState): { node: Node; pos: number }[] {
    const { from, to } = state.selection;
    const blocks: { node: Node; pos: number }[] = [];

    state.doc.nodesBetween(from, to, (node, pos) => {
        blocks.push({ node, pos });

        return false;
    });

    return blocks;
}

/**
 * Gives a paragraph another kind. A name before the text moves to the name
 * column and back, exactly as typed.
 */
function changeType(
    tr: Transaction,
    { node, pos }: { node: Node; pos: number },
    type: BlockType,
    index: Map<string, number>,
): void {
    const attrs = attrsOf(node);
    const start = tr.mapping.map(pos);

    if (attrs.type === type) {
        return;
    }

    const next: BlockAttrs = {
        ...attrs,
        type,
        characterId: null,
        generationId: null,
        speaker: null,
        literal: type === 'free' && attrs.type === 'dialogue',
    };

    if (type === 'dialogue') {
        const prefix = speakerPrefix(textOf(node));

        if (prefix) {
            next.speaker = prefix.speaker;
            next.characterId = index.get(speakerKey(prefix.speaker)) ?? null;
            tr.delete(start + 1, start + 1 + prefix.length);
        }
    } else if (attrs.type === 'dialogue' && attrs.speaker) {
        tr.insert(start + 1, tr.doc.type.schema.text(`${attrs.speaker}: `));
    }

    tr.setNodeMarkup(start, undefined, next);
}

export const setType =
    (type: BlockType): Command =>
    (state, dispatch) => {
        const tr = state.tr;
        selectedBlocks(state).forEach((block) =>
            changeType(tr, block, type, scriptState(state).index),
        );
        choose(tr, dispatch);

        return true;
    };

/** 'Gewone tekst': this paragraph is no dialogue, whatever it starts with. */
export const makePlain =
    (uid: string): Command =>
    (state, dispatch) => {
        const block = findBlock(state.doc, uid);

        if (!block) {
            return false;
        }

        const tr = state.tr;
        changeType(tr, block, 'free', scriptState(state).index);
        choose(tr, dispatch);

        return true;
    };

export const setSpeaker =
    (speaker: Speaker): Command =>
    (state, dispatch) => {
        const tr = state.tr;

        for (const { node, pos } of selectedBlocks(state)) {
            if (attrsOf(node).type === 'dialogue') {
                tr.setNodeMarkup(pos, undefined, {
                    ...node.attrs,
                    characterId: speaker.id,
                    speaker: speaker.name,
                });
            }
        }

        choose(tr, dispatch);

        return true;
    };

export const setGeneration =
    (generationId: number | null): Command =>
    (state, dispatch) => {
        const tr = state.tr;

        for (const { node, pos } of selectedBlocks(state)) {
            if (attrsOf(node).type === 'dialogue') {
                tr.setNodeAttribute(pos, 'generationId', generationId);
            }
        }

        choose(tr, dispatch);

        return true;
    };

/**
 * Gives the lines of unknown speakers to a character, or makes them plain text
 * again for null. All in one undo step.
 */
export const resolveSpeakers =
    (choices: { speaker: string; character_id: number | null }[]): Command =>
    (state, dispatch) => {
        const tr = state.tr;
        const { locks, index } = scriptState(state);
        const byKey = new Map(
            choices.map(({ speaker, character_id }) => [
                speakerKey(speaker),
                character_id,
            ]),
        );

        state.doc.forEach((node, pos) => {
            const attrs = attrsOf(node);
            const id = byKey.get(speakerKey(attrs.speaker ?? ''));

            if (
                attrs.type !== 'dialogue' ||
                attrs.characterId !== null ||
                id === undefined ||
                (attrs.uid ?? '') in locks
            ) {
                return;
            }

            if (id === null) {
                changeType(tr, { node, pos }, 'free', index);
            } else {
                tr.setNodeAttribute(tr.mapping.map(pos), 'characterId', id);
            }
        });

        choose(tr, dispatch);

        return true;
    };

export const resolveSpeaker = (name: string, characterId: number): Command =>
    resolveSpeakers([{ speaker: name, character_id: characterId }]);

/** Lets a part start here, up to where the next one does. */
export const setPart =
    (partId: number | null): Command =>
    (state, dispatch) => {
        const first = state.selection.$from.index(0);
        const old = attrsOf(state.doc.child(first)).partId;

        if (old === partId) {
            return true;
        }

        const tr = state.tr;
        let isSamePart = true;

        state.doc.forEach((node, pos, index) => {
            if (index >= first && isSamePart) {
                isSamePart = attrsOf(node).partId === old;

                if (isSamePart) {
                    tr.setNodeAttribute(pos, 'partId', partId);
                }
            }
        });

        choose(tr, dispatch);

        return true;
    };

/** Italic. A whole paragraph changes kind, a selection gets a mark. */
export const toggleDirection: Command = (state, dispatch, view) => {
    const { node } = currentBlock(state);
    const { type } = attrsOf(node);

    if (type === 'direction') {
        return setType('free')(state, dispatch, view);
    }

    if (type === 'free' && node.childCount === 0) {
        return setType('direction')(state, dispatch, view);
    }

    return toggleMark(state.schema.marks.direction)(state, dispatch, view);
};

export const addParagraph =
    (type: BlockType): Command =>
    (state, dispatch) => {
        const { node, pos } = currentBlock(state);
        const { partId } = attrsOf(node);
        const isEmpty = node.childCount === 0 && attrsOf(node).type === 'free';
        const tr = state.tr;
        const start = isEmpty ? pos : pos + node.nodeSize;

        if (isEmpty) {
            tr.setNodeAttribute(pos, 'type', type);
        } else {
            tr.insert(start, state.schema.nodes.block.create({ type, partId }));
        }

        dispatch?.(
            tr
                .setSelection(TextSelection.create(tr.doc, start + 1))
                .scrollIntoView(),
        );

        return true;
    };

/** The next paragraph is free text again; its kind follows from what is typed. */
const enter: Command = (state, dispatch) => {
    const { block } = state.schema.nodes;
    const tr = state.tr.deleteSelection();
    const { $from } = tr.selection;

    if ($from.depth === 0) {
        return false;
    }

    const node = $from.parent;
    const { partId, type } = attrsOf(node);
    const free = block.create({ partId });

    if ($from.parentOffset === node.content.size) {
        if (
            node.childCount === 0 &&
            (type === 'direction' || type === 'heading')
        ) {
            tr.setNodeAttribute($from.before(), 'type', 'free');
        } else {
            const pos = $from.after();
            tr.insert(pos, free);
            tr.setSelection(TextSelection.create(tr.doc, pos + 1));
        }
    } else if ($from.parentOffset === 0) {
        tr.insert($from.before(), free);
    } else {
        tr.split($from.pos);
    }

    dispatch?.(setMeta(tr, { recognize: true }).scrollIntoView());

    return true;
};

/** At the start of a line the name becomes text again, to change or remove. */
const backspace: Command = (state, dispatch) => {
    const { $from, empty } = state.selection;

    if (!empty || $from.depth === 0 || $from.parentOffset > 0) {
        return false;
    }

    const block = { node: $from.parent, pos: $from.before() };
    const { type } = attrsOf(block.node);

    if (type === 'free') {
        return false;
    }

    const tr = state.tr;
    changeType(tr, block, 'free', scriptState(state).index);
    tr.setNodeAttribute(block.pos, 'literal', false);
    choose(tr, dispatch);

    return true;
};

const hardBreak: Command = (state, dispatch) => {
    dispatch?.(
        state.tr
            .replaceSelectionWith(state.schema.nodes.hardBreak.create())
            .scrollIntoView(),
    );

    return true;
};

export function keymapPlugins(): Plugin[] {
    const bold: Command = (state, dispatch, view) =>
        toggleMark(state.schema.marks.bold)(state, dispatch, view);
    const underline: Command = (state, dispatch, view) =>
        toggleMark(state.schema.marks.underline)(state, dispatch, view);

    return [
        keymap({
            Enter: enter,
            'Shift-Enter': hardBreak,
            Backspace: chainCommands(deleteSelection, backspace),
            'Mod-b': bold,
            'Mod-i': toggleDirection,
            'Mod-u': underline,
            'Mod-z': undo,
            'Mod-y': redo,
            'Shift-Mod-z': redo,
        }),
        keymap(baseKeymap),
    ];
}

export { backspace, enter };

/** Says whether the changes in this paragraph are small, like a typo. */
export const toggleMinor: Command = (state, dispatch) => {
    const { node, pos } = currentBlock(state);
    dispatch?.(state.tr.setNodeAttribute(pos, 'minor', !attrsOf(node).minor));

    return true;
};
