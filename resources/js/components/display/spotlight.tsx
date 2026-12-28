import { useEffect, useState } from 'react';
import Paged from '@/components/display/paged';
import { spotlightSize } from '@/lib/display';
import { t } from '@/lib/i18n';
import { shortUrl } from '@/lib/ideas';
import { charactersIn, minutes } from '@/lib/scene-plan';
import { cn } from '@/lib/utils';
import { photo } from '@/routes/display';
import type { DisplayIdea, DisplayScene, PlanCharacter } from '@/types';

const frame =
    'grid min-h-0 flex-1 gap-16 rounded-[18px] border-4 px-[72px] py-14';

type Pages = { page: number; onPages: (count: number) => void };

/** One idea, with what was said about it. */
export function IdeaSpotlight({
    idea,
    page,
    onPages,
}: Pages & { idea: DisplayIdea }) {
    const [ownPages, setOwnPages] = useState(1);
    const [sidePages, setSidePages] = useState(1);
    const count = Math.max(ownPages, sidePages);
    const words = [idea.text, idea.url && shortUrl(idea.url)].filter(Boolean);
    const picture = idea.photo && (
        <img
            src={`${photo.url(idea.id)}?${idea.photo}`}
            alt=""
            className={cn(
                'w-full rounded-[12px] object-contain',
                words.length > 0 ? 'mb-8 h-[400px]' : 'h-[680px]',
            )}
        />
    );
    const hasSide =
        idea.replies.length > 0 || (picture !== null && words.length > 0);

    useEffect(() => onPages(count), [count, onPages]);

    return (
        <article
            className={cn(
                frame,
                'bg-surface',
                hasSide && 'grid-cols-[3fr_2fr]',
            )}
        >
            <Paged page={page} onPages={setOwnPages}>
                {words.length > 0 ? (
                    <p
                        className={cn(
                            '[overflow-wrap:anywhere] whitespace-pre-line',
                            spotlightSize(words.join('\n')),
                        )}
                    >
                        {words.join('\n')}
                    </p>
                ) : (
                    picture
                )}
                <p className="mt-8 text-[34px] text-muted">{idea.author}</p>
            </Paged>
            {hasSide && (
                <div className="flex min-h-0 min-w-0 border-l-3 pl-12">
                    <Paged
                        page={page}
                        onPages={setSidePages}
                        className="flex-1"
                    >
                        {words.length > 0 && picture}
                        {idea.replies.map((reply) => (
                            <div
                                key={reply.id}
                                className="break-inside-avoid pb-7 text-[36px] leading-[1.3]"
                            >
                                <p className="break-after-avoid text-[28px] font-semibold text-muted">
                                    {reply.author}
                                </p>
                                <p className="[overflow-wrap:anywhere] whitespace-pre-line">
                                    {reply.body}
                                </p>
                            </div>
                        ))}
                    </Paged>
                </div>
            )}
        </article>
    );
}

/** One scene, with all that the plan says about it. */
export function SceneSpotlight({
    scene,
    characters,
    page,
    onPages,
}: Pages & { scene: DisplayScene; characters: PlanCharacter[] }) {
    const cast = charactersIn(scene);

    return (
        <article
            className={cn(
                frame,
                scene.status === 'planned'
                    ? 'border-dashed bg-paper'
                    : 'bg-surface',
            )}
        >
            <Paged page={page} onPages={onPages}>
                <h2
                    className={cn(
                        'font-serif leading-[1.15] font-semibold [overflow-wrap:anywhere]',
                        scene.title.length > 60 ? 'text-[56px]' : 'text-[80px]',
                    )}
                >
                    {scene.number !== null && (
                        <span className="mr-6 text-muted">{scene.number}</span>
                    )}
                    {scene.title}
                </h2>
                {scene.summary && (
                    <p
                        className={cn(
                            'mt-7 [overflow-wrap:anywhere] whitespace-pre-line',
                            spotlightSize(scene.summary),
                        )}
                    >
                        {scene.summary}
                    </p>
                )}
                {cast.length > 0 && (
                    <ul
                        aria-label={t('characters.title')}
                        className="mt-9 text-[32px]"
                    >
                        {characters
                            .filter(({ id }) => cast.includes(id))
                            .map(({ id, name }) => (
                                <li
                                    key={id}
                                    className="mr-3.5 mb-3.5 inline-block max-w-full rounded-[10px] border-3 px-5 py-1 break-words"
                                >
                                    {name}
                                </li>
                            ))}
                    </ul>
                )}
                <p className="mt-5 flex justify-between gap-8 text-[34px] text-muted">
                    <span className="min-w-0 break-words">{scene.setting}</span>
                    {scene.seconds !== null && (
                        <span className="shrink-0">
                            {t('scene_plan.count_minutes', {
                                count: minutes(scene.seconds),
                            })}
                        </span>
                    )}
                </p>
            </Paged>
        </article>
    );
}
