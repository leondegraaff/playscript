import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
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
import type { Comment } from '@/types';

/** Where a new comment goes. */
export type CommentTarget = {
    block_uid: string;
    quote: string | null;
    quote_start: number | null;
};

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
    onTargetDone,
    onShow,
}: {
    production: string;
    sceneId: number;
    comments: Comment[];
    target: CommentTarget | null;
    currentId: number | null;
    /** The paragraphs of the scene, to put the comments in the same order. */
    order: string[];
    onTargetDone: () => void;
    onShow: (uid: string) => void;
}) {
    const [hasResolved, setHasResolved] = useState(false);
    const place = { production, scene: sceneId };
    const resolved = comments.filter((comment) => comment.resolved).length;
    const index = (comment: Comment) => {
        const found = order.indexOf(comment.block_uid);

        return found < 0 ? Infinity : found;
    };
    const visible = comments
        .filter((comment) => hasResolved || !comment.resolved)
        .sort((a, b) => index(a) - index(b) || a.id - b.id);

    return (
        <div className="mt-3 grid gap-3">
            {target && (
                <div className="rounded-lg border-2 border-green-bright p-3">
                    {target.quote && <Quote text={target.quote} />}
                    <Composer
                        label={t('comments.new')}
                        submitLabel={t('comments.place')}
                        onCancel={onTargetDone}
                        onSubmit={(body, done) =>
                            router.post(
                                store(place),
                                { ...target, body },
                                {
                                    ...options,
                                    onSuccess: onTargetDone,
                                    onFinish: done,
                                },
                            )
                        }
                    />
                </div>
            )}
            {visible.length === 0 && !target && (
                <p className="py-2 text-small text-muted">
                    {t('comments.empty')}
                </p>
            )}
            <ul className="grid gap-3">
                {visible.map((comment) => (
                    <Thread
                        key={comment.id}
                        comment={comment}
                        isCurrent={comment.id === currentId}
                        place={place}
                        onShow={() => onShow(comment.block_uid)}
                    />
                ))}
            </ul>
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

function Quote({ text }: { text: string }) {
    return (
        <span className="mb-1 line-clamp-2 border-l-2 border-line pl-2 text-muted italic">
            {text}
        </span>
    );
}

function Thread({
    comment,
    isCurrent,
    place,
    onShow,
}: {
    comment: Comment;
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
        <li
            ref={(element) => {
                if (isCurrent) {
                    element?.scrollIntoView({ block: 'nearest' });
                }
            }}
            className={cn(
                'grid gap-2 rounded-lg border p-3 text-small',
                isCurrent && 'border-2 border-green-bright',
                comment.resolved && 'text-muted',
            )}
        >
            <button
                type="button"
                aria-label={t('comments.show')}
                onClick={onShow}
                className="rounded-sm text-left hover:underline"
            >
                {comment.quote ? (
                    <Quote text={comment.quote} />
                ) : (
                    <Quote text={t('comments.paragraph')} />
                )}
            </button>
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
        </li>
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
    onSubmit,
    onCancel,
}: {
    label: string;
    submitLabel: string;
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
                required
                maxLength={5000}
                onChange={({ target }) => setBody(target.value)}
            />
            <div className="flex gap-2">
                <Button disabled={isBusy || !body.trim()}>{submitLabel}</Button>
                <Button type="button" variant="ghost" onClick={onCancel}>
                    {t('common.cancel')}
                </Button>
            </div>
        </form>
    );
}
