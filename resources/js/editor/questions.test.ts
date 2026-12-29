import { getSchema } from '@tiptap/core';
import { expect, test } from 'vite-plus/test';
import { openQuestions, questionsIn, unwritten } from './questions';
import { scriptExtensions } from './schema';

const schema = getSchema(scriptExtensions());
const mark = (id: string, kind = 'question') =>
    schema.marks.annotation.create({ id, kind });
const block = (uid: string, ...pieces: [string, ...string[]][]) =>
    schema.nodes.block.create(
        { uid },
        pieces.map(([text, ...ids]) =>
            schema.text(
                text,
                ids.map((id) => mark(id)),
            ),
        ),
    );
const thread = (mark_id: string | null, resolved = false) => ({
    mark_id,
    resolved,
    quote: 'oud',
    body: 'Past dit?',
});

const doc = schema.nodes.doc.create(null, [
    block('a', ['Daar staat '], ['oude ', 'q1'], ['lamp', 'q1', 'q2']),
    block('b', ['zonder olie', 'q2']),
]);

test('a question is found once, with its words and its place', () => {
    expect(questionsIn(doc)).toEqual([
        { id: 'q1', block_uid: 'a', start: 11, text: 'oude lamp' },
        { id: 'q2', block_uid: 'a', start: 16, text: 'lamp zonder olie' },
    ]);
    expect(
        questionsIn(
            schema.nodes.doc.create(null, [
                schema.nodes.block.create(
                    { uid: 'a' },
                    schema.text('brief', [mark('p', 'prop')]),
                ),
            ]),
        ),
    ).toEqual([]);
});

test('a question is open until its conversation is resolved', () => {
    const questions = questionsIn(doc);

    expect(unwritten(questions, [thread('q1')]).map(({ id }) => id)).toEqual([
        'q2',
    ]);
    expect(openQuestions(questions, [thread('q1'), thread(null)])).toEqual([
        { id: 'q1', text: 'oude lamp: Past dit?' },
        { id: 'q2', text: 'lamp zonder olie' },
    ]);
    expect(
        openQuestions(questions, [thread('q1', true), thread('q2', true)]),
    ).toEqual([]);
});

test('a question stays open when its words are gone', () => {
    expect(openQuestions([], [thread('q1')])).toEqual([
        { id: 'q1', text: 'oud: Past dit?' },
    ]);
});
