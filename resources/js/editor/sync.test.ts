import { expect, test } from 'vite-plus/test';
import type { BlockData } from './blocks';
import { blockKey } from './blocks';
import type { Changes, ServerText, SyncState } from './sync';
import { changesSince, emptyState, isEmpty, merge } from './sync';

/** SaveSceneText.php in short, without locks. */
class Server {
    version = 0;
    blocks: (BlockData & { version: number; client: string })[] = [];

    sync(client: string, since: number, changes: Changes): ServerText {
        const refused: string[] = [];
        const find = (uid: string) =>
            this.blocks.find((block) => block.uid === uid);

        if (!isEmpty(changes)) {
            this.version++;
        }

        for (const { base, ...block } of changes.upserts) {
            const current = find(block.uid);

            if (!current) {
                this.blocks.push({ ...block, version: this.version, client });
            } else if (
                current.version !== base &&
                current.client !== client &&
                blockKey(current) !== blockKey(block)
            ) {
                refused.push(block.uid);
            } else {
                Object.assign(current, block, {
                    version: this.version,
                    client,
                });
            }
        }

        for (const { uid, base } of changes.deletes) {
            const current = find(uid);

            if (
                current &&
                current.version !== base &&
                current.client !== client
            ) {
                refused.push(uid);
            } else {
                this.blocks = this.blocks.filter((block) => block.uid !== uid);
            }
        }

        for (const { uid, after, before } of changes.places) {
            const from = this.blocks.findIndex((block) => block.uid === uid);

            if (from < 0) {
                continue;
            }

            const [block] = this.blocks.splice(from, 1);
            const index = (other: string | null) =>
                this.blocks.findIndex(({ uid }) => uid === other);
            const to =
                after === null
                    ? 0
                    : index(after) >= 0
                      ? index(after) + 1
                      : index(before) >= 0
                        ? index(before)
                        : from;
            this.blocks.splice(to, 0, block);
        }

        return structuredClone({
            version: this.version,
            order: this.blocks.map(({ uid }) => uid),
            blocks: this.blocks
                .filter(
                    (block) =>
                        block.version > since || refused.includes(block.uid),
                )
                .map(({ client: _client, ...block }) => block),
            refused,
        });
    }
}

let count = 0;
const newUid = () => `u${++count}`;

class Editor {
    state: SyncState = emptyState;
    blocks: BlockData[] = [];

    constructor(
        private server: Server,
        private name: string,
    ) {}

    /** Asks now; the answer arrives when the result is called. */
    ask(): (lost?: boolean) => void {
        const sent = structuredClone(this.blocks);
        const answer = this.server.sync(
            this.name,
            this.state.since,
            changesSince(this.state, sent),
        );

        return (lost = false) => {
            if (!lost) {
                const merged = merge(
                    this.state,
                    sent,
                    this.blocks,
                    answer,
                    newUid,
                );
                this.state = merged.state;
                this.blocks = merged.blocks;
            }
        };
    }

    sync() {
        this.ask()();
    }

    insert(index: number, text: string) {
        this.blocks.splice(index, 0, block(newUid(), text));
    }

    type(index: number, text: string) {
        this.blocks[index] = block(
            this.blocks[index].uid,
            [words(this.blocks[index]), text].join(' ').trim(),
        );
    }

    get text() {
        return this.blocks.map(words);
    }
}

const block = (uid: string, text: string): BlockData => ({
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

const words = ({ content }: BlockData) =>
    content.map((node) => (node.type === 'text' ? node.text : '\n')).join('');

function twoEditors(...lines: string[]) {
    const server = new Server();
    const [govert, jolijn] = [
        new Editor(server, 'govert'),
        new Editor(server, 'jolijn'),
    ];
    lines.forEach((line, index) => govert.insert(index, line));
    govert.sync();
    jolijn.sync();

    return { server, govert, jolijn };
}

test('nothing changed means nothing to send', () => {
    const { govert, jolijn } = twoEditors('een', 'twee');

    expect(jolijn.text).toEqual(['een', 'twee']);
    expect(isEmpty(changesSince(govert.state, govert.blocks))).toBe(true);
});

test('two people write in different paragraphs', () => {
    const { govert, jolijn } = twoEditors('een', 'twee');
    govert.type(0, 'govert');
    jolijn.type(1, 'jolijn');
    jolijn.insert(1, 'nieuw');
    govert.sync();
    jolijn.sync();
    govert.sync();

    expect(govert.text).toEqual(['een govert', 'nieuw', 'twee jolijn']);
    expect(jolijn.text).toEqual(govert.text);
});

test('two people in the same paragraph both keep their words', () => {
    const { govert, jolijn } = twoEditors('een');
    govert.type(0, 'govert');
    jolijn.type(0, 'jolijn');
    govert.sync();
    jolijn.sync();
    jolijn.sync();
    govert.sync();

    expect(govert.text).toEqual(['een govert', 'een jolijn']);
    expect(jolijn.text).toEqual(govert.text);
});

test('what is typed while saving stays', () => {
    const { server, govert } = twoEditors('een');
    govert.type(0, 'a');
    const answer = govert.ask();
    govert.type(0, 'b');
    govert.insert(1, 'nieuw');
    answer();
    expect(govert.text).toEqual(['een a b', 'nieuw']);

    govert.sync();
    expect(server.blocks.map(words)).toEqual(['een a b', 'nieuw']);
});

test('a lost answer does not double the text', () => {
    const { server, govert } = twoEditors('een');
    govert.type(0, 'a');
    govert.insert(1, 'nieuw');
    govert.ask()(true);
    govert.type(0, 'b');
    govert.sync();

    expect(server.blocks.map(words)).toEqual(['een a b', 'nieuw']);
});

test('a paragraph moves without losing its uid', () => {
    const { govert, jolijn } = twoEditors('a', 'b', 'c', 'd');
    const uids = govert.blocks.map(({ uid }) => uid);
    govert.blocks = [2, 3, 0, 1].map((index) => govert.blocks[index]);
    govert.sync();
    jolijn.sync();

    expect(jolijn.text).toEqual(['c', 'd', 'a', 'b']);
    expect(jolijn.blocks.map(({ uid }) => uid)).toEqual(
        [2, 3, 0, 1].map((index) => uids[index]),
    );
});

test('removing a paragraph someone else is changing keeps the change', () => {
    const { govert, jolijn } = twoEditors('een', 'twee');
    jolijn.type(1, 'jolijn');
    govert.blocks.pop();
    govert.sync();
    jolijn.sync();
    govert.sync();

    expect(govert.text).toEqual(['een', 'twee jolijn']);
    expect(jolijn.text).toEqual(govert.text);
});

test('whatever two people do, everything typed survives and they end equal', () => {
    // A fixed sequence, so that a failure can be repeated.
    let seed = 1;
    const random = (max: number) => {
        seed = (seed * 48271) % 2147483647;

        return seed % max;
    };

    for (let round = 0; round < 400; round++) {
        const { server, govert, jolijn } = twoEditors('a', 'b', 'c');
        const typed: string[] = [];
        const pending = new Map<Editor, (lost?: boolean) => void>();

        for (let step = 0; step < 25; step++) {
            const editor = random(2) ? govert : jolijn;
            const { length } = editor.blocks;
            const word = `w${round}-${step}`;

            switch (random(6)) {
                case 0:
                    editor.insert(random(length + 1), word);
                    typed.push(word);
                    break;
                case 1:
                case 2:
                    editor.type(random(length), word);
                    typed.push(word);
                    break;
                case 3:
                    editor.blocks.splice(
                        random(length),
                        0,
                        ...editor.blocks.splice(random(length), 1),
                    );
                    break;
                default:
                    if (pending.has(editor)) {
                        pending.get(editor)!(random(5) === 0);
                        pending.delete(editor);
                    } else {
                        pending.set(editor, editor.ask());
                    }
            }
        }

        pending.forEach((answer) => answer());

        for (let i = 0; i < 4; i++) {
            govert.sync();
            jolijn.sync();
        }

        const text = server.blocks.map(words);
        expect(govert.text, `round ${round}`).toEqual(text);
        expect(jolijn.text, `round ${round}`).toEqual(text);

        const present = new Set(text.join(' ').split(' '));
        expect(
            typed.filter((word) => !present.has(word)),
            `round ${round}`,
        ).toEqual([]);
        expect(new Set(govert.state.order).size).toBe(text.length);
    }
});
