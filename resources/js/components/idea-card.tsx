import { Ellipsis, MessageSquare } from 'lucide-react';
import type { DragEvent } from 'react';
import { useState } from 'react';
import IdeaReplies from '@/components/idea-replies';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { t } from '@/lib/i18n';
import type { Place } from '@/lib/ideas';
import { ideaName, isSame, placeOf, shortUrl } from '@/lib/ideas';
import { cn } from '@/lib/utils';
import { photo } from '@/routes/productions/ideas';
import type { Idea } from '@/types';

export type IdeaAction = { kind: 'edit' | 'remove'; idea: Idea };

export default function IdeaCard({
    production,
    idea,
    places,
    canChange,
    isFirst,
    isLast,
    isDragged,
    isTarget,
    handlers,
    onMove,
    onPlace,
    onAction,
}: {
    production: string;
    idea: Idea;
    places: { name: string; place: Place }[];
    canChange: boolean;
    isFirst: boolean;
    isLast: boolean;
    isDragged: boolean;
    isTarget: boolean;
    handlers: { onDragStart: (event: DragEvent) => void };
    onMove: (by: -1 | 1) => void;
    onPlace: (place: Place) => void;
    onAction: (action: IdeaAction) => void;
}) {
    const [hasReplies, setHasReplies] = useState(false);
    const name = ideaName(idea) || t('ideas.photo');
    const count = idea.replies.length;

    return (
        <article
            id={`idea-${idea.id}`}
            aria-label={name}
            // Words in the field for a reply have to be selectable.
            draggable={canChange && !hasReplies}
            {...handlers}
            className={cn(
                'flex scroll-my-24 flex-col gap-2 rounded-lg border bg-surface p-3 target:outline-2 target:outline-green-bright md:rounded-md',
                isDragged && 'opacity-50',
                isTarget && 'outline-2 outline-offset-2 outline-green-bright',
            )}
        >
            {idea.photo && (
                <img
                    src={`${photo.url({ production, idea: idea.id })}?${idea.photo}`}
                    alt={t('photo.of', { name })}
                    loading="lazy"
                    draggable={false}
                    className="w-full rounded-sm"
                />
            )}
            <div className="flex items-start gap-2">
                <div className="min-w-0 flex-1 break-words">
                    {idea.text && (
                        <p className="whitespace-pre-line">{idea.text}</p>
                    )}
                    {idea.url && (
                        <a
                            href={idea.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            draggable={false}
                            className="-my-2 inline-block max-w-full py-2 underline"
                        >
                            {shortUrl(idea.url)}
                        </a>
                    )}
                </div>
                {canChange && (
                    <DropdownMenu>
                        <DropdownMenuTrigger
                            aria-label={t('common.actions_for', { name })}
                            className="-m-2.5 flex size-11 shrink-0 items-center justify-center rounded-md -outline-offset-2 hover:bg-soft"
                        >
                            <Ellipsis className="size-4" aria-hidden="true" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            className="max-h-(--radix-dropdown-menu-content-available-height) overflow-y-auto"
                        >
                            <DropdownMenuLabel className="px-3 font-normal text-muted">
                                {t('ideas.move_to')}
                            </DropdownMenuLabel>
                            {places
                                .filter(
                                    ({ place }) =>
                                        !isSame(place, placeOf(idea)),
                                )
                                .map(({ name, place }) => (
                                    <DropdownMenuItem
                                        key={`${place.stack_id}-${place.is_parked}`}
                                        onSelect={() => onPlace(place)}
                                    >
                                        <span className="max-w-56 truncate">
                                            {name}
                                        </span>
                                    </DropdownMenuItem>
                                ))}
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                disabled={isFirst}
                                onSelect={() => onMove(-1)}
                            >
                                {t('common.move_up')}
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                disabled={isLast}
                                onSelect={() => onMove(1)}
                            >
                                {t('common.move_down')}
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                onSelect={() =>
                                    onAction({ kind: 'edit', idea })
                                }
                            >
                                {t('common.edit')}
                            </DropdownMenuItem>
                            {idea.can_remove && (
                                <DropdownMenuItem
                                    onSelect={() =>
                                        onAction({ kind: 'remove', idea })
                                    }
                                >
                                    {t('common.remove')}
                                </DropdownMenuItem>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>
            <div className="flex items-center justify-between gap-2 text-caption text-muted">
                <span className="min-w-0 truncate">{idea.author}</span>
                <button
                    type="button"
                    aria-expanded={hasReplies}
                    aria-label={t('ideas.replies_to', { count, name })}
                    onClick={() => setHasReplies(!hasReplies)}
                    className="-my-2.5 -mr-1.5 flex min-h-11 min-w-11 items-center justify-end gap-1.5 rounded-sm px-1.5 -outline-offset-2 hover:text-ink"
                >
                    <MessageSquare className="size-4" aria-hidden="true" />
                    {count > 0 && count}
                </button>
            </div>
            {hasReplies && (
                <IdeaReplies
                    production={production}
                    idea={idea}
                    canChange={canChange}
                />
            )}
        </article>
    );
}
