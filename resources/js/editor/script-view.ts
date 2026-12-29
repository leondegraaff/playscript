import type { Node } from '@tiptap/pm/model';
import { Fragment, Slice } from '@tiptap/pm/model';
import type { EditorState } from '@tiptap/pm/state';
import { Plugin, TextSelection } from '@tiptap/pm/state';
import type { EditorView, NodeView } from '@tiptap/pm/view';
import { Decoration, DecorationSet } from '@tiptap/pm/view';
import type { AnnotationAttrs } from './annotations';
import { findQuote, renewAnnotations } from './annotations';
import { attrsOf, textOf } from './blocks';
import { currentBlock } from './commands';
import { questionsIn } from './questions';
import type { BlockAttrs } from './schema';
import type { ScriptState } from './script-plugins';
import { scriptState } from './script-plugins';
import type { UnknownName } from './unknown-speakers';
import { mergeNames } from './unknown-speakers';
import { t } from '@/lib/i18n';
import { isOwnLine } from '@/lib/views';

/** What a paragraph shows besides its own text. */
type Extras = {
    name: string;
    isUnknown: boolean;
    isOwn: boolean;
    lockedBy: string | null;
    partTitle: string | null;
    partId: number | null;
};

export function speakerName(
    attrs: BlockAttrs,
    { speakers, generations }: ScriptState,
) {
    return [
        speakers.find(({ id }) => id === attrs.characterId)?.name ??
            attrs.speaker ??
            t('editor.speaker'),
        generations.find(({ id }) => id === attrs.generationId)?.letter,
    ]
        .filter(Boolean)
        .join(' ');
}

/** The unknown speaker the cursor is at, who the window asks about. */
export function unknownSpeaker(
    state: EditorState,
): { uid: string; speaker: string } | null {
    const { uid, type, characterId, speaker } = attrsOf(
        currentBlock(state).node,
    );

    return uid &&
        type === 'dialogue' &&
        characterId === null &&
        speaker &&
        !(uid in scriptState(state).locks)
        ? { uid, speaker }
        : null;
}

/** The unknown speakers in this text, with their number of lines. */
export function unknownNames(state: EditorState): UnknownName[] {
    return mergeNames(
        state.doc.children
            .map(attrsOf)
            .filter(
                ({ type, characterId, speaker }) =>
                    type === 'dialogue' && characterId === null && speaker,
            )
            .map(({ speaker }) => ({ name: speaker!, count: 1 })),
    );
}

/** `asker` is the element for the window about an unknown speaker. */
export function viewPlugin(
    asker: HTMLElement,
    onThread: (id: number) => void = () => {},
    /** Gets the id of the mark. */
    onQuestion: (id: string) => void = () => {},
    /** Returns true when it takes care of the pasted text itself. */
    onPaste: (slice: Slice) => boolean = () => false,
): Plugin {
    return new Plugin({
        props: {
            decorations(state) {
                return DecorationSet.create(
                    state.doc,
                    decorations(state, asker),
                );
            },

            nodeViews: {
                block: (node, view, getPos, extras) =>
                    new BlockView(node, view, getPos, extras),
            },

            handleClick(_view, _pos, { target }) {
                const closest = (selector: string) =>
                    (target as HTMLElement).closest<HTMLElement>(selector)
                        ?.dataset;
                const question = closest('[data-question]')?.question;
                const thread = closest('[data-thread]')?.thread;
                // Another view hides the questions.
                const isShown =
                    closest('[data-shown]')
                        ?.shown?.split(' ')
                        .includes('question') ?? true;

                if (question && isShown) {
                    onQuestion(question);
                } else if (thread) {
                    onThread(Number(thread));
                }

                return false;
            },

            handlePaste: (_view, _event, slice) => onPaste(slice),

            /** Empty lines between pasted paragraphs are only layout. */
            transformPasted(pasted, view) {
                const slice = renewAnnotations(pasted, view.state.doc);
                const { content } = slice;
                const filled = content.content.filter(
                    (node, index) =>
                        index === 0 ||
                        index === content.childCount - 1 ||
                        node.type.name !== 'block' ||
                        /\S/.test(textOf(node)),
                );

                return filled.length === content.childCount
                    ? slice
                    : new Slice(
                          Fragment.from(filled),
                          slice.openStart,
                          slice.openEnd,
                      );
            },

            clipboardTextSerializer(slice, view) {
                const isWhole = slice.content.childCount > 1;

                return slice.content.content
                    .map((node) => {
                        if (node.type.name !== 'block') {
                            return node.text ?? '';
                        }

                        const attrs = attrsOf(node);
                        const name =
                            isWhole && attrs.type === 'dialogue'
                                ? `${speakerName(attrs, scriptState(view.state))}: `
                                : '';

                        return name + textOf(node);
                    })
                    .join('\n');
            },
        },
    });
}

function decorations(state: EditorState, asker: HTMLElement): Decoration[] {
    const script = scriptState(state);
    const unknown = unknownSpeaker(state);
    const result: Decoration[] = [];
    let previousPart: number | null = null;
    const questions = new Set(questionsIn(state.doc).map(({ id }) => id));

    state.doc.forEach((node, pos) => {
        const attrs = attrsOf(node);
        const part =
            attrs.partId === previousPart
                ? -1
                : script.parts.findIndex(({ id }) => id === attrs.partId);
        const lockedBy = script.locks[attrs.uid ?? ''] ?? null;
        const changed = script.changes[attrs.uid ?? ''];
        const isOwn =
            attrs.type === 'dialogue' &&
            isOwnLine(script.own, attrs.characterId, attrs.generationId);
        previousPart = attrs.partId;

        const extras: Extras = {
            name: attrs.type === 'dialogue' ? speakerName(attrs, script) : '',
            isUnknown: attrs.type === 'dialogue' && attrs.characterId === null,
            isOwn,
            lockedBy,
            partId: part < 0 ? null : attrs.partId,
            partTitle:
                part < 0
                    ? null
                    : t('order.part', {
                          number: part + 1,
                          title: script.parts[part].title,
                      }),
        };

        result.push(
            Decoration.node(
                pos,
                pos + node.nodeSize,
                {
                    ...(lockedBy !== null && { 'data-locked': '' }),
                    ...(isOwn && { 'data-own': '' }),
                    ...(changed && { 'data-revision': `R${changed}` }),
                },
                extras,
            ),
        );

        node.forEach((child, offset) =>
            child.marks.forEach((mark) => {
                const { id, kind } = mark.attrs as AnnotationAttrs;

                if (kind === 'question' && !script.closed.includes(id)) {
                    result.push(
                        Decoration.inline(
                            pos + 1 + offset,
                            pos + 1 + offset + child.nodeSize,
                            { 'data-question': id },
                        ),
                    );
                }
            }),
        );

        for (const thread of script.threads) {
            if (
                thread.block_uid !== attrs.uid ||
                // The mark itself already shows where it is.
                questions.has(thread.mark_id ?? '')
            ) {
                continue;
            }

            const start =
                thread.quote === null
                    ? null
                    : findQuote(
                          textOf(node),
                          thread.quote,
                          thread.quote_start ?? 0,
                      );
            const data = { 'data-thread': String(thread.id) };

            result.push(
                start === null
                    ? Decoration.node(pos, pos + node.nodeSize, data)
                    : Decoration.inline(
                          pos + 1 + start,
                          pos + 1 + start + thread.quote!.length,
                          data,
                      ),
            );
        }

        if (unknown && attrs.uid === unknown.uid) {
            result.push(
                Decoration.widget(pos + node.nodeSize, asker, {
                    key: 'unknown-speaker',
                    side: -1,
                    ignoreSelection: true,
                    stopEvent: () => true,
                }),
            );
        }
    });

    return result;
}

class BlockView implements NodeView {
    readonly dom = document.createElement('div');
    readonly contentDOM = document.createElement('div');
    private extras: Extras | null = null;

    constructor(
        private node: Node,
        private readonly view: EditorView,
        private readonly getPos: () => number | undefined,
        decorations: readonly Decoration[],
    ) {
        this.dom.className = 'script-block';
        this.contentDOM.className = 'script-content';
        this.dom.append(this.contentDOM);
        this.render(decorations);
    }

    update(node: Node, decorations: readonly Decoration[]): boolean {
        if (node.type !== this.node.type) {
            return false;
        }

        this.node = node;
        this.render(decorations);

        return true;
    }

    ignoreMutation(mutation: { target: globalThis.Node }): boolean {
        return !this.contentDOM.contains(mutation.target);
    }

    private render(decorations: readonly Decoration[]): void {
        const { type } = attrsOf(this.node);
        const extras = decorations
            .map(({ spec }) => spec as Partial<Extras>)
            .find((spec): spec is Extras => 'isUnknown' in spec);

        this.dom.dataset.type = type;

        if (type === 'heading') {
            this.contentDOM.role = 'heading';
            this.contentDOM.ariaLevel = '2';
        } else {
            this.contentDOM.removeAttribute('role');
            this.contentDOM.removeAttribute('aria-level');
        }

        if (!extras || JSON.stringify(extras) === JSON.stringify(this.extras)) {
            return;
        }

        this.extras = extras;

        while (this.dom.firstChild !== this.contentDOM) {
            this.dom.firstChild!.remove();
        }

        if (extras.partTitle) {
            const part = this.label('script-part', extras.partTitle);
            part.id = `part-${extras.partId}`;
        }

        if (extras.name) {
            const speaker = this.label('script-speaker', `${extras.name}:`);
            speaker.toggleAttribute('data-unknown', extras.isUnknown);

            if (extras.isOwn) {
                const note = document.createElement('span');
                note.className = 'sr-only';
                note.textContent = ` ${t('view.own')}`;
                speaker.append(note);
            }

            speaker.addEventListener('mousedown', this.select);
        }

        if (extras.lockedBy) {
            this.label(
                'script-lock',
                t('editor.locked_by', { name: extras.lockedBy }),
            );
        }
    }

    private label(className: string, text: string): HTMLElement {
        const label = document.createElement('div');
        const inner = document.createElement('span');
        label.className = className;
        label.contentEditable = 'false';
        inner.textContent = text;
        label.append(inner);
        this.contentDOM.before(label);

        return label;
    }

    /** A click on the name puts the cursor in the line. */
    private readonly select = (event: MouseEvent) => {
        const pos = this.getPos();

        if (pos === undefined || !this.view.editable) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        this.view.focus();
        this.view.dispatch(
            this.view.state.tr.setSelection(
                TextSelection.create(
                    this.view.state.doc,
                    pos + this.node.nodeSize - 1,
                ),
            ),
        );
    };
}
