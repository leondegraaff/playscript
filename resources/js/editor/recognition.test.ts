import { getSchema } from '@tiptap/core';
import { redo, undo } from '@tiptap/pm/history';
import { Fragment, Slice } from '@tiptap/pm/model';
import type { Command } from '@tiptap/pm/state';
import { EditorState, TextSelection } from '@tiptap/pm/state';
import { expect, test } from 'vite-plus/test';
import { attrsOf, textOf } from './blocks';
import {
    backspace,
    enter,
    findBlock,
    makePlain,
    resolveSpeaker,
    resolveSpeakers,
    setPart,
    setType,
    toggleDirection,
} from './commands';
import { scriptExtensions } from './schema';
import { scriptPlugins, scriptState, setMeta } from './script-plugins';

const schema = getSchema(scriptExtensions());
const speakers = [
    { id: 1, name: 'Goof', aliases: [] },
    { id: 2, name: 'Cassander', aliases: [] },
];

class Writer {
    state = EditorState.create({ schema, plugins: scriptPlugins(speakers) });

    do(command: Command) {
        command(this.state, (tr) => {
            this.state = this.state.apply(tr);
        });

        return this;
    }

    type(text: string) {
        for (const letter of text) {
            if (letter === '\n') {
                this.do(enter);
            } else {
                this.state = this.state.apply(this.state.tr.insertText(letter));
            }
        }

        return this;
    }

    paste(...lines: { text: string; italic?: boolean }[]) {
        const blocks = lines.map(({ text, italic }) =>
            schema.nodes.block.create(
                null,
                schema.text(
                    text,
                    italic ? [schema.marks.direction.create()] : [],
                ),
            ),
        );
        this.state = this.state.apply(
            this.state.tr
                .replaceSelection(new Slice(Fragment.from(blocks), 1, 1))
                .setMeta('paste', true),
        );

        return this;
    }

    select(from: number, to = from) {
        this.state = this.state.apply(
            this.state.tr.setSelection(
                TextSelection.create(this.state.doc, from, to),
            ),
        );

        return this;
    }

    get text() {
        return this.state.doc.children.map((node) => {
            const { type, characterId, speaker } = attrsOf(node);
            const who =
                type === 'dialogue' ? `(${characterId ?? '?'} ${speaker})` : '';

            return `${type}${who}: ${textOf(node)}`;
        });
    }

    get uids() {
        return this.state.doc.children.map((node) => attrsOf(node).uid!);
    }
}

test('a whole scene is typed without choosing a kind', () => {
    const writer = new Writer().type(
        'December 1974.\nGoof: Kijk, daar komt de trein\nCas: Welke trein?\nGoof: Cas, kijk eens goed\nNog uitzoeken: hoe laat was dat?',
    );

    expect(writer.text).toEqual([
        'free: December 1974.',
        'dialogue(1 Goof): Kijk, daar komt de trein',
        'dialogue(? Cas): Welke trein?',
        'dialogue(1 Goof): Cas, kijk eens goed',
        'free: Nog uitzoeken: hoe laat was dat?',
    ]);
    expect(new Set(writer.uids).size).toBe(5);
});

test('one undo takes a recognition back, and it stays back', () => {
    const writer = new Writer().type('Goof: ');
    expect(writer.text).toEqual(['dialogue(1 Goof): ']);

    writer.do(undo);
    expect(writer.text).toEqual(['free: Goof: ']);

    writer.type('hoi\n');
    expect(writer.text).toEqual(['free: Goof: hoi', 'free: ']);
});

test('redo brings the recognition back', () => {
    expect(new Writer().type('Goof: ').do(undo).do(redo).text).toEqual([
        'dialogue(1 Goof): ',
    ]);
});

test('text typed after a recognition is undone apart from it', () => {
    const writer = new Writer().type('Goof: Goh').do(undo);
    expect(writer.text).toEqual(['dialogue(1 Goof): ']);
    expect(writer.do(undo).text).toEqual(['free: Goof: ']);
});

test('several words at once are recognized too', () => {
    const writer = new Writer();
    writer.state = writer.state.apply(writer.state.tr.insertText('Goof: Goh'));
    expect(writer.text).toEqual(['dialogue(1 Goof): Goh']);
    expect(writer.do(undo).text).toEqual(['free: Goof: Goh']);
});

test('without a space the line is recognized at enter', () => {
    const writer = new Writer().type('Goof:Goh\n');
    expect(writer.text).toEqual(['dialogue(1 Goof): Goh', 'free: ']);
    expect(writer.do(undo).text).toEqual(['free: Goof:Goh', 'free: ']);
});

test('Cas becomes an alias of Cassander for all his lines, in one step', () => {
    const writer = new Writer()
        .type('Cas: Welke trein?\nGoof: Cas, kijk eens goed\nCAS: Nee\n')
        .do(resolveSpeaker('Cas', 2));

    expect(writer.text).toEqual([
        'dialogue(2 Cas): Welke trein?',
        'dialogue(1 Goof): Cas, kijk eens goed',
        'dialogue(2 CAS): Nee',
        'free: ',
    ]);
    expect(writer.do(undo).text[0]).toBe('dialogue(? Cas): Welke trein?');
});

test('plain text gives the words back as typed', () => {
    const writer = new Writer().type('Let: op');
    writer.do(makePlain(writer.uids[0]));
    expect(writer.text).toEqual(['free: Let: op']);

    writer.type('\n');
    expect(writer.text).toEqual(['free: Let: op', 'free: ']);
    expect(writer.do(undo).do(undo).text).toEqual(['dialogue(? Let): op']);
});

test('pasted text is recognized at once and undone at once', () => {
    const writer = new Writer().paste(
        { text: 'De platenzaak.', italic: true },
        { text: 'Goof: Hoi' },
        { text: 'Klant 2 : Dag' },
        { text: 'Gewoon' },
    );
    expect(writer.text).toEqual([
        'direction: De platenzaak.',
        'dialogue(1 Goof): Hoi',
        'dialogue(? Klant 2): Dag',
        'free: Gewoon',
    ]);

    writer.do(undo);
    expect(writer.text).toEqual([
        'free: De platenzaak.',
        'free: Goof: Hoi',
        'free: Klant 2 : Dag',
        'free: Gewoon',
    ]);
    expect(writer.do(undo).text).toEqual(['free: ']);
});

test('italic makes a direction of a paragraph and a mark in a line', () => {
    expect(
        new Writer().type('Hij lacht').select(1, 10).do(toggleDirection).text,
    ).toEqual(['direction: Hij lacht']);
    expect(
        new Writer().do(toggleDirection).type('Hij').do(toggleDirection).text,
    ).toEqual(['free: Hij']);

    const line = new Writer()
        .type('Goof: Hoi lacht')
        .select(5, 10)
        .do(toggleDirection);
    expect(line.text).toEqual(['dialogue(1 Goof): Hoi lacht']);
    expect(line.state.doc.child(0).child(1).marks[0].type.name).toBe(
        'direction',
    );
});

test('undoing italics gives the free paragraph back', () => {
    const writer = new Writer()
        .type('Hij lacht')
        .select(1, 10)
        .do(toggleDirection);
    expect(writer.do(undo).text).toEqual(['free: Hij lacht']);
});

test('a name typed in front of existing text is recognized', () => {
    expect(new Writer().type('Goh').select(1).type('Goof: ').text).toEqual([
        'dialogue(1 Goof): Goh',
    ]);
});

test('backspace at the start of a line gives the name back to change it', () => {
    const writer = new Writer().type('Cas: Hoi').select(1).do(backspace);
    expect(writer.text).toEqual(['free: Cas: Hoi']);
});

test('a line cut in two keeps its speaker, the text keeps its uid', () => {
    const writer = new Writer().type('Goof: Een twee');
    const [uid] = writer.uids;

    writer.select(4).do(enter);
    expect(writer.text).toEqual([
        'dialogue(1 Goof): Een',
        'dialogue(1 Goof):  twee',
    ]);
    expect(writer.uids[0]).toBe(uid);

    writer.select(1).do(enter);
    expect(writer.text[0]).toBe('free: ');
    expect(writer.uids[1]).toBe(uid);
});

test('choosing another kind keeps the words', () => {
    const writer = new Writer()
        .type('Nog uitzoeken: iets')
        .do(setType('dialogue'));
    expect(writer.text).toEqual(['dialogue(? Nog uitzoeken): iets']);
    expect(writer.do(setType('direction')).text).toEqual([
        'direction: Nog uitzoeken: iets',
    ]);
});

test('a part starts at the cursor and runs up to the next part', () => {
    const writer = new Writer().type('een\ntwee\ndrie\nvier');
    const parts = () =>
        writer.state.doc.children.map((node) => attrsOf(node).partId);

    writer.select(16).do(setPart(2)).select(6).do(setPart(1));
    expect(parts()).toEqual([null, 1, 2, 2]);

    writer.do(setPart(1)).do(undo);
    expect(parts()).toEqual([null, null, 2, 2]);
});

test('a paragraph someone else is working in cannot be changed or removed', () => {
    const writer = new Writer().type('een\ntwee');
    const [uid] = writer.uids;
    writer.state = writer.state.apply(
        setMeta(writer.state.tr, { locks: { [uid]: 'Jolijn' } }),
    );

    writer
        .select(2)
        .type('x')
        .select(1, 8)
        .do((state, dispatch) => {
            dispatch?.(state.tr.deleteSelection());

            return true;
        });
    expect(writer.text).toEqual(['free: een', 'free: twee']);
    expect(scriptState(writer.state).locks[uid]).toBe('Jolijn');

    writer
        .select(findBlock(writer.state.doc, writer.uids[1])!.pos + 1)
        .type('x');
    expect(writer.text[1]).toBe('free: xtwee');
});

test('a list of unknown speakers is assigned and undone in one step', () => {
    const writer = new Writer()
        .type('Cas: Hoi\nTijdstip: 12 uur\nKlant: Dag')
        .do(
            resolveSpeakers([
                { speaker: 'cas', character_id: 2 },
                { speaker: 'Tijdstip', character_id: null },
                { speaker: 'Klant', character_id: 3 },
            ]),
        );

    expect(writer.text).toEqual([
        'dialogue(2 Cas): Hoi',
        'free: Tijdstip: 12 uur',
        'dialogue(3 Klant): Dag',
    ]);
    expect(writer.do(undo).text).toEqual([
        'dialogue(? Cas): Hoi',
        'dialogue(? Tijdstip): 12 uur',
        'dialogue(? Klant): Dag',
    ]);
});
