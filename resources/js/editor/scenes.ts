import type { Node, Schema } from '@tiptap/pm/model';
import { EditorState } from '@tiptap/pm/state';
import { attrsOf, blocksOf, textOf } from './blocks';
import type { BlockData } from './blocks';
import { scriptPlugins } from './script-plugins';
import type { Speaker } from './speakers';

export type SceneHeading = {
    number: string;
    /** Null when the heading is only a number. */
    title: string | null;
};

export type PastedScene = SceneHeading & {
    /** The heading as it was typed. */
    heading: string;
    blocks: BlockData[];
    /** The same paragraphs before anything was recognized. */
    source: Node[];
};

export type PastedScript = {
    /** What came before the first scene, like a cover. */
    before: Node[];
    scenes: PastedScene[];
};

const TITLE_LENGTH = 120;

/**
 * 'Scène 8: Terug in de tijd' or 'Scène 4'. Without a sign in between only
 * when it looks like a heading, so that 'Scène 5 toevoegen' stays a remark.
 */
export function sceneHeading(
    text: string,
    isHeading = false,
): SceneHeading | null {
    // Google Docs leaves invisible spaces.
    const line = text
        .normalize('NFC')
        .replace(/\u200b/g, '')
        .trim();
    const match =
        /^(?:sc[eè]ne|szene|escena|scena)\s+(\d+[a-z]?)(?![\p{L}\d])\s*(.*)$/iu.exec(
            line,
        );

    if (!match) {
        return null;
    }

    const [, number, rest] = match;
    const title = rest.replace(/^[-–—:.·|]\s*/, '');
    const isSeparate = rest === '' || title !== rest;

    return (isSeparate || isHeading) && title.length <= TITLE_LENGTH
        ? { number, title: title || null }
        : null;
}

const looksLikeHeading = (node: Node) =>
    attrsOf(node).type === 'heading' ||
    node.children.every(
        (child) =>
            !/\S/.test(child.text ?? '') ||
            child.marks.some(({ type }) => type.name === 'bold'),
    );

/** Pasted paragraphs, cut at the headings of the scenes. Null without any. */
export function splitScenes(
    schema: Schema,
    source: readonly Node[],
    speakers: Speaker[],
): PastedScript | null {
    if (
        !source.some(
            (node) =>
                node.type.name === 'block' &&
                sceneHeading(textOf(node), looksLikeHeading(node)),
        ) ||
        source.some((node) => node.type.name !== 'block')
    ) {
        return null;
    }

    // The same recognition as in the text itself.
    const empty = EditorState.create({
        schema,
        plugins: scriptPlugins(speakers),
    });
    const { doc } = empty.apply(
        empty.tr
            .replaceWith(0, empty.doc.content.size, source)
            .setMeta('paste', true),
    );
    const blocks = blocksOf(doc);
    const found = source.flatMap((node, index) => {
        const heading = sceneHeading(textOf(node), looksLikeHeading(node));

        return heading ? [{ ...heading, index }] : [];
    });
    const end = (position: number) =>
        found[position + 1]?.index ?? source.length;
    const lines = found.map(
        ({ index }, position) =>
            blocks
                .slice(index, end(position))
                .filter(({ type }) => type === 'dialogue').length,
    );

    // A number that comes back is a table of contents: the scene is where
    // most is said, or else the last one.
    const best = new Map<string, number>();
    found.forEach(({ number }, position) => {
        const key = number.toLowerCase();
        const other = best.get(key);

        if (other === undefined || lines[position] >= lines[other]) {
            best.set(key, position);
        }
    });
    const starts = found.filter(
        ({ number }, position) => best.get(number.toLowerCase()) === position,
    );

    return {
        before: source.slice(0, starts[0].index),
        scenes: starts.map(({ number, title, index }, position) => {
            const until = starts[position + 1]?.index ?? source.length;

            return {
                number,
                title,
                heading: textOf(source[index]),
                blocks: blocks.slice(index + 1, until),
                source: source.slice(index + 1, until),
            };
        }),
    };
}
