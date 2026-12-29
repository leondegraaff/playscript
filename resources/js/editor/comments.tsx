import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Select, Textarea } from '@/components/ui/input';
import { formatMoment } from '@/lib/dates';
import { t } from '@/lib/i18n';
import { departments } from '@/lib/members';
import { cn } from '@/lib/utils';
import { store, task, update } from '@/routes/productions/comments';
import { index as tasks } from '@/routes/productions/tasks';
import type { Question } from './questions';
import { unwritten } from './questions';
import type { Comment } from '@/types';

/** Where a new comment goes. */
export type CommentTarget = {
    block_uid: string;
    quote: string | null;
    quote_start: number | null;
    mark_id: string | null;
};

export const targetOf = ({
    id,
    block_uid,
    start,
    text,
}: Question): CommentTarget => ({
    block_uid,
    quote: text.slice(0, 2000),
    quote_start: start,
    mark_id: id,
});

export type Filter = 'all' | 'questions';

const options = {
    preserveScroll: true,
    preserveState: true,
    only: ['comments', 'commentsVersion', 'errors'],
    onError: (errors: Record<string, string>) =>
        toast.error(
            Object.values(errors)[0] ?? t('common.something_went_wrong'),
        ),
};

export default function Comments({
    production,
    sceneId,
    comments,
    target,
    currentId,
    order,
    questions,
    canAsk,
    filter,
    onFilter,
    onTargetDone,
    onRemoveMark,
    onShow,
}: {
    production: string;
    sceneId: number;
    comments: Comment[];
    target: CommentTarget | null;
    /** A conversation, or the mark of a question. */
    currentId: number | string | null;
    /** The paragraphs of the scene, to put the comments in the same order. */
    order: string[];
    /** The questions marked in the text. */
    questions: Question[];
    /** Whether this member may place and remove those marks. */
    canAsk: boolean;
    filter: Filter;
    onFilter: (filter: Filter) => void;
    onTargetDone: () => void;
    onRemoveMark: (id: string) => void;
    onShow: (uid: string) => void;
}) {
    const [hasResolved, setHasResolved] = useState(false);
    const place = { production, scene: sceneId };
    const listed = comments.filter(
        ({ mark_id }) => filter === 'all' || mark_id !== null,
    );
    const resolved = listed.filter((comment) => comment.resolved).length;
    const index = (uid: string) => {
        const found = order.indexOf(uid);

        return found < 0 ? order.length : found;
    };
    const post = (
        data: CommentTarget & { body: string },
        onSuccess: () => void,
        onFinish: () => void,
    ) => router.post(store(place), data, { ...options, onSuccess, onFinish });
    const visible: { uid: string; item: ReactNode }[] = [
        ...listed
            .filter((comment) => hasResolved || !comment.resolved)
            .sort((a, b) => a.id - b.id)
            .map((comment) => ({
                uid: comment.block_uid,
                item: (
                    <Thread
                        key={comment.id}
                        comment={comment}
                        question={questions.find(
                            ({ id }) => id === comment.mark_id,
                        )}
                        isCurrent={
                            currentId !== null &&
                            (comment.id === currentId ||
                                comment.mark_id === currentId)
                        }
                        place={place}
                        onShow={() => onShow(comment.block_uid)}
                    />
                ),
            })),
        ...unwritten(questions, comments)
            .filter(({ id }) => id !== target?.mark_id)
            .map((question) => ({
                uid: question.block_uid,
                item: (
                    <Unwritten
                        key={question.id}
                        question={question}
                        isCurrent={question.id === currentId}
                        onShow={() => onShow(question.block_uid)}
                        onRemove={
                            canAsk ? () => onRemoveMark(question.id) : null
                        }
                        onAnswer={(body, done) =>
                            post(
                                { ...targetOf(question), body },
                                () => {},
                                done,
                            )
                        }
                    />
                ),
            })),
    ].sort((a, b) => index(a.uid) - index(b.uid));

    return (
        <div className="mt-3 grid gap-3">
            <div className="flex gap-2">
                {(['all', 'questions'] as const).map((each) => (
                    <Button
                        key={each}
                        variant={filter === each ? 'chosen' : 'outline'}
                        aria-pressed={filter === each}
                        className="rounded-pill px-4"
                        onClick={() => onFilter(each)}
                    >
                        {t(`comments.${each}`)}
                    </Button>
                ))}
            </div>
            {target && (
                <div className="rounded-lg border-2 border-ink p-3 text-small">
                    {target.quote && (
                        <Quote
                            text={target.quote}
                            isQuestion={target.mark_id !== null}
                        />
                    )}
                    <Composer
                        key={target.mark_id}
                        label={t(
                            target.mark_id
                                ? 'comments.new_question'
                                : 'comments.new',
                        )}
                        submitLabel={t('comments.place')}
                        // The marked words can be the whole question.
                        isOptional={target.mark_id !== null}
                        onCancel={() => {
                            if (target.mark_id) {
                                onRemoveMark(target.mark_id);
                            }

                            onTargetDone();
                        }}
                        onSubmit={(body, done) =>
                            body.trim()
                                ? post({ ...target, body }, onTargetDone, done)
                                : onTargetDone()
                        }
                    />
                </div>
            )}
            {visible.length === 0 && !target && (
                <p className="py-2 text-small text-muted">
                    {t(
                        filter === 'all'
                            ? 'comments.empty'
                            : 'comments.no_questions',
                    )}
                </p>
            )}
            <ul className="grid gap-3">{visible.map(({ item }) => item)}</ul>
            {resolved > 0 && (
                <Button
                    variant="ghost"
                    aria-pressed={hasResolved}
                    onClick={() => setHasResolved(!hasResolved)}
                >
                    {t(
                        hasResolved
                            ? 'comments.hide_resolved'
                            : 'comments.show_resolved',
                        { count: resolved },
                    )}
                </Button>
            )}
        </div>
    );
}

function Quote({
    text,
    isQuestion = false,
}: {
    text: string;
    isQuestion?: boolean;
}) {
    return isQuestion ? (
        <span className="mb-1 grid justify-items-start gap-1">
            <span className="text-caption font-semibold text-muted">
                {t('annotation.question')}
            </span>
            <span className="line-clamp-2 bg-(--mark-question-bg) px-1 text-ink">
                {text}
            </span>
        </span>
    ) : (
        <span className="mb-1 line-clamp-2 border-l-2 border-line pl-2 text-muted italic">
            {text}
        </span>
    );
}

/** The frame around one conversation, with the words it is about. */
function Item({
    quote,
    isQuestion,
    isCurrent,
    isResolved = false,
    onShow,
    children,
}: {
    quote: string;
    isQuestion: boolean;
    isCurrent: boolean;
    isResolved?: boolean;
    onShow: () => void;
    children: ReactNode;
}) {
    return (
        <li
            ref={(element) => {
                if (isCurrent) {
                    element?.scrollIntoView({ block: 'nearest' });
                }
            }}
            className={cn(
                'grid gap-2 rounded-lg border p-3 text-small',
                isCurrent && 'border-2 border-ink',
                isResolved && 'text-muted',
            )}
        >
            <button
                type="button"
                aria-label={t('comments.show')}
                onClick={onShow}
                className="rounded-sm text-left hover:underline"
            >
                <Quote text={quote} isQuestion={isQuestion} />
            </button>
            {children}
        </li>
    );
}

/** A marked question nobody wrote at yet. */
function Unwritten({
    question,
    isCurrent,
    onShow,
    onRemove,
    onAnswer,
}: {
    question: Question;
    isCurrent: boolean;
    onShow: () => void;
    onRemove: (() => void) | null;
    onAnswer: (body: string, done: () => void) => void;
}) {
    const [isAnswering, setIsAnswering] = useState(false);

    return (
        <Item
            quote={question.text}
            isQuestion
            isCurrent={isCurrent}
            onShow={onShow}
        >
            {isAnswering ? (
                <Composer
                    label={t('comments.answer')}
                    submitLabel={t('comments.answer')}
                    onCancel={() => setIsAnswering(false)}
                    onSubmit={onAnswer}
                />
            ) : (
                <div className="flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        className="px-3 text-small"
                        onClick={() => setIsAnswering(true)}
                    >
                        {t('comments.answer')}
                    </Button>
                    {onRemove && (
                        <Button
                            variant="outline"
                            className="px-3 text-small"
                            onClick={onRemove}
                        >
                            {t('annotation.remove')}
                        </Button>
                    )}
                </div>
            )}
        </Item>
    );
}

function Thread({
    comment,
    question,
    isCurrent,
    place,
    onShow,
}: {
    comment: Comment;
    /** The marked words as they are now. */
    question?: Question;
    isCurrent: boolean;
    place: { production: string; scene: number };
    onShow: () => void;
}) {
    const { currentProduction } = usePage().props;
    const [isAnswering, setIsAnswering] = useState(false);
    const canMakeTask =
        comment.task_id === null &&
        comment.department !== null &&
        currentProduction?.can.manage.includes(comment.department);
    const change = (data: { resolved?: boolean; department?: string | null }) =>
        router.patch(update({ ...place, comment: comment.id }), data, options);

    return (
        <Item
            quote={question?.text ?? comment.quote ?? t('comments.paragraph')}
            isQuestion={comment.mark_id !== null}
            isCurrent={isCurrent}
            isResolved={comment.resolved}
            onShow={onShow}
        >
            <Entry {...comment} />
            {comment.replies.map((reply) => (
                <div key={reply.id} className="border-t-1 border-soft pt-2">
                    <Entry {...reply} />
                </div>
            ))}
            {isAnswering ? (
                <Composer
                    label={t('comments.answer')}
                    submitLabel={t('comments.answer')}
                    onCancel={() => setIsAnswering(false)}
                    onSubmit={(body, done) =>
                        router.post(
                            store(place),
                            { parent_id: comment.id, body },
                            {
                                ...options,
                                onSuccess: () => setIsAnswering(false),
                                onFinish: done,
                            },
                        )
                    }
                />
            ) : (
                <div className="flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        className="px-3 text-small"
                        onClick={() => setIsAnswering(true)}
                    >
                        {t('comments.answer')}
                    </Button>
                    <Button
                        variant="outline"
                        className="px-3 text-small"
                        onClick={() => change({ resolved: !comment.resolved })}
                    >
                        {t(
                            comment.resolved
                                ? 'comments.reopen'
                                : 'comments.resolve',
                        )}
                    </Button>
                    <Select
                        aria-label={t('comments.forward')}
                        value={comment.department ?? ''}
                        onChange={({ target }) =>
                            change({ department: target.value || null })
                        }
                        className="md:text-small"
                    >
                        <option value="">{t('comments.forward')}</option>
                        {departments.map((department) => (
                            <option key={department} value={department}>
                                {t(`department.${department}`)}
                            </option>
                        ))}
                    </Select>
                    {canMakeTask && (
                        <Button
                            variant="outline"
                            className="px-3 text-small"
                            onClick={() =>
                                router.post(
                                    task({ ...place, comment: comment.id }),
                                    {},
                                    options,
                                )
                            }
                        >
                            {t('comments.make_task')}
                        </Button>
                    )}
                    {comment.task_id !== null && (
                        <TextLink
                            href={tasks(place.production, {
                                query: { open: comment.task_id },
                            })}
                            className="self-center"
                        >
                            {t('comments.to_task')}
                        </TextLink>
                    )}
                </div>
            )}
        </Item>
    );
}

function Entry({
    author,
    body,
    created_at,
}: Pick<Comment, 'author' | 'body' | 'created_at'>) {
    return (
        <div>
            <p className="flex justify-between gap-2">
                <b className="font-semibold">{author}</b>
                <time dateTime={created_at} className="text-muted">
                    {formatMoment(created_at)}
                </time>
            </p>
            <p className="break-words whitespace-pre-wrap">{body}</p>
        </div>
    );
}

function Composer({
    label,
    submitLabel,
    isOptional = false,
    onSubmit,
    onCancel,
}: {
    label: string;
    submitLabel: string;
    isOptional?: boolean;
    onSubmit: (body: string, done: () => void) => void;
    onCancel: () => void;
}) {
    const [body, setBody] = useState('');
    const [isBusy, setIsBusy] = useState(false);

    return (
        <form
            className="grid gap-2"
            onSubmit={(event) => {
                event.preventDefault();
                setIsBusy(true);
                onSubmit(body, () => setIsBusy(false));
            }}
            onKeyDown={(event) => {
                if (event.key === 'Escape') {
                    onCancel();
                }
            }}
        >
            <Textarea
                autoFocus
                aria-label={label}
                value={body}
                required={!isOptional}
                maxLength={5000}
                onChange={({ target }) => setBody(target.value)}
            />
            <div className="flex gap-2">
                <Button disabled={isBusy || (!isOptional && !body.trim())}>
                    {submitLabel}
                </Button>
                <Button type="button" variant="ghost" onClick={onCancel}>
                    {t('common.cancel')}
                </Button>
            </div>
        </form>
    );
}
