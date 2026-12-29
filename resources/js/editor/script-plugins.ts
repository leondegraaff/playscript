import {
    closeHistory,
    history,
    isHistoryTransaction,
} from '@tiptap/pm/history';
import type { Node } from '@tiptap/pm/model';
import type { EditorState, Transaction } from '@tiptap/pm/state';
import { Plugin, PluginKey } from '@tiptap/pm/state';
import { attrsOf, textOf } from './blocks';
import type { Speaker, SpeakerIndex } from './speakers';
import { recognizeSpeaker, speakerIndex } from './speakers';
import { uid } from './uid';
import type { OwnRole } from '@/lib/views';
import type { Letter, ScenePart } from '@/types';

/** A comment on a paragraph, or on some words in it. */
export type Thread = {
    id: number;
    block_uid: string;
    quote: string | null;
    quote_start: number | null;
    /** The question it is about. */
    mark_id: string | null;
};

export type ScriptState = {
    speakers: Speaker[];
    index: SpeakerIndex;
    parts: ScenePart[];
    /** Who is working in which paragraph, by uid. */
    locks: Record<string, string>;
    /** The open conversations, to show where they belong. */
    threads: Thread[];
    /** The marks of questions that are resolved. */
    closed: string[];
    generations: Letter[];
    /** The roles whose lines stand out in the chosen view. */
    own: OwnRole[];
    /** In which revision a paragraph last changed, by its uid. */
    changes: Record<string, number>;
    /** Paragraphs whose recognition was undone; those are left alone. */
    dismissed: Set<string>;
};

type Meta = {
    /** Text from the server: nothing to recognize, never refused. */
    remote?: boolean;
    /** Enter: look at the finished paragraph too. */
    recognize?: boolean;
    /** A choice of the writer: nothing to recognize. */
    skip?: boolean;
    /** This change is a recognition. */
    recognized?: boolean;
    speakers?: Speaker[];
    parts?: ScenePart[];
    locks?: Record<string, string>;
    threads?: Thread[];
    closed?: string[];
    own?: OwnRole[];
    generations?: Letter[];
    changes?: Record<string, number>;
};

const scriptKey = new PluginKey<ScriptState>('script');

export const scriptState = (state: EditorState) => scriptKey.getState(state)!;

export const setMeta = (tr: Transaction, meta: Meta) =>
    tr.setMeta(scriptKey, meta);

const metaOf = (tr: Transaction) => (tr.getMeta(scriptKey) ?? {}) as Meta;

export function scriptPlugins(
    speakers: Speaker[],
    parts: ScenePart[] = [],
    generations: Letter[] = [],
): Plugin[] {
    return [history(), uidPlugin(), scriptPlugin(speakers, parts, generations)];
}

/** Gives every paragraph a uid of its own after splitting and pasting. */
function uidPlugin(): Plugin {
    return new Plugin({
        appendTransaction(transactions, _, state) {
            if (!transactions.some((tr) => tr.docChanged)) {
                return null;
            }

            const owners = new Map<string, Node>();

            // Of a split paragraph the half with the text keeps the uid.
            state.doc.forEach((node) => {
                const id = attrsOf(node).uid;
                const owner = id && owners.get(id);

                if (id && (!owner || (!owner.childCount && node.childCount))) {
                    owners.set(id, node);
                }
            });

            const tr = state.tr;
            const taken = new Set<string>();

            state.doc.forEach((node, pos) => {
                const id = attrsOf(node).uid;

                if (!id || owners.get(id) !== node || taken.has(id)) {
                    tr.setNodeAttribute(pos, 'uid', uid());
                } else {
                    taken.add(id);
                }
            });

            return tr.docChanged ? tr : null;
        },
    });
}

function scriptPlugin(
    speakers: Speaker[],
    parts: ScenePart[],
    generations: Letter[],
): Plugin<ScriptState> {
    return new Plugin<ScriptState>({
        key: scriptKey,

        state: {
            init: () => ({
                speakers,
                parts,
                generations,
                index: speakerIndex(speakers),
                locks: {},
                threads: [],
                closed: [],
                own: [],
                changes: {},
                dismissed: new Set(),
            }),
            apply(tr, value, before, after) {
                const meta = metaOf(tr);
                let next = value;

                if (meta.speakers) {
                    next = {
                        ...next,
                        speakers: meta.speakers,
                        index: speakerIndex(meta.speakers),
                    };
                }

                if (meta.parts) {
                    next = { ...next, parts: meta.parts };
                }

                if (meta.generations) {
                    next = { ...next, generations: meta.generations };
                }

                if (meta.locks) {
                    next = { ...next, locks: meta.locks };
                }

                if (meta.changes) {
                    next = { ...next, changes: meta.changes };
                }

                if (meta.own) {
                    next = { ...next, own: meta.own };
                }

                if (meta.threads) {
                    next = { ...next, threads: meta.threads };
                }

                if (meta.closed) {
                    next = { ...next, closed: meta.closed };
                }

                if (isHistoryTransaction(tr)) {
                    next = {
                        ...next,
                        dismissed: dismiss(value.dismissed, before, after),
                    };
                }

                return next;
            },
        },

        filterTransaction(tr, state) {
            if (!tr.docChanged || metaOf(tr).remote) {
                return true;
            }

            const { locks } = scriptState(state);

            if (Object.keys(locks).length === 0) {
                return true;
            }

            const locked = (doc: Node) =>
                doc.children.filter(
                    (node) => (attrsOf(node).uid ?? '') in locks,
                );
            const after = locked(tr.doc);

            return locked(state.doc).every((node) =>
                after.some((other) => other.eq(node)),
            );
        },

        appendTransaction(transactions, before, state) {
            const metas = transactions.map(metaOf);

            // What is typed next is undone apart from a recognition or choice.
            if (metas.some((meta) => meta.recognized || meta.skip)) {
                return closeHistory(state.tr);
            }

            if (
                !transactions.some((tr) => tr.docChanged) ||
                transactions.some(isHistoryTransaction) ||
                metas.some((meta) => meta.remote)
            ) {
                return null;
            }

            const isPaste = transactions.some(
                (tr) =>
                    tr.getMeta('paste') ||
                    ['paste', 'drop'].includes(tr.getMeta('uiEvent')),
            );
            const tr = state.tr;

            const isEnter = metas.some((meta) => meta.recognize);

            if (isPaste || isEnter) {
                const blocks = new Map(
                    [
                        ...changedBlocks(before, state),
                        ...(isEnter ? finishedBlock(state) : []),
                    ].map((block) => [block.pos, block]),
                );

                for (const { node, pos } of blocks.values()) {
                    recognizeBlock(tr, node, pos, scriptState(state));
                }
            } else {
                recognizeTyping(tr, before, state);
            }

            if (tr.docChanged) {
                recognizeDirections(tr, before, state);

                return setMeta(closeHistory(tr), { recognized: true });
            }

            recognizeDirections(tr, before, state);

            return tr.docChanged ? tr : null;
        },
    });
}

/** Turns 'Goof: Goh' into a line of Goof. */
function recognizeBlock(
    tr: Transaction,
    node: Node,
    pos: number,
    { index, dismissed }: ScriptState,
): void {
    const attrs = attrsOf(node);
    const found =
        attrs.type === 'free' &&
        !attrs.literal &&
        !dismissed.has(attrs.uid ?? '') &&
        recognizeSpeaker(textOf(node), index);

    if (found) {
        const start = tr.mapping.map(pos);
        tr.setNodeMarkup(start, undefined, {
            ...attrs,
            type: 'dialogue',
            characterId: found.characterId,
            speaker: found.speaker,
        });
        tr.delete(start + 1, start + 1 + found.length);
    }
}

/**
 * Only when the cursor passes the colon and the space, so the text never jumps
 * later. Dictation and word suggestions pass it with several words at once.
 */
function recognizeTyping(
    tr: Transaction,
    before: EditorState,
    state: EditorState,
): void {
    const { $from, empty } = state.selection;
    const node = $from.parent;

    if (!empty || node.type.name !== 'block') {
        return;
    }

    const line = textOf(node).slice(0, $from.parentOffset);
    const found = recognizeSpeaker(line, scriptState(state).index);
    const { $from: $old } = before.selection;
    const passed =
        $old.depth > 0 && attrsOf($old.parent).uid === attrsOf(node).uid
            ? $old.parentOffset
            : 0;

    if (found && /\s/.test(line[found.length - 1]) && passed < found.length) {
        recognizeBlock(tr, node, $from.before(), scriptState(state));
    }
}

/** A paragraph in italics as a whole is a direction as a whole. */
function recognizeDirections(
    tr: Transaction,
    before: EditorState,
    state: EditorState,
): void {
    const { direction } = state.schema.marks;

    for (const { pos } of changedBlocks(before, state)) {
        const start = tr.mapping.map(pos);
        const node = tr.doc.nodeAt(start);

        if (
            node &&
            attrsOf(node).type === 'free' &&
            /\S/.test(textOf(node)) &&
            node.children.every(
                (child) =>
                    !child.isText ||
                    !/\S/.test(child.text ?? '') ||
                    direction.isInSet(child.marks),
            )
        ) {
            tr.setNodeAttribute(start, 'type', 'direction');
            tr.removeMark(start + 1, start + 1 + node.content.size, direction);
            tr.removeStoredMark(direction);
        }
    }
}

type Found = { node: Node; pos: number };

/** The paragraphs that differ from before; ProseMirror reuses the others. */
function changedBlocks(before: EditorState, state: EditorState): Found[] {
    const old = new Set(before.doc.children);
    const blocks: Found[] = [];

    state.doc.forEach((node, pos) => {
        if (!old.has(node)) {
            blocks.push({ node, pos });
        }
    });

    return blocks;
}

/** After enter the finished paragraph is the one before the cursor. */
function finishedBlock(state: EditorState): Found[] {
    const { $from } = state.selection;
    const index = $from.index(0);

    return $from.depth > 0 && index > 0
        ? [
              {
                  node: state.doc.child(index - 1),
                  pos: $from.posAtIndex(index - 1, 0),
              },
          ]
        : [];
}

function dismiss(
    dismissed: Set<string>,
    before: EditorState,
    after: EditorState,
): Set<string> {
    const lines = new Set(
        before.doc.children
            .map(attrsOf)
            .filter(({ type }) => type === 'dialogue')
            .map((attrs) => attrs.uid),
    );
    const undone = after.doc.children
        .map(attrsOf)
        .filter((attrs) => attrs.type === 'free' && lines.has(attrs.uid))
        .map((attrs) => attrs.uid ?? '');

    return undone.length ? new Set([...dismissed, ...undone]) : dismissed;
}
