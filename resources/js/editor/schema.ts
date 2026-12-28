import type { Extensions } from '@tiptap/core';
import { Mark, Node } from '@tiptap/core';
import type { Schema } from '@tiptap/pm/model';
import type { AnnotationAttrs } from './annotations';

export type BlockType = 'free' | 'dialogue' | 'direction' | 'heading';

export type BlockAttrs = {
    /** Fixed for as long as the paragraph exists. */
    uid: string | null;
    type: BlockType;
    characterId: number | null;
    /** Who says it, where a scene has more than one generation. */
    generationId: number | null;
    /** The name as typed. Without a character it is an unknown speaker. */
    speaker: string | null;
    /** The writer said this is no dialogue, whatever it starts with. */
    literal: boolean;
    /** What changed since the last revision is no news for a player. */
    minor: boolean;
    partId: number | null;
};

const blockTypes: BlockType[] = ['free', 'dialogue', 'direction', 'heading'];

const Document = Node.create({
    name: 'doc',
    topNode: true,
    content: 'block+',
});

const Text = Node.create({ name: 'text', group: 'inline' });

const HardBreak = Node.create({
    name: 'hardBreak',
    group: 'inline',
    inline: true,
    selectable: false,
    parseHTML: () => [{ tag: 'br' }],
    renderHTML: () => ['br'],
});

/** One node for every kind of paragraph, so a change of kind keeps the rest. */
const Block = Node.create<{
    speakerName: (attrs: BlockAttrs) => string;
}>({
    name: 'block',
    group: 'block',
    content: 'inline*',
    defining: true,

    addOptions: () => ({ speakerName: (attrs) => attrs.speaker ?? '' }),

    addAttributes: () => ({
        uid: { default: null },
        type: { default: 'free' },
        characterId: { default: null },
        generationId: { default: null },
        speaker: { default: null },
        literal: { default: false },
        minor: { default: false },
        partId: { default: null },
    }),

    parseHTML() {
        const number = (value: string | undefined) =>
            value ? Number(value) : null;

        return [
            { tag: '[data-speaker-label]', ignore: true, priority: 100 },
            {
                tag: 'p[data-block]',
                priority: 60,
                getAttrs: ({ dataset }) => ({
                    uid: dataset.uid ?? null,
                    type: blockTypes.find((type) => type === dataset.block),
                    characterId: number(dataset.character),
                    generationId: number(dataset.generation),
                    speaker: dataset.speaker ?? null,
                    literal: 'literal' in dataset,
                    partId: number(dataset.part),
                }),
            },
            ...[1, 2, 3, 4, 5, 6].map((level) => ({
                tag: `h${level}`,
                attrs: { type: 'heading' },
            })),
            { tag: 'p' },
        ];
    },

    renderHTML({ node }) {
        const attrs = node.attrs as BlockAttrs;
        const dataset = {
            'data-block': attrs.type,
            'data-uid': attrs.uid,
            'data-character': attrs.characterId,
            'data-generation': attrs.generationId,
            'data-speaker': attrs.speaker,
            'data-literal': attrs.literal ? '' : null,
            'data-part': attrs.partId,
        };

        // The name goes along to Word or a mail; coming back it is skipped.
        return attrs.type === 'dialogue'
            ? [
                  'p',
                  dataset,
                  [
                      'strong',
                      { 'data-speaker-label': '' },
                      `${this.options.speakerName(attrs)}: `,
                  ],
                  ['span', 0],
              ]
            : ['p', dataset, 0];
    },
});

/**
 * What a department needs from the text. One mark for every kind, so that
 * several can lie on the same words. Outside of the others in the schema.
 */
const Annotation = Mark.create({
    name: 'annotation',
    inclusive: false,
    excludes: '',

    addAttributes: () => ({
        id: { default: null },
        kind: { default: 'question' },
        subjects: { default: [] },
        direction: { default: null },
        note: { default: null },
    }),

    parseHTML: () => [
        {
            tag: 'span[data-annotation]',
            getAttrs: ({ dataset }) => {
                try {
                    return JSON.parse(dataset.mark ?? '') as AnnotationAttrs;
                } catch {
                    return false;
                }
            },
        },
    ],

    renderHTML: ({ mark }) => [
        'span',
        {
            'data-annotation': (mark.attrs as AnnotationAttrs).kind,
            'data-mark': JSON.stringify(mark.attrs),
        },
        0,
    ],
});

const Bold = Mark.create({
    name: 'bold',
    parseHTML: () => [
        { tag: 'strong' },
        {
            tag: 'b',
            getAttrs: (element) =>
                /^(normal|[1-4]00)$/.test(element.style.fontWeight)
                    ? false
                    : null,
        },
        {
            style: 'font-weight',
            getAttrs: (value) =>
                /^(bold(er)?|[6-9]00)$/.test(value) ? null : false,
        },
    ],
    renderHTML: () => ['strong', 0],
});

const Underline = Mark.create({
    name: 'underline',
    parseHTML: () => [
        { tag: 'u' },
        {
            style: 'text-decoration',
            getAttrs: (value) => (value.includes('underline') ? null : false),
        },
    ],
    renderHTML: () => ['u', 0],
});

/** Stage directions inside a line. Italic means direction, also when pasted. */
const Direction = Mark.create({
    name: 'direction',
    parseHTML: () => [
        { tag: 'em' },
        { tag: 'i' },
        { style: 'font-style=italic' },
    ],
    renderHTML: () => ['em', 0],
});

export function scriptExtensions(
    speakerName?: (attrs: BlockAttrs) => string,
): Extensions {
    return [
        Document,
        Text,
        HardBreak,
        speakerName ? Block.configure({ speakerName }) : Block,
        Annotation,
        Bold,
        Underline,
        Direction,
    ];
}

export type ScriptSchema = Schema<
    'doc' | 'block' | 'text' | 'hardBreak',
    'annotation' | 'bold' | 'underline' | 'direction'
>;
