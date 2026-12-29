import type { Mark, Node } from '@tiptap/pm/model';
import { Fragment, Slice } from '@tiptap/pm/model';
import type { Command, EditorState } from '@tiptap/pm/state';
import { choose } from './commands';
import type { Speaker } from './speakers';
import { uid } from './uid';
import type { AnnotationKind } from '@/types';

export type AnnotationAttrs = {
    /** Fixed for as long as the mark exists. */
    id: string;
    kind: AnnotationKind;
    /** What it points at: characters, a prop, a set element or a music item. */
    subjects: number[];
    direction: 'on' | 'off' | null;
    /** What to call the cue, when the marked words do not say it. */
    note: string | null;
};

/** In the order of the toolbar. */
export const annotationKinds: AnnotationKind[] = [
    'entrance',
    'prop',
    'set',
    'light',
    'sound',
    'music',
    'question',
];

const attrsOf = (mark: Mark) => mark.attrs as AnnotationAttrs;

const annotationsOf = (marks: readonly Mark[]) =>
    marks.filter((mark) => mark.type.name === 'annotation').map(attrsOf);

/** The marks the cursor is in, or that the selection touches. */
export function annotationsAt(state: EditorState): AnnotationAttrs[] {
    const { empty, from, to, $from } = state.selection;
    const found = new Map<string, AnnotationAttrs>();
    const add = (marks: readonly Mark[]) =>
        annotationsOf(marks).forEach((attrs) => found.set(attrs.id, attrs));

    if (empty) {
        add($from.nodeBefore?.marks ?? []);
        add($from.nodeAfter?.marks ?? []);
    } else {
        state.doc.nodesBetween(from, to, (node) => add(node.marks));
    }

    return [...found.values()];
}

/** The selected words without the spaces around them. */
export function selectedText(state: EditorState): {
    from: number;
    to: number;
    text: string;
} {
    const { from, to } = state.selection;
    const text = state.doc.textBetween(from, to, '\n', '\n');
    const isOneBlock = state.selection.$from.sameParent(state.selection.$to);

    // Between paragraphs one letter is no longer one position.
    return isOneBlock
        ? {
              from: from + (text.length - text.trimStart().length),
              to: to - (text.length - text.trimEnd().length),
              text: text.trim(),
          }
        : { from, to, text: text.trim() };
}

export const addAnnotation =
    (attrs: Omit<AnnotationAttrs, 'id'>, id = uid()): Command =>
    (state, dispatch) => {
        const { from, to, text } = selectedText(state);

        if (text === '') {
            return false;
        }

        choose(
            state.tr.addMark(
                from,
                to,
                state.schema.marks.annotation.create({ ...attrs, id }),
            ),
            dispatch,
        );

        return true;
    };

/** Changes a mark everywhere it is, or takes it away. */
export const changeAnnotation =
    (id: string, attrs: Partial<AnnotationAttrs> | null): Command =>
    (state, dispatch) => {
        const tr = state.tr;

        state.doc.descendants((node, pos) => {
            const mark = node.marks.find(
                (mark) =>
                    mark.type.name === 'annotation' && attrsOf(mark).id === id,
            );

            if (mark) {
                const end = pos + node.nodeSize;
                tr.removeMark(pos, end, mark);

                if (attrs) {
                    tr.addMark(
                        pos,
                        end,
                        mark.type.create({ ...mark.attrs, ...attrs, id }),
                    );
                }
            }
        });

        choose(tr, dispatch);

        return true;
    };

/** A copy of marked words is a mark of its own; moved words keep theirs. */
export function renewAnnotations(slice: Slice, doc: Node): Slice {
    const taken = new Set<string>();
    doc.descendants((node) =>
        annotationsOf(node.marks).forEach(({ id }) => taken.add(id)),
    );

    if (taken.size === 0) {
        return slice;
    }

    const renewed = new Map<string, string>();
    const renew = (mark: Mark) => {
        if (mark.type.name !== 'annotation' || !taken.has(attrsOf(mark).id)) {
            return mark;
        }

        const { id } = attrsOf(mark);
        renewed.set(id, renewed.get(id) ?? uid());

        return mark.type.create({ ...mark.attrs, id: renewed.get(id) });
    };
    const walk = (fragment: Fragment): Fragment =>
        Fragment.from(
            fragment.content.map((node) =>
                node.isText
                    ? node.mark(node.marks.map(renew))
                    : node.copy(walk(node.content)),
            ),
        );

    return new Slice(walk(slice.content), slice.openStart, slice.openEnd);
}

/** The characters named in these words. */
export function speakersIn(text: string, speakers: Speaker[]): number[] {
    const words = ` ${text.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, ' ')} `;

    return speakers
        .filter(({ name, aliases }) =>
            [name, ...aliases].some((each) =>
                words.includes(
                    ` ${each
                        .toLowerCase()
                        .replace(/[^\p{L}\p{N}]+/gu, ' ')
                        .trim()} `,
                ),
            ),
        )
        .map(({ id }) => id);
}

/** A first guess; the writer decides. */
export const guessDirection = (text: string): 'on' | 'off' =>
    /(^|[^\p{L}])(af|weg|vertrek(t|ken)|verlaat|verlaten)(?!\p{L})/iu.test(text)
        ? 'off'
        : 'on';

/** Where the words of a comment are now, closest to where they were. */
export function findQuote(
    text: string,
    quote: string,
    start: number,
): number | null {
    let best: number | null = null;

    for (
        let index = text.indexOf(quote);
        index >= 0;
        index = text.indexOf(quote, index + 1)
    ) {
        if (best === null || Math.abs(index - start) < Math.abs(best - start)) {
            best = index;
        }
    }

    return best;
}
