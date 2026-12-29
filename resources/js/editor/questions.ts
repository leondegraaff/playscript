import type { Node } from '@tiptap/pm/model';
import type { AnnotationAttrs } from './annotations';
import { attrsOf } from './blocks';
import type { Comment } from '@/types';

/** Words marked as a question; the id is that of the mark. */
export type Question = {
    id: string;
    block_uid: string;
    start: number;
    text: string;
};

/** The questions in the text, in order. One over two paragraphs counts once. */
export function questionsIn(doc: Node): Question[] {
    const found = new Map<string, Question>();

    doc.forEach((block) => {
        // Between paragraphs there is no space of its own.
        const before = new Set(found.keys());

        block.forEach((node, start) =>
            node.marks.forEach((mark) => {
                const { id, kind } = mark.attrs as AnnotationAttrs;

                if (mark.type.name !== 'annotation' || kind !== 'question') {
                    return;
                }

                const question = found.get(id);
                const text = node.text ?? ' ';

                found.set(
                    id,
                    question
                        ? {
                              ...question,
                              text: `${question.text}${before.delete(id) ? ' ' : ''}${text}`,
                          }
                        : {
                              id,
                              block_uid: attrsOf(block).uid ?? '',
                              start,
                              text,
                          },
                );
            }),
        );
    });

    return [...found.values()];
}

type Thread = Pick<Comment, 'mark_id' | 'resolved' | 'quote' | 'body'>;

/** The marks nobody wrote at yet. */
export const unwritten = (questions: Question[], comments: Thread[]) =>
    questions.filter(
        ({ id }) => !comments.some(({ mark_id }) => mark_id === id),
    );

/** What still needs an answer, also when the words are gone. */
export function openQuestions(
    questions: Question[],
    comments: Thread[],
): { id: string; text: string }[] {
    const inText = questions.flatMap(({ id, text }) => {
        const thread = comments.find(({ mark_id }) => mark_id === id);

        if (thread?.resolved) {
            return [];
        }

        return [{ id, text: thread ? `${text}: ${thread.body}` : text }];
    });
    const gone = comments.flatMap(({ mark_id, resolved, quote, body }) =>
        mark_id === null ||
        resolved ||
        questions.some(({ id }) => id === mark_id)
            ? []
            : [{ id: mark_id, text: quote ? `${quote}: ${body}` : body }],
    );

    return [...inText, ...gone];
}
