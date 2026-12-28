import type { Node, Schema } from '@tiptap/pm/model';
import type { BlockAttrs, BlockType } from './schema';

type InlineContent =
    | { type: 'text'; text: string; marks?: { type: string; attrs?: object }[] }
    | { type: 'hardBreak' };

/** A paragraph as the server knows it. */
export type BlockData = {
    uid: string;
    type: BlockType;
    character_id: number | null;
    generation_id: number | null;
    speaker: string | null;
    literal: boolean;
    minor: boolean;
    part_id: number | null;
    content: InlineContent[];
};

export const attrsOf = (node: Node) => node.attrs as BlockAttrs;

/** The text with a line break as one character, so offsets stay equal. */
export const textOf = (node: Node) =>
    node.textBetween(0, node.content.size, undefined, '\n');

export function blocksOf(doc: Node): BlockData[] {
    return doc.children.map((node) => {
        const attrs = attrsOf(node);

        return {
            uid: attrs.uid ?? '',
            type: attrs.type,
            character_id: attrs.characterId,
            generation_id: attrs.generationId,
            speaker: attrs.speaker,
            literal: attrs.literal,
            minor: attrs.minor,
            part_id: attrs.partId,
            content: (node.content.toJSON() ?? []) as InlineContent[],
        };
    });
}

export function blockNode(schema: Schema, block: BlockData): Node {
    const attrs: BlockAttrs = {
        uid: block.uid,
        type: block.type,
        characterId: block.character_id,
        generationId: block.generation_id,
        speaker: block.speaker,
        literal: block.literal,
        minor: block.minor,
        partId: block.part_id,
    };

    return schema.nodeFromJSON({
        type: 'block',
        attrs,
        content: block.content,
    });
}

const sorted = (attrs: object) =>
    Object.entries(attrs).sort(([a], [b]) => a.localeCompare(b));

/** Equal for two blocks that say the same, whatever their version. */
export function blockKey(block: BlockData): string {
    return JSON.stringify([
        block.type,
        block.character_id,
        block.generation_id,
        block.speaker,
        block.literal,
        block.minor,
        block.part_id,
        block.content.map((node) =>
            node.type === 'text'
                ? [
                      node.text,
                      (node.marks ?? [])
                          .map(({ type, attrs }) =>
                              attrs ? JSON.stringify(sorted(attrs)) : type,
                          )
                          .sort(),
                  ]
                : 0,
        ),
    ]);
}
