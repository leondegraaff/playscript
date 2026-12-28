import { Music } from 'lucide-react';
import { useEffect, useMemo } from 'react';
import { inPages } from '@/lib/display';
import { t } from '@/lib/i18n';
import type { PlanCard } from '@/lib/scene-plan';
import { charactersIn, minutes, namesOf, planCards } from '@/lib/scene-plan';
import { cn } from '@/lib/utils';
import type { DisplayPlan, DisplayScene, PlanCharacter } from '@/types';

/** Two rows of four. */
const CARDS = 8;

/** The scenes in the order of the evening. */
export default function PlanPages({
    content: { rows, characters },
    page,
    onPages,
}: {
    content: DisplayPlan;
    page: number;
    onPages: (count: number) => void;
}) {
    const pages = useMemo(() => inPages(planCards(rows), CARDS), [rows]);
    const count = pages.length;

    useEffect(() => onPages(count), [count, onPages]);

    return (
        <ol className="grid min-h-0 flex-1 grid-cols-4 grid-rows-2 gap-6">
            {pages[Math.min(page, count - 1)].map((card) => (
                <li key={card.rows[0]} className="min-h-0 min-w-0">
                    <SceneCard card={card} characters={characters} />
                </li>
            ))}
        </ol>
    );
}

/** What does not fit is cut off here; the whole of it is in the spotlight. */
function SceneCard({
    card: { scene, music },
    characters,
}: {
    card: PlanCard<DisplayScene>;
    characters: PlanCharacter[];
}) {
    return (
        <article
            className={cn(
                'flex h-full flex-col gap-2.5 overflow-hidden rounded-[12px] border-3 px-6 py-[22px]',
                scene?.status === 'planned'
                    ? 'border-dashed bg-paper'
                    : 'bg-surface',
            )}
        >
            {scene && (
                <>
                    <h2 className="line-clamp-2 shrink-0 text-[32px] leading-[1.2] font-semibold break-words">
                        {scene.number !== null && (
                            <span className="mr-3 font-normal text-muted">
                                {scene.number}
                            </span>
                        )}
                        {scene.title}
                    </h2>
                    {scene.summary && (
                        <p
                            className={cn(
                                'shrink-0 text-[28px] leading-[1.3] break-words',
                                music.length > 0
                                    ? 'line-clamp-3'
                                    : 'line-clamp-4',
                            )}
                        >
                            {scene.summary}
                        </p>
                    )}
                    <p className="line-clamp-2 shrink-0 text-[25px] break-words">
                        {namesOf(charactersIn(scene), characters) || (
                            <span className="text-muted">
                                {t('scene_plan.nobody')}
                            </span>
                        )}
                    </p>
                    <p className="mt-auto flex shrink-0 justify-between gap-4 text-[25px] text-muted">
                        <span className="min-w-0 truncate">
                            {scene.setting}
                        </span>
                        {scene.seconds !== null && (
                            <span className="shrink-0">
                                {t('scene_plan.count_minutes', {
                                    count: minutes(scene.seconds),
                                })}
                            </span>
                        )}
                    </p>
                </>
            )}
            {music.length > 0 && (
                <p className="flex shrink-0 items-center gap-3 text-[25px]">
                    <Music className="size-6 shrink-0" aria-hidden="true" />
                    <span className="sr-only">{t('set.music')}: </span>
                    <span className="min-w-0 truncate">
                        {music.map(({ title }) => title).join(', ')}
                    </span>
                </p>
            )}
        </article>
    );
}
