import { Link, router } from '@inertiajs/react';
import { ChevronRight, Ellipsis, Lightbulb, Music } from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import Pill from '@/components/pill';
import SavedText from '@/components/saved-text';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { duration } from '@/lib/duration';
import { t } from '@/lib/i18n';
import { ideaName } from '@/lib/ideas';
import type { PlanCard as Card } from '@/lib/scene-plan';
import {
    charactersIn,
    differences,
    minutes,
    namesOf,
    SUMMARY_LENGTH,
} from '@/lib/scene-plan';
import { cn } from '@/lib/utils';
import { planVisit } from '@/lib/visits';
import { index as ideasPage } from '@/routes/productions/ideas';
import { stop, update } from '@/routes/productions/plan';
import { show } from '@/routes/productions/scenes';
import type { PlanCharacter, PlanMusic, PlanScene } from '@/types';

const tones = {
    planned: 'quiet',
    sketch: 'outline',
    written: 'positive',
    processed: 'positive',
} as const;

/** What a card can ask of the page around it. */
export type PlanAction = {
    kind: 'edit' | 'start' | 'remove' | 'park';
    scene: PlanScene;
};

export default function PlanCard({
    production,
    card: { scene, music },
    characters,
    canChange,
    isFirst,
    isLast,
    onMove,
    onAction,
}: {
    production: string;
    card: Card;
    characters: PlanCharacter[];
    canChange: boolean;
    isFirst: boolean;
    isLast: boolean;
    onMove: (by: -1 | 1) => void;
    onAction: (action: PlanAction) => void;
}) {
    return (
        <>
            {scene && (
                <SceneCard
                    production={production}
                    scene={scene}
                    characters={characters}
                    canChange={canChange}
                    isFirst={isFirst}
                    isLast={isLast}
                    onMove={onMove}
                    onAction={onAction}
                />
            )}
            {music.map((item) => (
                <MusicCard key={item.id} music={item} />
            ))}
        </>
    );
}

function SceneCard({
    production,
    scene,
    characters,
    canChange,
    isFirst,
    isLast,
    onMove,
    onAction,
}: {
    production: string;
    scene: PlanScene;
    characters: PlanCharacter[];
    canChange: boolean;
    isFirst: boolean;
    isLast: boolean;
    onMove: (by: -1 | 1) => void;
    onAction: (action: PlanAction) => void;
}) {
    const isPlanned = scene.status === 'planned';
    const act = (kind: PlanAction['kind']) => onAction({ kind, scene });
    // The browser drags the card instead of selecting words.
    const [isTyping, setIsTyping] = useState(false);
    const cast = charactersIn(scene);
    const shown = characters.filter(({ id }) => cast.includes(id));
    const { missing, unplanned } = differences(scene);

    return (
        <article
            id={`scene-${scene.id}`}
            draggable={canChange && !isTyping}
            aria-labelledby={`scene-${scene.id}-title`}
            className={cn(
                'flex scroll-my-24 flex-col gap-2.5 rounded-lg border p-3.5 md:rounded-md',
                isPlanned ? 'border-dashed bg-paper' : 'bg-surface',
            )}
        >
            <div className="flex items-start gap-2">
                <h2
                    id={`scene-${scene.id}-title`}
                    className="min-w-0 flex-1 text-base leading-snug font-semibold break-words"
                >
                    {scene.number !== null && (
                        <span className="mr-2 font-normal text-muted">
                            {scene.number}
                        </span>
                    )}
                    {scene.title}
                </h2>
                {canChange && (
                    <DropdownMenu>
                        <DropdownMenuTrigger
                            aria-label={t('common.actions_for', {
                                name: scene.title,
                            })}
                            className="-m-2.5 flex size-11 shrink-0 items-center justify-center rounded-md -outline-offset-2 hover:bg-soft"
                        >
                            <Ellipsis className="size-4" aria-hidden="true" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem
                                disabled={isFirst}
                                onSelect={() => onMove(-1)}
                            >
                                {t('scene_plan.earlier')}
                            </DropdownMenuItem>
                            <DropdownMenuItem
                                disabled={isLast}
                                onSelect={() => onMove(1)}
                            >
                                {t('scene_plan.later')}
                            </DropdownMenuItem>
                            <DropdownMenuItem onSelect={() => act('edit')}>
                                {t('common.edit')}
                            </DropdownMenuItem>
                            {isPlanned && (
                                <>
                                    <DropdownMenuItem
                                        onSelect={() => act('park')}
                                    >
                                        {t('scene_plan.park')}
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        onSelect={() => act('remove')}
                                    >
                                        {t('common.remove')}
                                    </DropdownMenuItem>
                                </>
                            )}
                            {!isPlanned && !scene.is_in_use && (
                                <DropdownMenuItem
                                    onSelect={() =>
                                        router.delete(
                                            stop({
                                                production,
                                                planScene: scene.id,
                                            }),
                                            planVisit,
                                        )
                                    }
                                >
                                    {t('scene_plan.stop')}
                                </DropdownMenuItem>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>

            {canChange ? (
                <div
                    onFocus={() => setIsTyping(true)}
                    onBlur={() => setIsTyping(false)}
                >
                    <SavedText
                        value={scene.summary ?? ''}
                        aria-label={t('scene_plan.summary_of', {
                            title: scene.title,
                        })}
                        placeholder={t('scene_plan.summary')}
                        maxLength={SUMMARY_LENGTH}
                        className="-mx-1.5 w-[calc(100%+0.75rem)] border-transparent bg-transparent px-1.5 leading-normal placeholder:text-muted placeholder-shown:border-soft hover:border-soft"
                        onSave={(summary) =>
                            router.patch(
                                update({ production, planScene: scene.id }),
                                { summary },
                                planVisit,
                            )
                        }
                    />
                </div>
            ) : (
                scene.summary && <p>{scene.summary}</p>
            )}

            <p className="flex justify-between gap-3 text-small text-muted">
                <span className="min-w-0 break-words">{scene.setting}</span>
                <span className="shrink-0">
                    {scene.seconds === null
                        ? t('scene_plan.no_duration')
                        : t('scene_plan.count_minutes', {
                              count: minutes(scene.seconds),
                          })}
                </span>
            </p>

            {shown.length > 0 ? (
                <ul
                    aria-label={t('characters.title')}
                    className="flex flex-wrap gap-1.5"
                >
                    {shown.map(({ id, name }) => (
                        <li key={id}>
                            <Pill tone="outline">{name}</Pill>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-small text-muted">
                    {t('scene_plan.nobody')}
                </p>
            )}
            {missing.length > 0 && (
                <Difference>
                    {t('scene_plan.missing', {
                        names: namesOf(missing, characters),
                    })}
                </Difference>
            )}
            {unplanned.length > 0 && (
                <Difference>
                    {t('scene_plan.unplanned', {
                        names: namesOf(unplanned, characters),
                    })}
                </Difference>
            )}

            {scene.ideas.length > 0 && (
                <Ideas production={production} ideas={scene.ideas} />
            )}

            <div className="mt-auto flex flex-wrap items-center justify-between gap-2 pt-1">
                <Pill tone={tones[scene.status]}>
                    {t(`scene_status.${scene.status}`)}
                </Pill>
                {isPlanned ? (
                    canChange && (
                        <Button variant="outline" onClick={() => act('start')}>
                            {t('scene_plan.start')}
                        </Button>
                    )
                ) : (
                    <Button variant="outline" asChild>
                        <Link
                            href={show({ production, scene: scene.id })}
                            aria-label={t('scene_plan.open_scene', {
                                title: scene.title,
                            })}
                        >
                            {t('scene_plan.open')}
                        </Link>
                    </Button>
                )}
            </div>
        </article>
    );
}

/** What hangs on it from the board. */
function Ideas({
    production,
    ideas,
}: {
    production: string;
    ideas: PlanScene['ideas'];
}) {
    return (
        <details className="group text-small">
            <summary className="-mx-1.5 flex min-h-11 cursor-pointer list-none items-center gap-1.5 rounded-sm px-1.5 -outline-offset-2 hover:bg-soft [&::-webkit-details-marker]:hidden">
                <Lightbulb className="size-4 shrink-0" aria-hidden="true" />
                {ideas.length === 1
                    ? t('ideas.count_one')
                    : t('ideas.count_many', { count: ideas.length })}
                <ChevronRight
                    className="ml-auto size-4 group-open:rotate-90"
                    aria-hidden="true"
                />
            </summary>
            <ul>
                {ideas.map((idea) => (
                    <li key={idea.id}>
                        <Link
                            href={`${ideasPage.url(production)}#idea-${idea.id}`}
                            draggable={false}
                            className="flex min-h-11 items-center underline"
                        >
                            <span className="min-w-0 break-words">
                                {ideaName(idea) || t('ideas.photo')}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </details>
    );
}

/** Something to know, not something wrong. */
function Difference({ children }: { children: ReactNode }) {
    return (
        <p className="border-l-3 border-slate pl-2 text-small">{children}</p>
    );
}

function MusicCard({ music }: { music: PlanMusic }) {
    return (
        <p className="flex items-center gap-2 rounded-md border border-soft px-3.5 py-2 text-small">
            <Music className="size-4 shrink-0" aria-hidden="true" />
            <span className="sr-only">{t('set.music')}: </span>
            <span className="min-w-0 break-words">{music.title}</span>
            {music.seconds !== null && (
                <span className="ml-auto text-muted">
                    {duration(music.seconds)}
                </span>
            )}
        </p>
    );
}
