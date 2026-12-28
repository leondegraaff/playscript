import { router } from '@inertiajs/react';
import { Ellipsis } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import Field from '@/components/field';
import FormDialog from '@/components/form-dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input, Textarea } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { planVisit } from '@/lib/visits';
import { destroy, store, update } from '@/routes/productions/idea-replies';
import type { Idea, IdeaReply } from '@/types';

export default function IdeaReplies({
    production,
    idea,
    canChange,
}: {
    production: string;
    idea: Idea;
    canChange: boolean;
}) {
    const [body, setBody] = useState('');
    const [isBusy, setIsBusy] = useState(false);
    const [action, setAction] = useState<{
        kind: 'edit' | 'remove';
        reply: IdeaReply;
    } | null>(null);
    const place = { production, idea: idea.id };
    const close = () => setAction(null);

    return (
        <div className="flex flex-col gap-2 border-t-1 border-soft pt-2.5 text-small">
            {idea.replies.map((reply) => (
                <div key={reply.id} className="flex items-start gap-1">
                    <p className="min-w-0 flex-1 break-words whitespace-pre-line">
                        <b className="font-semibold">{reply.author}</b>{' '}
                        {reply.body}
                    </p>
                    {canChange && (reply.is_mine || reply.can_remove) && (
                        <DropdownMenu>
                            <DropdownMenuTrigger
                                aria-label={t('ideas.reply_actions', {
                                    name: reply.author,
                                })}
                                className="-my-3 -mr-2.5 flex size-11 shrink-0 items-center justify-center rounded-md text-muted -outline-offset-2 hover:text-ink"
                            >
                                <Ellipsis
                                    className="size-4"
                                    aria-hidden="true"
                                />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                {reply.is_mine && (
                                    <DropdownMenuItem
                                        onSelect={() =>
                                            setAction({ kind: 'edit', reply })
                                        }
                                    >
                                        {t('common.edit')}
                                    </DropdownMenuItem>
                                )}
                                {reply.can_remove && (
                                    <DropdownMenuItem
                                        onSelect={() =>
                                            setAction({ kind: 'remove', reply })
                                        }
                                    >
                                        {t('common.remove')}
                                    </DropdownMenuItem>
                                )}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )}
                </div>
            ))}
            {canChange && (
                <form
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (!body.trim() || isBusy) {
                            return;
                        }

                        setIsBusy(true);
                        router.post(
                            store(place),
                            { body },
                            {
                                ...planVisit,
                                onSuccess: () => setBody(''),
                                onFinish: () => setIsBusy(false),
                            },
                        );
                    }}
                >
                    <Input
                        aria-label={t('comments.comment')}
                        placeholder={t('comments.comment')}
                        enterKeyHint="send"
                        maxLength={2000}
                        value={body}
                        onChange={({ target }) => setBody(target.value)}
                    />
                </form>
            )}
            {action?.kind === 'edit' && (
                <FormDialog
                    open
                    onOpenChange={close}
                    title={t('comments.comment')}
                    form={update.form({ ...place, reply: action.reply.id })}
                    fields={(errors) => (
                        <Field
                            name="body"
                            label={t('ideas.text')}
                            error={errors.body}
                        >
                            <Textarea
                                id="body"
                                name="body"
                                maxLength={2000}
                                defaultValue={action.reply.body}
                                required
                            />
                        </Field>
                    )}
                />
            )}
            <ConfirmDialog
                open={action?.kind === 'remove'}
                onOpenChange={close}
                title={t('ideas.remove_reply')}
                description={t('common.irreversible')}
                onConfirm={() =>
                    action &&
                    router.delete(
                        destroy({ ...place, reply: action.reply.id }),
                        planVisit,
                    )
                }
            />
        </div>
    );
}
