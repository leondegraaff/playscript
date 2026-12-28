import type { Node } from '@tiptap/pm/model';
import type { EditorState, Transaction } from '@tiptap/pm/state';
import { TextSelection } from '@tiptap/pm/state';
import type { BlockData } from './blocks';
import { attrsOf, blockNode } from './blocks';
import { setMeta } from './script-plugins';

/**
 * Makes the document equal to `blocks`, changing only what differs, so that
 * the cursor and the undo steps of this writer survive.
 */
export function applyBlocks(
    state: EditorState,
    blocks: BlockData[],
    copies: { from: string; to: string }[] = [],
): Transaction {
    const tr = state.tr;
    const anchor = locate(state, state.selection.anchor);
    const head = locate(state, state.selection.head);
    const nodes = blocks.map((block) => blockNode(state.schema, block));

    if (nodes.length === 0) {
        nodes.push(state.schema.nodes.block.create());
    }

    const wanted = new Set(nodes.map((node) => attrsOf(node).uid));
    let pos = 0;

    // Insert first: a document is never empty.
    nodes.forEach((node) => {
        const id = attrsOf(node).uid;
        let current = tr.doc.nodeAt(pos);

        while (current && !wanted.has(attrsOf(current).uid)) {
            if (tr.doc.childCount === 1) {
                break;
            }

            tr.delete(pos, pos + current.nodeSize);
            current = tr.doc.nodeAt(pos);
        }

        if (current && attrsOf(current).uid === id) {
            update(tr, pos, current, node);
        } else {
            tr.insert(pos, node);
            remove(tr, id, pos + node.nodeSize);
        }

        pos += node.nodeSize;
    });

    if (pos < tr.doc.content.size) {
        tr.delete(pos, tr.doc.content.size);
    }

    if (!tr.docChanged) {
        return setMeta(tr, { remote: true });
    }

    if (anchor && head) {
        const renamed = new Map(copies.map(({ from, to }) => [from, to]));
        const position = (point: Point) => {
            const id = renamed.get(point.uid) ?? point.uid;
            let found: number | null = null;

            tr.doc.forEach((node, start) => {
                if (attrsOf(node).uid === id) {
                    found =
                        start + 1 + Math.min(point.offset, node.content.size);
                }
            });

            return found;
        };
        const isMoved =
            copies.some(({ from }) => from === head.uid) ||
            locate({ doc: tr.doc }, tr.selection.head)?.uid !== head.uid;
        const [a, h] = [position(anchor), position(head)];

        if (isMoved && a !== null && h !== null) {
            tr.setSelection(TextSelection.create(tr.doc, a, h));
        }
    }

    return setMeta(tr.setMeta('addToHistory', false), { remote: true });
}

type Point = { uid: string; offset: number };

function locate(state: { doc: Node }, pos: number): Point | null {
    const $pos = state.doc.resolve(pos);

    return $pos.depth > 0
        ? {
              uid: attrsOf($pos.node(1)).uid ?? '',
              offset: $pos.pos - $pos.start(1),
          }
        : null;
}

/** Replaces only the letters that differ. */
function update(tr: Transaction, pos: number, from: Node, to: Node): void {
    const start = from.content.findDiffStart(to.content);
    const end = from.content.findDiffEnd(to.content);

    if (start !== null && end) {
        const overlap = Math.max(0, start - Math.min(end.a, end.b));
        tr.replace(
            pos + 1 + start,
            pos + 1 + end.a + overlap,
            to.slice(start, end.b + overlap),
        );
    }

    if (!from.hasMarkup(to.type, to.attrs)) {
        tr.setNodeMarkup(pos, undefined, to.attrs);
    }
}

function remove(tr: Transaction, uid: string | null, after: number): void {
    let found: { from: number; to: number } | null = null;

    tr.doc.forEach((node, pos) => {
        if (pos >= after && attrsOf(node).uid === uid) {
            found = { from: pos, to: pos + node.nodeSize };
        }
    });

    if (found) {
        const { from, to } = found;
        tr.delete(from, to);
    }
}
